<?php
require 'base.php';
require_once 'ia.php';
requerirArea(2);

$secciones = [
    'presupuestos' => 'Presupuestos',
    'asignar' => 'Asignar con IA',
    'pagos' => 'Pagos y gastos',
    'informes' => 'Informes',
    'consulta' => 'Consulta'
];
$s = seccionActual($secciones);
$areas = listaAreas($pdo);

function crearGasto($pdo, $idArea, $descripcion, $monto)
{
    $idPresupuesto = presupuestoAprobado($pdo, $idArea, periodoActual());
    $pdo->prepare(
        'INSERT INTO solicitudes_gastos (id_area, id_usuario, id_presupuesto, descripcion, cotizacion)
         VALUES (?, ?, ?, ?, ?)'
    )->execute([$idArea, usuarioId(), $idPresupuesto, $descripcion, $monto]);
    return [(int) $pdo->lastInsertId(), $idPresupuesto];
}

function crearPago($pdo, $idGasto, $idPresupuesto, $idArea, $tipo, $descripcion, $monto)
{
    $pdo->prepare(
        'INSERT INTO pagos (id_gasto, id_presupuesto, id_solicitante, id_area, tipo_operacion, descripcion, monto)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([$idGasto, $idPresupuesto, usuarioId(), $idArea, $tipo, $descripcion, $monto]);
    return (int) $pdo->lastInsertId();
}

function nominasDisponibles($pdo)
{
    return $pdo->query(
        "SELECT n.id_nomina, n.periodo_inicio, n.periodo_fin, n.sueldo_neto,
                e.numero_control, e.nombre, e.id_area, ar.nombre AS area
         FROM nominas n
         JOIN empleados e ON e.id_empleado = n.id_empleado
         JOIN areas ar ON ar.id_area = e.id_area
         WHERE n.estado <> 'pagada' AND NOT EXISTS (
             SELECT 1 FROM pagos_nomina pn JOIN pagos p ON p.id_pago = pn.id_pago
             WHERE pn.id_nomina = n.id_nomina AND p.estado <> 'rechazado')
         ORDER BY n.periodo_fin DESC, e.numero_control"
    )->fetchAll();
}

function areaValida($areas, $idArea)
{
    foreach ($areas as $area) {
        if ((int) $area['id_area'] === $idArea) {
            return $area;
        }
    }
    fallar('Selecciona un área válida.');
}

function periodoValido($periodo)
{
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodo)) {
        fallar('Indica un periodo válido.');
    }
    return $periodo;
}

function fechaValida($fecha)
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        fallar('Indica una fecha válida.');
    }
    return $fecha;
}

