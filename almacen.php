<?php
require 'base.php';
requerirArea(3);

$secciones = [
    'avisos' => 'Avisos',
    'inventario' => 'Inventario',
    'movimientos' => 'Movimientos',
    'historial' => 'Historial',
    'reporte' => 'Reporte operativo'
];
$s = seccionActual($secciones);
$ubicaciones = $pdo->query('SELECT nombre FROM ubicaciones ORDER BY id_ubicacion')->fetchAll(PDO::FETCH_COLUMN);

function ubicacionValida($ubicaciones, $nombre)
{
    if (!in_array($nombre, $ubicaciones, true)) {
        fallar('Selecciona una ubicación válida.');
    }
    return $nombre;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    try {
        switch (post('accion')) {
            case 'producto_crear':
                $descripcion = post('descripcion');
                if (mb_strlen($descripcion) < 3) {
                    fallar('Escribe la descripción del producto.');
                }
                $imagen = post('imagen');
                if ($imagen !== '' && !preg_match('/^[\w.\-]+$/', $imagen)) {
                    fallar('El nombre de la imagen solo puede tener letras, números, punto, guion y guion bajo.');
                }
                $pdo->prepare('INSERT INTO productos (descripcion, cantidad_existente, costo_compra, costo_mercado, imagen) VALUES (?, 0, ?, ?, ?)')
                    ->execute([$descripcion, max(0, decimal('costo_compra')), max(0, decimal('costo_mercado')), $imagen ?: null]);
                aviso('ok', 'Producto agregado al catálogo. Registra su recepción para darle existencia.');
                break;

            case 'movimiento_crear':
                $tipo = post('tipo');
                if (!in_array($tipo, ['entrada', 'devolucion', 'merma', 'movimiento_interno'], true)) {
                    fallar('Selecciona el tipo de movimiento.');
                }
                $consulta = $pdo->prepare('SELECT id_producto FROM productos WHERE id_producto = ?');
                $consulta->execute([entero('id_producto')]);
                if (!$consulta->fetchColumn()) {
                    fallar('Selecciona un producto válido.');
                }
                $cantidad = entero('cantidad');
                if ($cantidad < 1) {
                    fallar('La cantidad debe ser al menos 1.');
                }

                $actual = null;
                $nueva = null;
                $costo = 0;
                $motivo = post('motivo') ?: null;
                $estadoProducto = mb_substr(post('estado_producto'), 0, 100) ?: null;

                if ($tipo === 'entrada') {
                    $costo = decimal('costo_compra');
                    if ($costo <= 0) {
                        fallar('Indica el costo de compra.');
                    }
                    $nueva = 'Recepción';
                } elseif ($tipo === 'devolucion') {
                    if (!$motivo) {
                        fallar('Indica el motivo de la devolución.');
                    }
                    $nueva = 'Recepción';
                } elseif ($tipo === 'merma') {
                    $actual = ubicacionValida($ubicaciones, post('ubicacion_actual'));
                } else {
                    $actual = ubicacionValida($ubicaciones, post('ubicacion_actual'));
                    $nueva = ubicacionValida($ubicaciones, post('nueva_ubicacion'));
                }

                $pdo->prepare(
                    'INSERT INTO movimientos_inventario
                     (id_producto, id_usuario, tipo_movimiento, descripcion, estado_producto, cantidad, costo_compra, ubicacion_actual, nueva_ubicacion, motivo)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([entero('id_producto'), usuarioId(), $tipo, post('descripcion') ?: null, $estadoProducto, $cantidad, $costo, $actual, $nueva, $motivo]);
                aviso('ok', 'Movimiento registrado y existencias actualizadas.');
                break;

            case 'reporte_generar':
                $desde = post('desde');
                $hasta = post('hasta');
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta) || $desde > $hasta) {
                    fallar('Indica un rango de fechas válido.');
                }
                $consulta = $pdo->prepare(
                    'SELECT tipo_movimiento, COUNT(*) AS movimientos, COALESCE(SUM(cantidad), 0) AS unidades
                     FROM movimientos_inventario WHERE DATE(fecha) BETWEEN ? AND ? GROUP BY tipo_movimiento'
                );
                $consulta->execute([$desde, $hasta]);
                $lineas = [];
                foreach ($consulta->fetchAll() as $m) {
                    $lineas[] = ucfirst(str_replace('_', ' ', $m['tipo_movimiento'])) . ': ' . $m['movimientos'] . ' movimiento(s), ' . $m['unidades'] . ' unidad(es).';
                }
                if (!$lineas) {
                    $lineas[] = 'Sin movimientos de inventario en el periodo.';
                }
                $resumen = $pdo->query(
                    "SELECT COUNT(*) AS productos, COALESCE(SUM(cantidad_existente), 0) AS unidades,
                            COALESCE(SUM(cantidad_existente * costo_compra), 0) AS valor,
                            COALESCE(SUM(estado = 'agotado'), 0) AS agotados
                     FROM productos WHERE estado <> 'inactivo'"
                )->fetch();
                $lineas[] = 'Existencia actual: ' . $resumen['unidades'] . ' unidad(es) en ' . $resumen['productos'] . ' producto(s), valor a costo ' . dinero($resumen['valor']) . '.';
                $lineas[] = 'Productos agotados: ' . $resumen['agotados'] . '.';

                $pdo->prepare('INSERT INTO reportes_operativos (id_area, id_usuario, titulo, descripcion) VALUES (3, ?, ?, ?)')
                    ->execute([usuarioId(), 'Reporte operativo del ' . $desde . ' al ' . $hasta, implode("\n", $lineas)]);
                aviso('ok', 'Reporte operativo generado.');
                break;
        }
    } catch (Throwable $ex) {
        aviso('error', mensajeError($ex));
    }
    redirigir($s);
}

