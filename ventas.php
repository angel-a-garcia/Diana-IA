<?php
require 'base.php';
requerirArea(4);

$secciones = [
    'avisos' => 'Avisos',
    'propuestas' => 'Propuestas de venta',
    'seguimiento' => 'Seguimiento de pedidos',
    'catalogo' => 'Catálogo',
    'atencion' => 'Quejas y devoluciones',
    'reporte' => 'Reporte operativo'
];
$s = seccionActual($secciones);
$idPedidoVer = (int) ($_GET['pedido'] ?? 0);

function totalesPropuesta($pdo, $idPropuesta)
{
    $consulta = $pdo->prepare('SELECT * FROM detalle_propuestas WHERE id_propuesta = ?');
    $consulta->execute([$idPropuesta]);
    $subtotal = 0;
    $total = 0;
    foreach ($consulta->fetchAll() as $d) {
        $subtotal += $d['cantidad'] * $d['costo_venta'];
        $total += totalLinea($d);
    }
    return [round($subtotal, 2), round($subtotal - $total, 2), round($total, 2)];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    try {
        switch (post('accion')) {
            case 'propuesta_crear':
                $correo = post('correo');
                if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                    fallar('Escribe el correo del cliente.');
                }

                $items = [];
                $productosIds = listaPost('producto');
                $cantidades = listaPost('cantidad');
                $precios = listaPost('venta');
                $descuentos = listaPost('descuento');
                $consulta = $pdo->prepare('SELECT id_producto, descripcion, cantidad_existente, costo_compra, estado FROM productos WHERE id_producto = ?');
                foreach ($productosIds as $i => $idProducto) {
                    if ((string) $idProducto === '') {
                        continue;
                    }
                    $consulta->execute([(int) $idProducto]);
                    $producto = $consulta->fetch();
                    $cantidad = (int) ($cantidades[$i] ?? 0);
                    $precio = (float) ($precios[$i] ?? 0);
                    $descuento = (float) ($descuentos[$i] ?? 0);
                    if (!$producto || $producto['estado'] === 'inactivo') {
                        fallar('Alguno de los productos no es válido.');
                    }
                    if ($cantidad < 1 || $cantidad > $producto['cantidad_existente']) {
                        fallar('La cantidad de "' . $producto['descripcion'] . '" debe estar entre 1 y ' . $producto['cantidad_existente'] . '.');
                    }
                    if ($precio <= 0) {
                        fallar('Indica el costo de venta de "' . $producto['descripcion'] . '".');
                    }
                    if ($descuento < 0 || $descuento > 100) {
                        fallar('El descuento debe estar entre 0 y 100%.');
                    }
                    $items[] = [$producto['id_producto'], $cantidad, $producto['costo_compra'], $precio, $descuento];
                }
                if (!$items) {
                    fallar('Agrega al menos un producto a la propuesta.');
                }

                $pdo->beginTransaction();
                $consulta = $pdo->prepare('SELECT id_cliente FROM clientes WHERE correo = ?');
                $consulta->execute([$correo]);
                $idCliente = $consulta->fetchColumn();
                if (!$idCliente) {
                    if (mb_strlen(post('nombre')) < 3) {
                        fallar('Ese correo no está registrado: escribe el nombre del cliente nuevo.');
                    }
                    $pdo->prepare('INSERT INTO clientes (nombre, correo, telefono, direccion) VALUES (?, ?, ?, ?)')
                        ->execute([post('nombre'), $correo, post('telefono') ?: null, post('direccion') ?: null]);
                    $idCliente = (int) $pdo->lastInsertId();
                }

                $pdo->prepare('INSERT INTO propuestas_venta (id_cliente, id_usuario) VALUES (?, ?)')->execute([$idCliente, usuarioId()]);
                $idPropuesta = (int) $pdo->lastInsertId();
                $insertar = $pdo->prepare(
                    "INSERT INTO detalle_propuestas (id_propuesta, id_producto, cantidad, costo_compra, costo_venta, descuento, tipo_descuento)
                     VALUES (?, ?, ?, ?, ?, ?, 'porcentaje')"
                );
                foreach ($items as $item) {
                    $insertar->execute([$idPropuesta, $item[0], $item[1], $item[2], $item[3], $item[4]]);
                }
                $pdo->commit();
                aviso('ok', 'Propuesta enviada al director general para su aprobación.');
                break;

            case 'propuesta_resultado':
                $resultado = post('resultado');
                if (!in_array($resultado, ['comprada', 'no_aceptada'], true)) {
                    fallar('Resultado no válido.');
                }
                $pdo->beginTransaction();
                $consulta = $pdo->prepare(
                    'SELECT pv.estado, c.direccion FROM propuestas_venta pv
                     JOIN clientes c ON c.id_cliente = pv.id_cliente WHERE pv.id_propuesta = ? FOR UPDATE'
                );
                $consulta->execute([entero('id_propuesta')]);
                $propuesta = $consulta->fetch();
                if (!$propuesta || $propuesta['estado'] !== 'aprobada') {
                    fallar('Solo se puede responder una propuesta aprobada por el director.');
                }

                $pdo->prepare('UPDATE propuestas_venta SET estado = ? WHERE id_propuesta = ?')->execute([$resultado, entero('id_propuesta')]);

                if ($resultado === 'comprada') {
                    list($subtotal, $descuento, $total) = totalesPropuesta($pdo, entero('id_propuesta'));
                    $pdo->prepare('INSERT INTO pedidos (id_propuesta, direccion_entrega) VALUES (?, ?)')
                        ->execute([entero('id_propuesta'), $propuesta['direccion']]);
                    $idPedido = (int) $pdo->lastInsertId();
                    $pdo->prepare('INSERT INTO ventas (id_pedido, subtotal, descuento, total) VALUES (?, ?, ?, ?)')
                        ->execute([$idPedido, $subtotal, $descuento, $total]);

                    $actualizar = $pdo->prepare(
                        "UPDATE presupuestos SET monto_asignado = monto_asignado + ?
                         WHERE id_area IS NULL AND periodo = ? AND estado = 'aprobado'"
                    );
                    $actualizar->execute([$total, periodoActual()]);
                    $extra = $actualizar->rowCount() ? ' El presupuesto general aumentó ' . dinero($total) . '.' : '';
                    $pdo->commit();
                    aviso('ok', 'Venta registrada y pedido #' . $idPedido . ' creado.' . $extra);
                } else {
                    $pdo->commit();
                    aviso('ok', 'Propuesta marcada como no aceptada.');
                }
                break;

            case 'pedido_actualizar':
                $estado = post('estado');
                if (!in_array($estado, ['pendiente', 'preparando', 'en_camino', 'entregado', 'cancelado'], true)) {
                    fallar('Estado no válido.');
                }
                $pdo->beginTransaction();
                $consulta = $pdo->prepare('SELECT estado FROM pedidos WHERE id_pedido = ? FOR UPDATE');
                $consulta->execute([entero('id_pedido')]);
                $anterior = $consulta->fetchColumn();
                if (!$anterior) {
                    fallar('El pedido no existe.');
                }
                $salio = ['en_camino', 'entregado'];

                if ($estado === 'cancelado' && in_array($anterior, $salio, true)) {
                    fallar('Un pedido que ya salió del almacén no se puede cancelar; registra una devolución.');
                }

                if (in_array($estado, $salio, true) && !in_array($anterior, $salio, true)) {
                    $consulta = $pdo->prepare(
                        'SELECT d.id_producto, d.cantidad, p.descripcion
                         FROM pedidos pe
                         JOIN detalle_propuestas d ON d.id_propuesta = pe.id_propuesta
                         JOIN productos p ON p.id_producto = d.id_producto
                         WHERE pe.id_pedido = ?'
                    );
                    $consulta->execute([entero('id_pedido')]);
                    $salida = $pdo->prepare(
                        "INSERT INTO movimientos_inventario
                         (id_producto, id_usuario, tipo_movimiento, descripcion, estado_producto, cantidad, ubicacion_actual, motivo)
                         VALUES (?, ?, 'salida', ?, 'Nuevo', ?, ?, 'Venta')"
                    );
                    foreach ($consulta->fetchAll() as $d) {
                        $ubicacion = ubicacionConStock($pdo, $d['id_producto'], $d['cantidad']);
                        if ($ubicacion === null) {
                            fallar('No hay existencia suficiente de "' . $d['descripcion'] . '" en una sola ubicación. Reubícala desde almacén.');
                        }
                        $salida->execute([$d['id_producto'], usuarioId(), 'Salida por pedido #' . entero('id_pedido'), $d['cantidad'], $ubicacion]);
                    }
                }

                $entrega = null;
                if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', post('tiempo_entrega'))) {
                    $entrega = str_replace('T', ' ', post('tiempo_entrega')) . ':00';
                }
                $latitud = is_numeric(post('latitud')) && abs((float) post('latitud')) <= 90 ? (float) post('latitud') : null;
                $longitud = is_numeric(post('longitud')) && abs((float) post('longitud')) <= 180 ? (float) post('longitud') : null;
                if ($latitud === null || $longitud === null) {
                    $latitud = null;
                    $longitud = null;
                }

                $pdo->prepare(
                    'UPDATE pedidos SET estado = ?, tiempo_entrega = ?, direccion_entrega = ?, latitud = ?, longitud = ? WHERE id_pedido = ?'
                )->execute([$estado, $entrega, post('direccion_entrega') ?: null, $latitud, $longitud, entero('id_pedido')]);

                if ($estado === 'cancelado') {
                    $pdo->prepare("UPDATE ventas SET estado = 'cancelada' WHERE id_pedido = ?")->execute([entero('id_pedido')]);
                }
                $pdo->commit();
                aviso('ok', 'Pedido actualizado.');
                break;

            case 'queja_estado':
                if (!in_array(post('estado'), ['en_revision', 'resuelta'], true)) {
                    fallar('Estado no válido.');
                }
                $pdo->prepare('UPDATE quejas SET estado = ?, id_usuario_atiende = ? WHERE id_queja = ?')
                    ->execute([post('estado'), usuarioId(), entero('id_queja')]);
                aviso('ok', 'Queja actualizada.');
                break;

            case 'devolucion_estado':
                $nuevo = post('estado');
                $esperado = ['aprobada' => 'pendiente', 'rechazada' => 'pendiente', 'completada' => 'aprobada'];
                if (!isset($esperado[$nuevo])) {
                    fallar('Estado no válido.');
                }
                $consulta = $pdo->prepare(
                    'UPDATE devoluciones_clientes SET estado = ?, id_usuario_atiende = ?, fecha_respuesta = NOW()
                     WHERE id_devolucion = ? AND estado = ?'
                );
                $consulta->execute([$nuevo, usuarioId(), entero('id_devolucion'), $esperado[$nuevo]]);
                if (!$consulta->rowCount()) {
                    fallar('La devolución ya no está en el estado esperado.');
                }
                aviso('ok', $nuevo === 'completada' ? 'Devolución completada; el producto regresó al inventario.' : 'Devolución actualizada.');
                break;

            case 'reporte_generar':
                $desde = post('desde');
                $hasta = post('hasta');
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta) || $desde > $hasta) {
                    fallar('Indica un rango de fechas válido.');
                }
                $lineas = [];
                $consulta = $pdo->prepare('SELECT estado, COUNT(*) AS n FROM propuestas_venta WHERE DATE(fecha_propuesta) BETWEEN ? AND ? GROUP BY estado');
                $consulta->execute([$desde, $hasta]);
                foreach ($consulta->fetchAll() as $r) {
                    $lineas[] = 'Propuestas ' . str_replace('_', ' ', $r['estado']) . ': ' . $r['n'] . '.';
                }
                if (!$lineas) {
                    $lineas[] = 'Sin propuestas en el periodo.';
                }
                $consulta = $pdo->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(total), 0) AS total FROM ventas WHERE estado = 'registrada' AND DATE(fecha_venta) BETWEEN ? AND ?");
                $consulta->execute([$desde, $hasta]);
                $v = $consulta->fetch();
                $lineas[] = 'Ventas registradas: ' . $v['n'] . ' por ' . dinero($v['total']) . '.';
                $consulta = $pdo->prepare('SELECT estado, COUNT(*) AS n FROM pedidos WHERE DATE(fecha_pedido) BETWEEN ? AND ? GROUP BY estado');
                $consulta->execute([$desde, $hasta]);
                foreach ($consulta->fetchAll() as $r) {
                    $lineas[] = 'Pedidos ' . str_replace('_', ' ', $r['estado']) . ': ' . $r['n'] . '.';
                }
                $consulta = $pdo->prepare('SELECT COUNT(*) FROM quejas WHERE DATE(fecha) BETWEEN ? AND ?');
                $consulta->execute([$desde, $hasta]);
                $lineas[] = 'Quejas recibidas: ' . $consulta->fetchColumn() . '.';
                $consulta = $pdo->prepare('SELECT COUNT(*) FROM devoluciones_clientes WHERE DATE(fecha) BETWEEN ? AND ?');
                $consulta->execute([$desde, $hasta]);
                $lineas[] = 'Devoluciones solicitadas: ' . $consulta->fetchColumn() . '.';

                $pdo->prepare('INSERT INTO reportes_operativos (id_area, id_usuario, titulo, descripcion) VALUES (4, ?, ?, ?)')
                    ->execute([usuarioId(), 'Reporte operativo de ventas del ' . $desde . ' al ' . $hasta, implode("\n", $lineas)]);
                aviso('ok', 'Reporte operativo generado.');
                break;
        }
    } catch (Throwable $ex) {
        aviso('error', mensajeError($ex));
    }
    redirigir($s . ($s === 'seguimiento' && $idPedidoVer > 0 ? '&pedido=' . $idPedidoVer : ''));
}