$destino = $s;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    try {
        switch (post('accion')) {
            case 'ia_sugerir':
                $area = areaValida($areas, entero('id_area'));
                $periodo = periodoValido(post('periodo'));
                $total = decimal('monto_total');
                if ($total <= 0) {
                    fallar('Indica el monto total a distribuir.');
                }
                list($filas, $usoIA) = sugerirPresupuesto($pdo, (int) $area['id_area'], $area['nombre'], $periodo, $total, post('notas'));
                $_SESSION['sugerencia'] = ['id_area' => (int) $area['id_area'], 'periodo' => $periodo, 'filas' => $filas];
                if ($usoIA) {
                    aviso('ok', 'La IA propuso una distribución. Revísala y ajusta los montos finales.');
                } else {
                    aviso('aviso', 'No se pudo usar la IA (falta la clave o no respondió). Se calculó una estimación local; puedes ajustarla.');
                }
                break;

            case 'presupuesto_guardar':
                $area = areaValida($areas, entero('id_area'));
                $periodo = periodoValido(post('periodo'));
                $rubros = listaPost('rubro');
                $descripciones = listaPost('descripcion');
                $sugeridos = listaPost('sugerido');
                $finales = listaPost('final');

                $filas = [];
                $total = 0;
                foreach ($rubros as $i => $rubro) {
                    $rubro = trim((string) $rubro);
                    if ($rubro === '') {
                        continue;
                    }
                    $monto = (float) str_replace(',', '', (string) ($finales[$i] ?? 0));
                    if ($monto < 0) {
                        fallar('Los montos no pueden ser negativos.');
                    }
                    $sugerido = (string) ($sugeridos[$i] ?? '');
                    $filas[] = [
                        'rubro' => mb_substr($rubro, 0, 150),
                        'descripcion' => mb_substr(trim((string) ($descripciones[$i] ?? '')), 0, 300),
                        'sugerido' => $sugerido === '' ? null : (float) $sugerido,
                        'final' => $monto
                    ];
                    $total += $monto;
                }
                if (!$filas || $total <= 0) {
                    fallar('Agrega al menos un rubro con monto.');
                }

                $pdo->beginTransaction();
                $consulta = $pdo->prepare('SELECT id_presupuesto, estado FROM presupuestos WHERE id_area = ? AND periodo = ? FOR UPDATE');
                $consulta->execute([$area['id_area'], $periodo]);
                $existente = $consulta->fetch();

                if ($existente && $existente['estado'] === 'aprobado') {
                    fallar('Ese presupuesto ya fue aprobado por dirección. Solicita un presupuesto adicional si lo necesitas.');
                }
                if ($existente) {
                    $idPresupuesto = (int) $existente['id_presupuesto'];
                    $pdo->prepare("UPDATE presupuestos SET monto_asignado = ?, estado = 'pendiente', id_director = NULL WHERE id_presupuesto = ?")
                        ->execute([$total, $idPresupuesto]);
                    $pdo->prepare('DELETE FROM presupuesto_detalle WHERE id_presupuesto = ?')->execute([$idPresupuesto]);
                } else {
                    $pdo->prepare('INSERT INTO presupuestos (id_area, periodo, monto_asignado) VALUES (?, ?, ?)')
                        ->execute([$area['id_area'], $periodo, $total]);
                    $idPresupuesto = (int) $pdo->lastInsertId();
                }

                $insertar = $pdo->prepare(
                    'INSERT INTO presupuesto_detalle (id_presupuesto, rubro, descripcion, monto_sugerido_ia, monto_final, origen)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                foreach ($filas as $fila) {
                    $insertar->execute([
                        $idPresupuesto, $fila['rubro'], $fila['descripcion'] ?: null,
                        $fila['sugerido'], $fila['final'], $fila['sugerido'] === null ? 'manual' : 'ia'
                    ]);
                }
                $pdo->commit();
                unset($_SESSION['sugerencia']);
                aviso('ok', 'Presupuesto enviado al director general para su aprobación.');
                $destino = 'presupuestos';
                break;

            case 'pago_crear':
                $tipo = post('tipo');
                $sinPresupuesto = false;
                $pdo->beginTransaction();

                if ($tipo === 'servicio') {
                    $area = areaValida($areas, entero('id_area'));
                    $servicio = post('tipo_servicio');
                    $monto = decimal('monto');
                    if (mb_strlen($servicio) < 2) {
                        fallar('Indica el tipo de servicio.');
                    }
                    if ($monto <= 0) {
                        fallar('Indica el monto del servicio.');
                    }
                    list($idGasto, $idPresupuesto) = crearGasto($pdo, (int) $area['id_area'], 'Pago de servicio: ' . $servicio, $monto);
                    $idPago = crearPago($pdo, $idGasto, $idPresupuesto, (int) $area['id_area'], 'servicio', $servicio, $monto);
                    $pdo->prepare('INSERT INTO pagos_servicios (id_pago, tipo_servicio, referencia) VALUES (?, ?, ?)')
                        ->execute([$idPago, $servicio, post('referencia') ?: null]);
                    $sinPresupuesto = $idPresupuesto === null;
                } elseif ($tipo === 'compra') {
                    $area = areaValida($areas, entero('id_area'));
                    $costo = decimal('costo');
                    $cantidad = entero('cantidad');
                    if ($costo <= 0 || $cantidad < 1) {
                        fallar('Indica el costo y la cantidad de la compra.');
                    }
                    $total = round($costo * $cantidad, 2);

                    $consulta = $pdo->prepare('SELECT descripcion FROM productos WHERE id_producto = ?');
                    $consulta->execute([entero('id_producto')]);
                    $producto = $consulta->fetchColumn();
                    $consulta = $pdo->prepare('SELECT id_proveedor FROM proveedores WHERE id_proveedor = ?');
                    $consulta->execute([entero('id_proveedor')]);
                    if (!$producto || !$consulta->fetchColumn()) {
                        fallar('Selecciona un producto y un proveedor válidos.');
                    }

                    $pdo->prepare('INSERT INTO compras (id_proveedor, id_usuario, id_area, total) VALUES (?, ?, ?, ?)')
                        ->execute([entero('id_proveedor'), usuarioId(), $area['id_area'], $total]);
                    $idCompra = (int) $pdo->lastInsertId();
                    $pdo->prepare('INSERT INTO detalle_compras (id_compra, id_producto, cantidad, costo_unitario, subtotal) VALUES (?, ?, ?, ?, ?)')
                        ->execute([$idCompra, entero('id_producto'), $cantidad, $costo, $total]);

                    list($idGasto, $idPresupuesto) = crearGasto($pdo, (int) $area['id_area'], 'Compra: ' . $producto . ' x ' . $cantidad, $total);
                    $idPago = crearPago($pdo, $idGasto, $idPresupuesto, (int) $area['id_area'], 'compra', $producto . ' x ' . $cantidad, $total);
                    $pdo->prepare('INSERT INTO pagos_compras (id_pago, id_compra) VALUES (?, ?)')->execute([$idPago, $idCompra]);
                    $sinPresupuesto = $idPresupuesto === null;
                } elseif ($tipo === 'nomina') {
                    $elegidas = array_map('intval', listaPost('nominas'));
                    if (!$elegidas) {
                        fallar('Selecciona al menos una nómina.');
                    }
                    $porArea = [];
                    $encontradas = 0;
                    foreach (nominasDisponibles($pdo) as $n) {
                        if (in_array((int) $n['id_nomina'], $elegidas, true)) {
                            $porArea[$n['id_area']][] = $n;
                            $encontradas++;
                        }
                    }
                    if ($encontradas !== count(array_unique($elegidas))) {
                        fallar('Alguna nómina ya tiene un pago en proceso.');
                    }
                    foreach ($porArea as $idArea => $lista) {
                        $suma = 0;
                        foreach ($lista as $n) {
                            $suma += $n['sueldo_neto'];
                        }
                        list($idGasto, $idPresupuesto) = crearGasto($pdo, (int) $idArea, 'Pago de nómina de ' . count($lista) . ' obrero(s)', $suma);
                        foreach ($lista as $n) {
                            $idPago = crearPago($pdo, $idGasto, $idPresupuesto, (int) $idArea, 'nomina', $n['numero_control'] . ' ' . $n['nombre'], $n['sueldo_neto']);
                            $pdo->prepare('INSERT INTO pagos_nomina (id_pago, id_nomina) VALUES (?, ?)')->execute([$idPago, $n['id_nomina']]);
                        }
                        if ($idPresupuesto === null) {
                            $sinPresupuesto = true;
                        }
                    }
                } else {
                    fallar('Selecciona el tipo de operación.');
                }

                $pdo->commit();
                $mensaje = 'Enviado al director general para su aprobación.';
                if ($sinPresupuesto) {
                    $mensaje .= ' Aviso: el área no tiene presupuesto aprobado en este periodo, así que no se descontará de ninguno.';
                }
                aviso('ok', $mensaje);
                break;

            case 'gasto_pagar':
                $idGasto = entero('id_gasto');
                $pdo->beginTransaction();
                $consulta = $pdo->prepare('SELECT estado FROM solicitudes_gastos WHERE id_gasto = ? FOR UPDATE');
                $consulta->execute([$idGasto]);
                if ($consulta->fetchColumn() !== 'aprobado') {
                    fallar('Solo se pueden pagar gastos aprobados.');
                }
                $pdo->prepare("UPDATE solicitudes_gastos SET estado = 'pagado' WHERE id_gasto = ?")->execute([$idGasto]);
                $pdo->prepare("UPDATE pagos SET estado = 'pagado', fecha_pago = CURDATE() WHERE id_gasto = ? AND estado = 'aprobado'")->execute([$idGasto]);
                $pdo->prepare(
                    "UPDATE nominas SET estado = 'pagada' WHERE id_nomina IN (
                         SELECT pn.id_nomina FROM pagos_nomina pn JOIN pagos p ON p.id_pago = pn.id_pago WHERE p.id_gasto = ?)"
                )->execute([$idGasto]);
                $pdo->commit();
                aviso('ok', 'Gasto marcado como pagado.');
                break;

            case 'informe_generar':
                $desde = fechaValida(post('desde'));
                $hasta = fechaValida(post('hasta'));
                if ($desde > $hasta) {
                    fallar('La fecha inicial no puede ser posterior a la final.');
                }
                $titulo = post('titulo') !== '' ? mb_substr(post('titulo'), 0, 150) : 'Informe financiero';

                $consulta = $pdo->prepare("SELECT id_venta, total FROM ventas WHERE estado = 'registrada' AND DATE(fecha_venta) BETWEEN ? AND ?");
                $consulta->execute([$desde, $hasta]);
                $ventas = $consulta->fetchAll();

                $consulta = $pdo->prepare(
                    "SELECT id_pago, tipo_operacion, descripcion, monto FROM pagos
                     WHERE estado IN ('aprobado','pagado') AND DATE(fecha_solicitud) BETWEEN ? AND ?"
                );
                $consulta->execute([$desde, $hasta]);
                $pagos = $consulta->fetchAll();

                if (!$ventas && !$pagos) {
                    fallar('No hay ventas ni pagos aprobados en ese rango.');
                }
                $ingresos = array_sum(array_column($ventas, 'total'));
                $egresos = array_sum(array_column($pagos, 'monto'));

                $pdo->beginTransaction();
                $pdo->prepare(
                    'INSERT INTO informes_financieros (titulo, periodo, contenido, ingresos, egresos, saldo, id_usuario)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $titulo, $desde . ' al ' . $hasta,
                    count($ventas) . ' venta(s) y ' . count($pagos) . ' pago(s) aprobado(s) en el periodo.',
                    $ingresos, $egresos, $ingresos - $egresos, usuarioId()
                ]);
                $idInforme = (int) $pdo->lastInsertId();

                $insertar = $pdo->prepare(
                    'INSERT INTO detalle_informes_financieros (id_informe, id_pago, id_venta, tipo, concepto, monto)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                foreach ($ventas as $v) {
                    $insertar->execute([$idInforme, null, $v['id_venta'], 'ingreso', 'Venta #' . $v['id_venta'], $v['total']]);
                }
                foreach ($pagos as $p) {
                    $insertar->execute([$idInforme, $p['id_pago'], null, 'egreso', ucfirst($p['tipo_operacion']) . ': ' . mb_substr((string) $p['descripcion'], 0, 150), $p['monto']]);
                }
                $pdo->commit();
                aviso('ok', 'Informe generado.');
                break;
        }
    } catch (Throwable $ex) {
        aviso('error', mensajeError($ex));
    }
    redirigir($destino);
}