inicioPagina('Operaciones y almacén', $secciones, $s);

if ($s === 'avisos') {
    avisosArea($pdo, 3);
} elseif ($s === 'inventario') {
    $productos = $pdo->query(
        "SELECT p.*, (SELECT GROUP_CONCAT(CONCAT(u.nombre, ': ', iu.cantidad) SEPARATOR ' · ')
                      FROM inventario_ubicacion iu JOIN ubicaciones u ON u.id_ubicacion = iu.id_ubicacion
                      WHERE iu.id_producto = p.id_producto AND iu.cantidad > 0) AS por_ubicacion
         FROM productos p ORDER BY p.id_producto"
    )->fetchAll();
    $unidades = 0;
    $valor = 0;
    $agotados = 0;
    foreach ($productos as $p) {
        if ($p['estado'] === 'inactivo') {
            continue;
        }
        $unidades += $p['cantidad_existente'];
        $valor += $p['cantidad_existente'] * $p['costo_compra'];
        if ($p['estado'] === 'agotado') {
            $agotados++;
        }
    }
    ?>
    <div class="tarjetas-datos">
        <div class="dato"><span>Productos</span><strong><?php echo count($productos); ?></strong></div>
        <div class="dato"><span>Unidades en existencia</span><strong><?php echo (int) $unidades; ?></strong></div>
        <div class="dato"><span>Valor a costo</span><strong><?php echo dinero($valor); ?></strong></div>
        <div class="dato"><span>Agotados</span><strong><?php echo $agotados; ?></strong></div>
    </div>

    <div class="bloque">
        <h3>Control de inventario</h3>
        <table class="tabla">
            <thead><tr><th>ID</th><th>Descripción</th><th>Estado</th><th class="num">Existencia</th><th>Por ubicación</th><th class="num">Costo de compra</th></tr></thead>
            <tbody>
            <?php foreach ($productos as $p): ?>
                <tr>
                    <td><?php echo (int) $p['id_producto']; ?></td>
                    <td><?php echo e($p['descripcion']); ?></td>
                    <td><?php echo insignia($p['estado']); ?></td>
                    <td class="num"><?php echo (int) $p['cantidad_existente']; ?></td>
                    <td><small><?php echo e($p['por_ubicacion'] ?: '—'); ?></small></td>
                    <td class="num"><?php echo dinero($p['costo_compra']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="bloque">
        <h3>Dar de alta un producto</h3>
        <?php abrirForm('inventario', 'formulario-grid'); ?>
            <input type="hidden" name="accion" value="producto_crear">
            <div class="campo todo"><label for="descripcion">Descripción</label><input type="text" id="descripcion" name="descripcion" maxlength="300" required></div>
            <div class="campo"><label for="costo_compra">Costo de compra</label><input type="number" id="costo_compra" name="costo_compra" min="0" step="0.01" required></div>
            <div class="campo"><label for="costo_mercado">Costo de mercado</label><input type="number" id="costo_mercado" name="costo_mercado" min="0" step="0.01" required></div>
            <div class="campo"><label for="imagen">Imagen (nombre del archivo)</label><input type="text" id="imagen" name="imagen" maxlength="100" placeholder="laptop.jpg"></div>
            <div class="acciones"><button class="boton-principal" type="submit">Agregar producto</button></div>
        </form>
    </div>
    <?php
} elseif ($s === 'movimientos') {
    $productos = $pdo->query("SELECT id_producto, descripcion, costo_compra, cantidad_existente FROM productos WHERE estado <> 'inactivo' ORDER BY id_producto")->fetchAll();
    ?>
    <div class="bloque">
        <h3>Actualizar inventario</h3>
        <?php abrirForm('movimientos', 'formulario-grid'); ?>
            <input type="hidden" name="accion" value="movimiento_crear">
            <div class="campo doble">
                <label for="tipo">Tipo de movimiento</label>
                <select id="tipo" name="tipo" required>
                    <option value="entrada">Recepción (entrada)</option>
                    <option value="devolucion">Devolución</option>
                    <option value="merma">Merma</option>
                    <option value="movimiento_interno">Movimiento interno</option>
                </select>
            </div>
            <div class="campo"><label for="ubicacion_fija">Ubicación</label><input type="text" id="ubicacion_fija" value="Recepción" readonly></div>

            <div class="campo doble"><label for="id_producto">ID y producto</label>
                <select id="id_producto" name="id_producto" required>
                    <?php foreach ($productos as $p): ?>
                        <option value="<?php echo (int) $p['id_producto']; ?>" data-desc="<?php echo e($p['descripcion']); ?>" data-costo="<?php echo e($p['costo_compra']); ?>">
                            <?php echo (int) $p['id_producto']; ?> · <?php echo e($p['descripcion']); ?> (existencia <?php echo (int) $p['cantidad_existente']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo"><label for="cantidad">Cantidad</label><input type="number" id="cantidad" name="cantidad" min="1" value="1" required></div>

            <div class="campo doble"><label for="descripcion">Descripción</label><input type="text" id="descripcion" name="descripcion" maxlength="300"></div>
            <div class="campo" data-tipos="entrada devolucion movimiento_interno"><label for="estado_producto">Estado</label><input type="text" id="estado_producto" name="estado_producto" list="estados" maxlength="100" value="Nuevo"></div>
            <datalist id="estados"><option value="Nuevo"><option value="Usado"><option value="Dañado"><option value="Reparado"></datalist>

            <div class="campo" data-tipos="entrada"><label for="costo_compra">Costo de compra</label><input type="number" id="costo_compra" name="costo_compra" min="0.01" step="0.01"></div>
            <div class="campo doble" data-tipos="devolucion merma"><label for="motivo">Motivo</label><input type="text" id="motivo" name="motivo" maxlength="300"></div>
            <div class="campo" data-tipos="merma movimiento_interno"><label for="ubicacion_actual">Ubicación actual</label>
                <select id="ubicacion_actual" name="ubicacion_actual"><?php foreach ($ubicaciones as $u): ?><option><?php echo e($u); ?></option><?php endforeach; ?></select>
            </div>
            <div class="campo" data-tipos="movimiento_interno"><label for="nueva_ubicacion">Nueva ubicación</label>
                <select id="nueva_ubicacion" name="nueva_ubicacion"><?php foreach ($ubicaciones as $u): ?><option><?php echo e($u); ?></option><?php endforeach; ?></select>
            </div>

            <div class="acciones"><button class="boton-principal" type="submit">Registrar movimiento</button></div>
        </form>
    </div>
    <?php
    $pie = <<<'HTML'
<script>
    const tipo = document.getElementById('tipo');
    const producto = document.getElementById('id_producto');
    const descripcion = document.getElementById('descripcion');
    const costo = document.getElementById('costo_compra');
    const fija = document.getElementById('ubicacion_fija');
    const condicionales = document.querySelectorAll('[data-tipos]');

    function mostrar() {
        condicionales.forEach(function (c) {
            const activo = c.dataset.tipos.split(' ').indexOf(tipo.value) !== -1;
            c.style.display = activo ? '' : 'none';
            c.querySelectorAll('input, select').forEach(function (i) { i.disabled = !activo; });
        });
        fija.parentElement.style.display = (tipo.value === 'entrada' || tipo.value === 'devolucion') ? '' : 'none';
    }

    function rellenar() {
        const op = producto.options[producto.selectedIndex];
        if (!op) { return; }
        descripcion.value = op.dataset.desc || '';
        costo.value = op.dataset.costo || '';
    }

    tipo.addEventListener('change', mostrar);
    producto.addEventListener('change', rellenar);
    mostrar();
    rellenar();
</script>
HTML;
} elseif ($s === 'historial') {
    $movimientos = $pdo->query(
        "SELECT m.*, p.descripcion AS producto, u.nombre AS usuario
         FROM movimientos_inventario m
         JOIN productos p ON p.id_producto = m.id_producto
         JOIN usuarios u ON u.id_usuario = m.id_usuario
         ORDER BY m.fecha DESC, m.id_movimiento DESC LIMIT 100"
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>Últimos 100 movimientos</h3>
        <?php if (!$movimientos): ?>
            <p class="vacio">Aún no hay movimientos.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>Fecha</th><th>Tipo</th><th>Producto</th><th class="num">Cant.</th><th>Origen → destino</th><th>Motivo</th><th>Usuario</th></tr></thead>
            <tbody>
            <?php foreach ($movimientos as $m): ?>
                <tr>
                    <td><?php echo fechaHora($m['fecha']); ?></td>
                    <td><?php echo insignia($m['tipo_movimiento']); ?></td>
                    <td><?php echo (int) $m['id_producto']; ?> · <?php echo e($m['producto']); ?></td>
                    <td class="num"><?php echo (int) $m['cantidad']; ?></td>
                    <td><?php echo e(($m['ubicacion_actual'] ?: '—') . ' → ' . ($m['nueva_ubicacion'] ?: '—')); ?></td>
                    <td><?php echo e($m['motivo']); ?></td>
                    <td><?php echo e($m['usuario']); ?></td>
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
         JOIN usuarios u ON u.id_usuario = r.id_usuario WHERE r.id_area = 3 ORDER BY r.fecha DESC LIMIT 15'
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