$cabeza = '';
if ($s === 'seguimiento' && $idPedidoVer > 0) {
    $cabeza = '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css">';
}

inicioPagina('Ventas y atención a clientes', $secciones, $s, $cabeza);

if ($s === 'avisos') {
    avisosArea($pdo, 4);
} elseif ($s === 'propuestas') {
    $productos = $pdo->query("SELECT id_producto, descripcion, cantidad_existente, costo_compra, costo_mercado FROM productos WHERE estado = 'disponible' ORDER BY id_producto")->fetchAll();
    $propuestas = $pdo->query(
        "SELECT pv.id_propuesta, pv.estado, pv.fecha_propuesta, pv.observaciones, c.nombre AS cliente, c.correo
         FROM propuestas_venta pv JOIN clientes c ON c.id_cliente = pv.id_cliente
         ORDER BY pv.fecha_propuesta DESC, pv.id_propuesta DESC LIMIT 30"
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>Nueva propuesta</h3>
        <?php if (!$productos): ?>
            <p class="vacio">No hay productos disponibles en inventario.</p>
        <?php else: ?>
        <?php abrirForm('propuestas'); ?>
            <input type="hidden" name="accion" value="propuesta_crear">
            <div class="formulario-grid" style="margin-bottom: 22px;">
                <div class="campo"><label for="correo">Correo del cliente</label><input type="email" id="correo" name="correo" maxlength="150" required></div>
                <div class="campo"><label for="nombre">Nombre (si es cliente nuevo)</label><input type="text" id="nombre" name="nombre" maxlength="150"></div>
                <div class="campo"><label for="telefono">Teléfono (cliente nuevo)</label><input type="text" id="telefono" name="telefono" maxlength="20"></div>
                <div class="campo todo"><label for="direccion">Dirección de entrega (cliente nuevo)</label><input type="text" id="direccion" name="direccion" maxlength="250"></div>
            </div>

            <div id="items">
                <div class="fila-item">
                    <div class="campo"><label>ID y producto</label>
                        <select name="producto[]" class="sel-producto">
                            <option value="">Selecciona</option>
                            <?php foreach ($productos as $p): ?>
                                <option value="<?php echo (int) $p['id_producto']; ?>" data-existencia="<?php echo (int) $p['cantidad_existente']; ?>" data-costo="<?php echo e($p['costo_compra']); ?>" data-mercado="<?php echo e($p['costo_mercado']); ?>">
                                    <?php echo (int) $p['id_producto']; ?> · <?php echo e($p['descripcion']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo"><label>Existencia</label><input type="text" class="v-existencia" readonly></div>
                    <div class="campo"><label>Costo compra</label><input type="text" class="v-costo" readonly></div>
                    <div class="campo"><label>Cantidad</label><input type="number" name="cantidad[]" class="v-cantidad" min="1" value="1"></div>
                    <div class="campo"><label>Costo venta</label><input type="number" name="venta[]" class="v-venta" min="0" step="0.01"></div>
                    <div class="campo"><label>Desc. %</label><input type="number" name="descuento[]" class="v-desc" min="0" max="100" step="0.01" value="0"></div>
                    <button type="button" class="btn-quitar" title="Quitar">&times;</button>
                </div>
            </div>
            <div class="acciones" style="display: flex; justify-content: space-between; align-items: center; margin-top: 8px;">
                <button type="button" class="btn btn-gris" id="agregar_item">+ Agregar producto</button>
                <span>Total estimado: <strong id="total_propuesta">$0.00</strong></span>
                <button class="boton-principal" type="submit">Enviar al director</button>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <div class="bloque">
        <h3>Listado de propuestas</h3>
        <?php if (!$propuestas): ?>
            <p class="vacio">Aún no hay propuestas.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>#</th><th>Cliente</th><th class="num">Total</th><th>Estado</th><th>Fecha</th><th>Respuesta del cliente</th></tr></thead>
            <tbody>
            <?php foreach ($propuestas as $p): ?>
                <?php list($sub, $desc, $tot) = totalesPropuesta($pdo, $p['id_propuesta']); ?>
                <tr>
                    <td><?php echo (int) $p['id_propuesta']; ?></td>
                    <td><?php echo e($p['cliente']); ?><br><small><?php echo e($p['correo']); ?></small></td>
                    <td class="num"><?php echo dinero($tot); ?></td>
                    <td><?php echo insignia($p['estado']); ?><?php if ($p['observaciones']): ?><br><small><?php echo e($p['observaciones']); ?></small><?php endif; ?></td>
                    <td><?php echo fechaCorta($p['fecha_propuesta']); ?></td>
                    <td>
                        <?php if ($p['estado'] === 'aprobada'): ?>
                            <?php abrirForm('propuestas', 'en-linea'); ?>
                                <input type="hidden" name="accion" value="propuesta_resultado">
                                <input type="hidden" name="id_propuesta" value="<?php echo (int) $p['id_propuesta']; ?>">
                                <button class="btn btn-ok" name="resultado" value="comprada">Comprado</button>
                                <button class="btn btn-no" name="resultado" value="no_aceptada">No aceptada</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php
    $pie = <<<'HTML'
<script>
    const contenedor = document.getElementById('items');
    const totalPropuesta = document.getElementById('total_propuesta');

    function actualizarFila(fila) {
        const sel = fila.querySelector('.sel-producto');
        const op = sel.options[sel.selectedIndex];
        fila.querySelector('.v-existencia').value = op.dataset.existencia || '';
        fila.querySelector('.v-costo').value = op.dataset.costo ? '$' + op.dataset.costo : '';
        fila.querySelector('.v-cantidad').max = op.dataset.existencia || '';
    }

    function calcularTotal() {
        let total = 0;
        contenedor.querySelectorAll('.fila-item').forEach(function (f) {
            const cant = parseFloat(f.querySelector('.v-cantidad').value) || 0;
            const venta = parseFloat(f.querySelector('.v-venta').value) || 0;
            const desc = parseFloat(f.querySelector('.v-desc').value) || 0;
            total += cant * venta * (1 - desc / 100);
        });
        totalPropuesta.textContent = '$' + total.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    contenedor.addEventListener('change', function (ev) {
        if (ev.target.classList.contains('sel-producto')) {
            const fila = ev.target.closest('.fila-item');
            const op = ev.target.options[ev.target.selectedIndex];
            actualizarFila(fila);
            fila.querySelector('.v-venta').value = op.dataset.mercado || '';
            calcularTotal();
        }
    });

    contenedor.addEventListener('input', calcularTotal);

    contenedor.addEventListener('click', function (ev) {
        if (ev.target.classList.contains('btn-quitar') && contenedor.querySelectorAll('.fila-item').length > 1) {
            ev.target.closest('.fila-item').remove();
            calcularTotal();
        }
    });

    document.getElementById('agregar_item').addEventListener('click', function () {
        const nueva = contenedor.querySelector('.fila-item').cloneNode(true);
        nueva.querySelectorAll('input').forEach(function (i) { i.value = i.classList.contains('v-cantidad') ? '1' : (i.classList.contains('v-desc') ? '0' : ''); });
        nueva.querySelector('select').selectedIndex = 0;
        contenedor.appendChild(nueva);
    });
</script>
HTML;
} elseif ($s === 'seguimiento') {
    $pedidos = $pdo->query(
        "SELECT pe.*, c.nombre AS cliente, c.correo, v.total
         FROM pedidos pe
         JOIN propuestas_venta pv ON pv.id_propuesta = pe.id_propuesta
         JOIN clientes c ON c.id_cliente = pv.id_cliente
         LEFT JOIN ventas v ON v.id_pedido = pe.id_pedido
         ORDER BY pe.fecha_pedido DESC, pe.id_pedido DESC LIMIT 40"
    )->fetchAll();

    $pedido = null;
    foreach ($pedidos as $p) {
        if ((int) $p['id_pedido'] === $idPedidoVer) {
            $pedido = $p;
        }
    }
    if ($pedido) {
        $consulta = $pdo->prepare(
            'SELECT d.cantidad, pr.descripcion FROM detalle_propuestas d
             JOIN productos pr ON pr.id_producto = d.id_producto WHERE d.id_propuesta = ?'
        );
        $consulta->execute([$pedido['id_propuesta']]);
        $articulos = $consulta->fetchAll();
    }
    ?>
    <div class="bloque">
        <h3>Pedidos</h3>
        <?php if (!$pedidos): ?>
            <p class="vacio">Aún no hay pedidos. Se crean cuando una propuesta se marca como comprada.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>Pedido</th><th>Cliente</th><th>Dirección</th><th>Estado</th><th>Entrega</th><th class="num">Total</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pedidos as $p): ?>
                <tr>
                    <td>#<?php echo (int) $p['id_pedido']; ?></td>
                    <td><?php echo e($p['cliente']); ?><br><small><?php echo e($p['correo']); ?></small></td>
                    <td><?php echo e($p['direccion_entrega']); ?></td>
                    <td><?php echo insignia($p['estado']); ?></td>
                    <td><?php echo fechaHora($p['tiempo_entrega']); ?></td>
                    <td class="num"><?php echo $p['total'] === null ? '—' : dinero($p['total']); ?></td>
                    <td><a class="btn btn-gris" href="ventas.php?s=seguimiento&pedido=<?php echo (int) $p['id_pedido']; ?>">Seguimiento</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <?php if ($pedido): ?>
    <div class="bloque">
        <h3>Pedido #<?php echo (int) $pedido['id_pedido']; ?> · <?php echo e($pedido['cliente']); ?></h3>
        <div class="dos-columnas">
            <div>
                <h4>Información del pedido</h4>
                <ul style="margin-left: 18px; font-size: 14px;">
                    <?php foreach ($articulos as $a): ?><li><?php echo (int) $a['cantidad']; ?> × <?php echo e($a['descripcion']); ?></li><?php endforeach; ?>
                </ul>
                <p style="margin-top: 10px; font-size: 14px;">Estado: <?php echo insignia($pedido['estado']); ?></p>
                <p style="font-size: 14px;">Tiempo de entrega: <strong><?php echo fechaHora($pedido['tiempo_entrega']); ?></strong></p>
                <h4>Actualizar</h4>
                <?php abrirForm('seguimiento&pedido=' . (int) $pedido['id_pedido'], 'formulario-grid'); ?>
                    <input type="hidden" name="accion" value="pedido_actualizar">
                    <input type="hidden" name="id_pedido" value="<?php echo (int) $pedido['id_pedido']; ?>">
                    <div class="campo"><label for="estado">Estado</label>
                        <select id="estado" name="estado">
                            <?php foreach (['pendiente', 'preparando', 'en_camino', 'entregado', 'cancelado'] as $est): ?>
                                <option value="<?php echo $est; ?>" <?php echo $pedido['estado'] === $est ? 'selected' : ''; ?>><?php echo e(str_replace('_', ' ', $est)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo doble"><label for="tiempo_entrega">Tiempo de entrega</label><input type="datetime-local" id="tiempo_entrega" name="tiempo_entrega" value="<?php echo $pedido['tiempo_entrega'] ? e(date('Y-m-d\TH:i', strtotime($pedido['tiempo_entrega']))) : ''; ?>"></div>
                    <div class="campo todo"><label for="direccion_entrega">Dirección de entrega</label><input type="text" id="direccion_entrega" name="direccion_entrega" maxlength="250" value="<?php echo e($pedido['direccion_entrega']); ?>"></div>
                    <div class="campo"><label for="latitud">Latitud</label><input type="text" id="latitud" name="latitud" value="<?php echo e($pedido['latitud']); ?>"></div>
                    <div class="campo"><label for="longitud">Longitud</label><input type="text" id="longitud" name="longitud" value="<?php echo e($pedido['longitud']); ?>"></div>
                    <div class="acciones"><button class="boton-principal" type="submit">Guardar</button></div>
                </form>
            </div>
            <div>
                <h4>Mapa (haz clic para marcar el punto de entrega)</h4>
                <div id="mapa" class="mapa"></div>
            </div>
        </div>
    </div>
    <?php
        $datosMapa = json_encode([
            'lat' => $pedido['latitud'] !== null ? (float) $pedido['latitud'] : null,
            'lng' => $pedido['longitud'] !== null ? (float) $pedido['longitud'] : null
        ]);
        $pie = '<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script><script>const datosMapa = ' . $datosMapa . ';</script>' . <<<'HTML'
<script>
    const tiene = datosMapa.lat !== null && datosMapa.lng !== null;
    const mapa = L.map('mapa').setView(tiene ? [datosMapa.lat, datosMapa.lng] : [19.4326, -99.1332], tiene ? 14 : 5);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(mapa);
    let marcador = tiene ? L.marker([datosMapa.lat, datosMapa.lng]).addTo(mapa) : null;

    mapa.on('click', function (ev) {
        if (marcador) {
            marcador.setLatLng(ev.latlng);
        } else {
            marcador = L.marker(ev.latlng).addTo(mapa);
        }
        document.getElementById('latitud').value = ev.latlng.lat.toFixed(7);
        document.getElementById('longitud').value = ev.latlng.lng.toFixed(7);
    });
</script>
HTML;
    endif;
} elseif ($s === 'catalogo') {
    $productos = $pdo->query("SELECT * FROM productos WHERE estado <> 'inactivo' ORDER BY id_producto")->fetchAll();
    ?>
    <div class="bloque">
        <?php if (!$productos): ?>
            <p class="vacio">No hay productos en el catálogo.</p>
        <?php endif; ?>
        <div class="catalogo">
            <?php foreach ($productos as $p): ?>
                <div class="producto">
                    <div class="producto-imagen">
                        <?php if ($p['imagen']): ?>
                            <img src="productos/<?php echo e($p['imagen']); ?>" alt="<?php echo e($p['descripcion']); ?>" onerror="this.parentNode.textContent = 'Sin imagen'">
                        <?php else: ?>
                            Sin imagen
                        <?php endif; ?>
                    </div>
                    <div class="producto-datos">
                        <span>ID <?php echo (int) $p['id_producto']; ?></span>
                        <strong><?php echo e($p['descripcion']); ?></strong>
                        <span>Existencia: <?php echo (int) $p['cantidad_existente']; ?> <?php echo insignia($p['estado']); ?></span>
                        <span>Costo de mercado: <?php echo dinero($p['costo_mercado']); ?></span>
                        <span>Costo de compra: <?php echo dinero($p['costo_compra']); ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
} elseif ($s === 'atencion') {
    $quejas = $pdo->query(
        "SELECT * FROM quejas ORDER BY (estado = 'resuelta'), fecha DESC LIMIT 50"
    )->fetchAll();
    $devoluciones = $pdo->query(
        "SELECT d.*, c.nombre AS cliente, c.correo, p.descripcion AS producto
         FROM devoluciones_clientes d
         JOIN clientes c ON c.id_cliente = d.id_cliente
         JOIN productos p ON p.id_producto = d.id_producto
         ORDER BY FIELD(d.estado, 'pendiente', 'aprobada', 'rechazada', 'completada'), d.fecha DESC LIMIT 50"
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>Quejas</h3>
        <?php if (!$quejas): ?>
            <p class="vacio">No hay quejas.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>Cliente</th><th>Motivo</th><th>Descripción</th><th>Estado</th><th>Fecha</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($quejas as $q): ?>
                <tr>
                    <td><?php echo e($q['nombre']); ?><br><small><?php echo e($q['correo']); ?></small></td>
                    <td><?php echo e($q['motivo']); ?></td>
                    <td><?php echo e($q['descripcion']); ?></td>
                    <td><?php echo insignia($q['estado']); ?></td>
                    <td><?php echo fechaCorta($q['fecha']); ?></td>
                    <td>
                        <?php if ($q['estado'] !== 'resuelta'): ?>
                            <?php abrirForm('atencion', 'en-linea'); ?>
                                <input type="hidden" name="accion" value="queja_estado">
                                <input type="hidden" name="id_queja" value="<?php echo (int) $q['id_queja']; ?>">
                                <?php if ($q['estado'] === 'pendiente'): ?><button class="btn" name="estado" value="en_revision">En revisión</button><?php endif; ?>
                                <button class="btn btn-ok" name="estado" value="resuelta">Resuelta</button>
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
        <h3>Devoluciones de clientes</h3>
        <?php if (!$devoluciones): ?>
            <p class="vacio">No hay devoluciones.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>Pedido</th><th>Cliente</th><th>Producto</th><th class="num">Cant.</th><th>Motivo</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($devoluciones as $d): ?>
                <tr>
                    <td>#<?php echo (int) $d['id_pedido']; ?></td>
                    <td><?php echo e($d['cliente']); ?><br><small><?php echo e($d['correo']); ?></small></td>
                    <td><?php echo e($d['producto']); ?></td>
                    <td class="num"><?php echo (int) $d['cantidad']; ?></td>
                    <td><?php echo e($d['motivo']); ?></td>
                    <td><?php echo insignia($d['estado']); ?></td>
                    <td>
                        <?php if ($d['estado'] === 'pendiente' || $d['estado'] === 'aprobada'): ?>
                            <?php abrirForm('atencion', 'en-linea'); ?>
                                <input type="hidden" name="accion" value="devolucion_estado">
                                <input type="hidden" name="id_devolucion" value="<?php echo (int) $d['id_devolucion']; ?>">
                                <?php if ($d['estado'] === 'pendiente'): ?>
                                    <button class="btn btn-ok" name="estado" value="aprobada">Aprobar</button>
                                    <button class="btn btn-no" name="estado" value="rechazada">Rechazar</button>
                                <?php else: ?>
                                    <button class="btn btn-ok" name="estado" value="completada">Producto recibido</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php
} elseif ($s === 'reporte') {
    $reportes = $pdo->query(
        'SELECT r.titulo, r.descripcion, r.fecha, u.nombre FROM reportes_operativos r
         JOIN usuarios u ON u.id_usuario = r.id_usuario WHERE r.id_area = 4 ORDER BY r.fecha DESC LIMIT 15'
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>Generar reporte operativo</h3>
        <?php abrirForm('reporte', 'formulario-grid'); ?>
            <input type="hidden" name="accion" value="reporte_generar">
            <div class="campo"><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="<?php echo date('Y-m-d', strtotime('-7 days')); ?>" required></div>
            <div class="campo"><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="<?php echo date('Y-m-d'); ?>" required></div>
            <div class="acciones"><button class="boton-principal" type="submit">Generar reporte</button></div>
        </form>
    </div>
    <div class="bloque">
        <h3>Reportes anteriores</h3>
        <?php if (!$reportes): ?>
            <p class="vacio">Aún no hay reportes.</p>
        <?php endif; ?>
        <?php foreach ($reportes as $r): ?>
            <div class="nota"><strong><?php echo e($r['titulo']); ?></strong><p style="white-space: pre-line;"><?php echo e($r['descripcion']); ?></p><small><?php echo e($r['nombre']); ?> · <?php echo fechaHora($r['fecha']); ?></small></div>
        <?php endforeach; ?>
    </div>
    <?php
}

finPagina($pie ?? '');