inicioPagina('Administración y finanzas', $secciones, $s);

if ($s === 'presupuestos') {
    $periodo = preg_match('/^\d{4}-\d{2}$/', $_GET['p'] ?? '') ? $_GET['p'] : periodoActual();
    $filas = resumenPresupuestos($pdo, $periodo);
    ?>
    <form method="get" class="filtro">
        <input type="hidden" name="s" value="presupuestos">
        <div class="campo"><label for="p">Periodo</label><input type="month" id="p" name="p" value="<?php echo e($periodo); ?>"></div>
        <button class="btn" type="submit">Ver</button>
    </form>
    <div class="bloque">
        <h3>Presupuesto general y por área</h3>
        <?php tablaPresupuestos($filas); ?>
    </div>
    <?php
} elseif ($s === 'asignar') {
    $sug = $_SESSION['sugerencia'] ?? null;
    $filasGrid = $sug['filas'] ?? [['rubro' => '', 'descripcion' => '', 'monto' => '']];
    $areaSel = $sug['id_area'] ?? 0;
    $periodoSel = $sug['periodo'] ?? periodoActual();
    ?>
    <div class="bloque">
        <h3>1. Pedir una propuesta a la IA</h3>
        <?php abrirForm('asignar', 'formulario-grid'); ?>
            <input type="hidden" name="accion" value="ia_sugerir">
            <div class="campo"><label for="ia_area">Área</label><select id="ia_area" name="id_area" required><option value="">Selecciona</option><?php opcionesAreas($areas, $areaSel); ?></select></div>
            <div class="campo"><label for="ia_periodo">Periodo</label><input type="month" id="ia_periodo" name="periodo" value="<?php echo e($periodoSel); ?>" required></div>
            <div class="campo"><label for="ia_total">Monto total a distribuir</label><input type="number" id="ia_total" name="monto_total" min="1" step="0.01" required></div>
            <div class="campo todo"><label for="ia_notas">Notas para la IA (opcional)</label><input type="text" id="ia_notas" name="notas" maxlength="300" placeholder="Ej. este mes habrá contratación de personal"></div>
            <div class="acciones"><button class="boton-principal" type="submit">Sugerir con IA</button></div>
        </form>
    </div>

    <div class="bloque">
        <h3>2. Cuadrícula del presupuesto</h3>
        <?php abrirForm('asignar'); ?>
            <input type="hidden" name="accion" value="presupuesto_guardar">
            <div class="formulario-grid" style="margin-bottom: 18px;">
                <div class="campo"><label for="g_area">Área</label><select id="g_area" name="id_area" required><option value="">Selecciona</option><?php opcionesAreas($areas, $areaSel); ?></select></div>
                <div class="campo"><label for="g_periodo">Periodo</label><input type="month" id="g_periodo" name="periodo" value="<?php echo e($periodoSel); ?>" required></div>
                <div class="campo"><label>Total del presupuesto</label><input type="text" id="total_grid" readonly value="$0.00"></div>
            </div>
            <div id="cuadricula">
                <?php foreach ($filasGrid as $f): ?>
                    <div class="fila-rubro">
                        <div class="campo"><label>Rubro</label><input type="text" name="rubro[]" maxlength="150" value="<?php echo e($f['rubro']); ?>"></div>
                        <div class="campo"><label>Descripción</label><input type="text" name="descripcion[]" maxlength="300" value="<?php echo e($f['descripcion']); ?>"></div>
                        <div class="campo"><label>Sugerido IA</label><input type="text" name="sugerido[]" readonly value="<?php echo $f['monto'] === '' ? '' : e($f['monto']); ?>"></div>
                        <div class="campo"><label>Monto final</label><input type="number" class="monto-final" name="final[]" min="0" step="0.01" value="<?php echo $f['monto'] === '' ? '' : e($f['monto']); ?>"></div>
                        <button type="button" class="btn-quitar" title="Quitar">&times;</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="acciones" style="display: flex; justify-content: space-between; margin-top: 8px;">
                <button type="button" class="btn btn-gris" id="agregar_rubro">+ Agregar rubro</button>
                <button class="boton-principal" type="submit">Enviar al director para aprobación</button>
            </div>
        </form>
    </div>
    <?php
    $pie = <<<'HTML'
<script>
    const cuadricula = document.getElementById('cuadricula');
    const totalGrid = document.getElementById('total_grid');

    function sumar() {
        let total = 0;
        document.querySelectorAll('.monto-final').forEach(function (c) {
            total += parseFloat(c.value) || 0;
        });
        totalGrid.value = '$' + total.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    document.getElementById('agregar_rubro').addEventListener('click', function () {
        const filas = cuadricula.querySelectorAll('.fila-rubro');
        const nueva = filas[0].cloneNode(true);
        nueva.querySelectorAll('input').forEach(function (i) { i.value = ''; });
        cuadricula.appendChild(nueva);
    });

    cuadricula.addEventListener('click', function (ev) {
        if (ev.target.classList.contains('btn-quitar') && cuadricula.querySelectorAll('.fila-rubro').length > 1) {
            ev.target.closest('.fila-rubro').remove();
            sumar();
        }
    });

    cuadricula.addEventListener('input', sumar);
    sumar();
</script>
HTML;
} elseif ($s === 'pagos') {
    $proveedores = $pdo->query("SELECT id_proveedor, nombre FROM proveedores WHERE estado = 'activo' ORDER BY nombre")->fetchAll();
    $productos = $pdo->query("SELECT id_producto, descripcion, costo_compra FROM productos WHERE estado <> 'inactivo' ORDER BY descripcion")->fetchAll();
    $nominas = nominasDisponibles($pdo);
    $gastos = $pdo->query(
        "SELECT g.id_gasto, g.numero_reporte, g.descripcion, g.cotizacion, g.estado, g.fecha_solicitud, a.nombre AS area
         FROM solicitudes_gastos g JOIN areas a ON a.id_area = g.id_area
         ORDER BY g.fecha_solicitud DESC, g.id_gasto DESC LIMIT 40"
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>Nueva operación</h3>
        <?php abrirForm('pagos', 'formulario-grid'); ?>
            <input type="hidden" name="accion" value="pago_crear">
            <div class="campo todo">
                <label for="tipo">Tipo de operación</label>
                <select id="tipo" name="tipo" required>
                    <option value="servicio">Pago de servicios</option>
                    <option value="compra">Compras</option>
                    <option value="nomina">Pago de nómina</option>
                </select>
            </div>

            <div class="formulario-grid todo bloque-tipo" data-tipo="servicio">
                <div class="campo"><label>Área</label><select name="id_area"><?php opcionesAreas($areas, 2); ?></select></div>
                <div class="campo"><label>Tipo de servicio</label><input type="text" name="tipo_servicio" list="servicios" maxlength="100" placeholder="Agua, luz, internet..."></div>
                <div class="campo"><label>Monto</label><input type="number" name="monto" min="0.01" step="0.01"></div>
                <div class="campo doble"><label>Referencia o folio (opcional)</label><input type="text" name="referencia" maxlength="100"></div>
                <datalist id="servicios"><option value="Agua"><option value="Luz"><option value="Internet"><option value="Teléfono"><option value="Gas"></datalist>
            </div>

            <div class="formulario-grid todo bloque-tipo" data-tipo="compra" style="display: none;">
                <div class="campo"><label>Área</label><select name="id_area"><?php opcionesAreas($areas, 5); ?></select></div>
                <div class="campo"><label>Proveedor</label><select name="id_proveedor"><?php foreach ($proveedores as $p): ?><option value="<?php echo (int) $p['id_proveedor']; ?>"><?php echo e($p['nombre']); ?></option><?php endforeach; ?></select></div>
                <div class="campo"><label>Producto</label>
                    <select name="id_producto" id="compra_producto">
                        <?php foreach ($productos as $p): ?><option value="<?php echo (int) $p['id_producto']; ?>" data-costo="<?php echo e($p['costo_compra']); ?>"><?php echo e($p['descripcion']); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="campo"><label>Costo unitario</label><input type="number" name="costo" id="compra_costo" min="0.01" step="0.01"></div>
                <div class="campo"><label>Cantidad</label><input type="number" name="cantidad" id="compra_cantidad" min="1" value="1"></div>
                <div class="campo"><label>Total</label><input type="text" id="compra_total" readonly value="$0.00"></div>
            </div>

            <div class="todo bloque-tipo" data-tipo="nomina" style="display: none;">
                <?php if (!$nominas): ?>
                    <p class="vacio">No hay nóminas calculadas por pagar. Recursos humanos debe calcularlas primero.</p>
                <?php else: ?>
                <table class="tabla">
                    <thead><tr><th></th><th>N.º control</th><th>Nombre</th><th>Área</th><th>Periodo</th><th class="num">Monto a pagar</th></tr></thead>
                    <tbody>
                    <?php foreach ($nominas as $n): ?>
                        <tr>
                            <td><input type="checkbox" name="nominas[]" value="<?php echo (int) $n['id_nomina']; ?>"></td>
                            <td><?php echo e($n['numero_control']); ?></td>
                            <td><?php echo e($n['nombre']); ?></td>
                            <td><?php echo e($n['area']); ?></td>
                            <td><?php echo fechaCorta($n['periodo_inicio']); ?> al <?php echo fechaCorta($n['periodo_fin']); ?></td>
                            <td class="num"><?php echo dinero($n['sueldo_neto']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

            <div class="acciones"><button class="boton-principal" type="submit">Enviar a dirección general para aprobación</button></div>
        </form>
    </div>

    <div class="bloque">
        <h3>Listado de gastos</h3>
        <?php if (!$gastos): ?>
            <p class="vacio">Aún no hay gastos registrados.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>N.º reporte</th><th>Área</th><th>Descripción</th><th class="num">Monto</th><th>Estado</th><th>Fecha</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($gastos as $g): ?>
                <tr>
                    <td><?php echo e($g['numero_reporte']); ?></td>
                    <td><?php echo e($g['area']); ?></td>
                    <td><?php echo e($g['descripcion']); ?></td>
                    <td class="num"><?php echo dinero($g['cotizacion']); ?></td>
                    <td><?php echo insignia($g['estado']); ?></td>
                    <td><?php echo fechaCorta($g['fecha_solicitud']); ?></td>
                    <td>
                        <?php if ($g['estado'] === 'aprobado'): ?>
                            <?php abrirForm('pagos', 'en-linea'); ?>
                                <input type="hidden" name="accion" value="gasto_pagar">
                                <input type="hidden" name="id_gasto" value="<?php echo (int) $g['id_gasto']; ?>">
                                <button class="btn btn-ok" type="submit">Marcar pagado</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="bloque">
        <h3>Presupuesto actual (<?php echo e(periodoActual()); ?>)</h3>
        <?php tablaPresupuestos(resumenPresupuestos($pdo, periodoActual())); ?>
    </div>
    <?php
    $pie = <<<'HTML'
<script>
    const tipo = document.getElementById('tipo');
    const bloques = document.querySelectorAll('.bloque-tipo');

    function mostrarTipo() {
        bloques.forEach(function (b) {
            const activo = b.dataset.tipo === tipo.value;
            b.style.display = activo ? '' : 'none';
            b.querySelectorAll('input, select').forEach(function (campo) {
                if (campo.type !== 'checkbox') {
                    campo.disabled = !activo;
                }
            });
        });
    }

    const producto = document.getElementById('compra_producto');
    const costo = document.getElementById('compra_costo');
    const cantidad = document.getElementById('compra_cantidad');
    const total = document.getElementById('compra_total');

    function calcularCompra() {
        const t = (parseFloat(costo.value) || 0) * (parseInt(cantidad.value, 10) || 0);
        total.value = '$' + t.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    if (producto) {
        producto.addEventListener('change', function () {
            costo.value = producto.options[producto.selectedIndex].dataset.costo || '';
            calcularCompra();
        });
        costo.value = producto.options.length ? producto.options[producto.selectedIndex].dataset.costo : '';
        costo.addEventListener('input', calcularCompra);
        cantidad.addEventListener('input', calcularCompra);
        calcularCompra();
    }

    tipo.addEventListener('change', mostrarTipo);
    mostrarTipo();
</script>
HTML;
} elseif ($s === 'informes') {
    $idVer = (int) ($_GET['ver'] ?? 0);
    $informes = $pdo->query(
        'SELECT i.*, u.nombre AS autor FROM informes_financieros i JOIN usuarios u ON u.id_usuario = i.id_usuario
         ORDER BY i.fecha_creacion DESC LIMIT 30'
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>Generar informe periódico</h3>
        <?php abrirForm('informes', 'formulario-grid'); ?>
            <input type="hidden" name="accion" value="informe_generar">
            <div class="campo"><label for="titulo">Título</label><input type="text" id="titulo" name="titulo" maxlength="150" placeholder="Informe financiero"></div>
            <div class="campo"><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="<?php echo date('Y-m-01'); ?>" required></div>
            <div class="campo"><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="<?php echo date('Y-m-d'); ?>" required></div>
            <div class="acciones"><button class="boton-principal" type="submit">Generar informe</button></div>
        </form>
    </div>

    <?php if ($idVer > 0): ?>
        <?php
        $consulta = $pdo->prepare('SELECT * FROM informes_financieros WHERE id_informe = ?');
        $consulta->execute([$idVer]);
        $informe = $consulta->fetch();
        if ($informe) {
            $consulta = $pdo->prepare('SELECT tipo, concepto, monto FROM detalle_informes_financieros WHERE id_informe = ? ORDER BY tipo, id_detalle');
            $consulta->execute([$idVer]);
            $detalle = $consulta->fetchAll();
        }
        ?>
        <?php if ($informe): ?>
        <div class="bloque">
            <h3><?php echo e($informe['titulo']); ?> · <?php echo e($informe['periodo']); ?></h3>
            <div class="tarjetas-datos">
                <div class="dato"><span>Ingresos</span><strong><?php echo dinero($informe['ingresos']); ?></strong></div>
                <div class="dato"><span>Egresos</span><strong><?php echo dinero($informe['egresos']); ?></strong></div>
                <div class="dato"><span>Saldo</span><strong><?php echo dinero($informe['saldo']); ?></strong></div>
            </div>
            <table class="tabla">
                <thead><tr><th>Tipo</th><th>Concepto</th><th class="num">Monto</th></tr></thead>
                <tbody>
                <?php foreach ($detalle as $d): ?>
                    <tr><td><?php echo insignia($d['tipo'] === 'ingreso' ? 'aprobado' : 'rechazado'); ?> <?php echo e($d['tipo']); ?></td><td><?php echo e($d['concepto']); ?></td><td class="num"><?php echo dinero($d['monto']); ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="bloque">
        <h3>Informes generados</h3>
        <?php if (!$informes): ?>
            <p class="vacio">Aún no hay informes.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>Título</th><th>Periodo</th><th class="num">Ingresos</th><th class="num">Egresos</th><th class="num">Saldo</th><th>Generado por</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($informes as $i): ?>
                <tr>
                    <td><?php echo e($i['titulo']); ?></td>
                    <td><?php echo e($i['periodo']); ?></td>
                    <td class="num"><?php echo dinero($i['ingresos']); ?></td>
                    <td class="num"><?php echo dinero($i['egresos']); ?></td>
                    <td class="num"><?php echo dinero($i['saldo']); ?></td>
                    <td><?php echo e($i['autor']); ?></td>
                    <td><a class="btn btn-gris" href="finanzas.php?s=informes&ver=<?php echo (int) $i['id_informe']; ?>">Ver detalle</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php
} elseif ($s === 'consulta') {
    $desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['desde'] ?? '') ? $_GET['desde'] : date('Y-m-01');
    $hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['hasta'] ?? '') ? $_GET['hasta'] : date('Y-m-d');
    $filtro = in_array($_GET['tipo'] ?? '', ['compra', 'nomina', 'servicio', 'ventas'], true) ? $_GET['tipo'] : '';

    $consulta = $pdo->prepare(
        "SELECT a.nombre,
                COALESCE(SUM(CASE WHEN p.tipo_operacion = 'compra' THEN p.monto END), 0) AS compras,
                COALESCE(SUM(CASE WHEN p.tipo_operacion = 'nomina' THEN p.monto END), 0) AS nomina,
                COALESCE(SUM(CASE WHEN p.tipo_operacion = 'servicio' THEN p.monto END), 0) AS servicios
         FROM areas a
         LEFT JOIN pagos p ON p.id_area = a.id_area AND p.estado IN ('aprobado','pagado')
              AND DATE(p.fecha_solicitud) BETWEEN ? AND ?
         GROUP BY a.id_area, a.nombre ORDER BY a.id_area"
    );
    $consulta->execute([$desde, $hasta]);
    $porArea = $consulta->fetchAll();

    $totCompras = array_sum(array_column($porArea, 'compras'));
    $totNomina = array_sum(array_column($porArea, 'nomina'));
    $totServicios = array_sum(array_column($porArea, 'servicios'));

    $consulta = $pdo->prepare(
        "SELECT v.id_venta, v.id_pedido, v.total, v.fecha_venta, c.nombre AS cliente
         FROM ventas v
         JOIN pedidos pe ON pe.id_pedido = v.id_pedido
         JOIN propuestas_venta pv ON pv.id_propuesta = pe.id_propuesta
         JOIN clientes c ON c.id_cliente = pv.id_cliente
         WHERE v.estado = 'registrada' AND DATE(v.fecha_venta) BETWEEN ? AND ?
         ORDER BY v.fecha_venta DESC"
    );
    $consulta->execute([$desde, $hasta]);
    $ventas = $consulta->fetchAll();
    $totVentas = array_sum(array_column($ventas, 'total'));

    $pagos = [];
    if ($filtro !== 'ventas') {
        $sql = "SELECT p.tipo_operacion, p.descripcion, p.monto, p.estado, p.fecha_solicitud, a.nombre AS area
                FROM pagos p JOIN areas a ON a.id_area = p.id_area
                WHERE p.estado IN ('aprobado','pagado') AND DATE(p.fecha_solicitud) BETWEEN ? AND ?";
        $parametros = [$desde, $hasta];
        if ($filtro !== '') {
            $sql .= ' AND p.tipo_operacion = ?';
            $parametros[] = $filtro;
        }
        $consulta = $pdo->prepare($sql . ' ORDER BY p.fecha_solicitud DESC');
        $consulta->execute($parametros);
        $pagos = $consulta->fetchAll();
    }
    ?>
    <form method="get" class="filtro">
        <input type="hidden" name="s" value="consulta">
        <div class="campo"><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="<?php echo e($desde); ?>"></div>
        <div class="campo"><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="<?php echo e($hasta); ?>"></div>
        <div class="campo"><label for="tipo">Ver</label>
            <select id="tipo" name="tipo">
                <option value="">Todos los pagos</option>
                <option value="compra" <?php echo $filtro === 'compra' ? 'selected' : ''; ?>>Compras</option>
                <option value="nomina" <?php echo $filtro === 'nomina' ? 'selected' : ''; ?>>Pagos de nómina</option>
                <option value="servicio" <?php echo $filtro === 'servicio' ? 'selected' : ''; ?>>Pagos de servicio</option>
                <option value="ventas" <?php echo $filtro === 'ventas' ? 'selected' : ''; ?>>Ventas</option>
            </select>
        </div>
        <button class="btn" type="submit">Filtrar</button>
    </form>

    <div class="tarjetas-datos">
        <div class="dato"><span>Compras</span><strong><?php echo dinero($totCompras); ?></strong></div>
        <div class="dato"><span>Pagos de nómina</span><strong><?php echo dinero($totNomina); ?></strong></div>
        <div class="dato"><span>Pagos de servicio</span><strong><?php echo dinero($totServicios); ?></strong></div>
        <div class="dato"><span>Ventas</span><strong><?php echo dinero($totVentas); ?></strong></div>
    </div>

    <div class="bloque">
        <h3>Gasto aprobado por departamento</h3>
        <table class="tabla">
            <thead><tr><th>Departamento</th><th class="num">Compras</th><th class="num">Nómina</th><th class="num">Servicios</th><th class="num">Total</th></tr></thead>
            <tbody>
            <?php foreach ($porArea as $a): ?>
                <tr>
                    <td><?php echo e($a['nombre']); ?></td>
                    <td class="num"><?php echo dinero($a['compras']); ?></td>
                    <td class="num"><?php echo dinero($a['nomina']); ?></td>
                    <td class="num"><?php echo dinero($a['servicios']); ?></td>
                    <td class="num"><strong><?php echo dinero($a['compras'] + $a['nomina'] + $a['servicios']); ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td>Total</td><td class="num"><?php echo dinero($totCompras); ?></td><td class="num"><?php echo dinero($totNomina); ?></td><td class="num"><?php echo dinero($totServicios); ?></td><td class="num"><?php echo dinero($totCompras + $totNomina + $totServicios); ?></td></tr></tfoot>
        </table>
    </div>

    <?php if ($filtro === 'ventas' || $filtro === ''): ?>
    <div class="bloque">
        <h3>Ventas del periodo</h3>
        <?php if (!$ventas): ?>
            <p class="vacio">No hay ventas en este rango.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>Venta</th><th>Pedido</th><th>Cliente</th><th class="num">Total</th><th>Fecha</th></tr></thead>
            <tbody>
            <?php foreach ($ventas as $v): ?>
                <tr><td>#<?php echo (int) $v['id_venta']; ?></td><td>#<?php echo (int) $v['id_pedido']; ?></td><td><?php echo e($v['cliente']); ?></td><td class="num"><?php echo dinero($v['total']); ?></td><td><?php echo fechaCorta($v['fecha_venta']); ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($filtro !== 'ventas'): ?>
    <div class="bloque">
        <h3>Pagos aprobados</h3>
        <?php if (!$pagos): ?>
            <p class="vacio">No hay pagos aprobados en este rango.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>Tipo</th><th>Área</th><th>Descripción</th><th class="num">Monto</th><th>Estado</th><th>Fecha</th></tr></thead>
            <tbody>
            <?php foreach ($pagos as $p): ?>
                <tr><td><?php echo e(ucfirst($p['tipo_operacion'])); ?></td><td><?php echo e($p['area']); ?></td><td><?php echo e($p['descripcion']); ?></td><td class="num"><?php echo dinero($p['monto']); ?></td><td><?php echo insignia($p['estado']); ?></td><td><?php echo fechaCorta($p['fecha_solicitud']); ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php
}

finPagina($pie ?? '');
