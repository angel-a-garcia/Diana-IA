<?php
require 'base.php';
requerirArea(5);

$secciones = [
    'avisos' => 'Avisos',
    'reclamos' => 'Reclamos',
    'proveedores' => 'Proveedores',
    'compras' => 'Compras'
];
$s = seccionActual($secciones);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    try {
        switch (post('accion')) {
            case 'reclamo_crear':
                $consulta = $pdo->prepare('SELECT id_proveedor FROM proveedores WHERE id_proveedor = ?');
                $consulta->execute([entero('id_proveedor')]);
                if (!$consulta->fetchColumn()) {
                    fallar('Selecciona un proveedor válido.');
                }
                if (!filter_var(post('correo'), FILTER_VALIDATE_EMAIL)) {
                    fallar('Escribe un correo válido para el reclamo.');
                }
                if (mb_strlen(post('motivo')) < 3 || mb_strlen(post('motivo')) > 200) {
                    fallar('Escribe el motivo (máximo 200 caracteres).');
                }
                if (mb_strlen(post('reclamo')) < 10) {
                    fallar('Describe el reclamo con al menos 10 caracteres.');
                }
                $pdo->prepare(
                    'INSERT INTO reclamos_proveedores (id_proveedor, id_usuario, correo_contacto, motivo, reclamo) VALUES (?, ?, ?, ?, ?)'
                )->execute([entero('id_proveedor'), usuarioId(), post('correo'), post('motivo'), post('reclamo')]);
                aviso('ok', 'Reclamo registrado.');
                break;

            case 'reclamo_estado':
                if (!in_array(post('estado'), ['en_revision', 'resuelto', 'rechazado'], true)) {
                    fallar('Estado no válido.');
                }
                $pdo->prepare('UPDATE reclamos_proveedores SET estado = ? WHERE id_reclamo = ?')->execute([post('estado'), entero('id_reclamo')]);
                aviso('ok', 'Reclamo actualizado.');
                break;

            case 'proveedor_crear':
                if (mb_strlen(post('nombre')) < 3) {
                    fallar('Escribe el nombre del proveedor.');
                }
                if (post('correo') !== '' && !filter_var(post('correo'), FILTER_VALIDATE_EMAIL)) {
                    fallar('El correo del proveedor no es válido.');
                }
                $pdo->prepare('INSERT INTO proveedores (nombre, correo, telefono, direccion) VALUES (?, ?, ?, ?)')
                    ->execute([post('nombre'), post('correo') ?: null, post('telefono') ?: null, post('direccion') ?: null]);
                aviso('ok', 'Proveedor agregado.');
                break;

            case 'proveedor_estado':
                if (!in_array(post('estado'), ['activo', 'inactivo'], true)) {
                    fallar('Estado no válido.');
                }
                $pdo->prepare('UPDATE proveedores SET estado = ? WHERE id_proveedor = ?')->execute([post('estado'), entero('id_proveedor')]);
                aviso('ok', 'Proveedor actualizado.');
                break;
        }
    } catch (Throwable $ex) {
        aviso('error', mensajeError($ex));
    }
    redirigir($s);
}

inicioPagina('Compras y proveedores', $secciones, $s);

if ($s === 'avisos') {
    avisosArea($pdo, 5);
} elseif ($s === 'reclamos') {
    $proveedores = $pdo->query("SELECT id_proveedor, nombre, correo FROM proveedores WHERE estado = 'activo' ORDER BY nombre")->fetchAll();
    $reclamos = $pdo->query(
        'SELECT r.*, p.nombre AS proveedor, u.nombre AS usuario
         FROM reclamos_proveedores r
         JOIN proveedores p ON p.id_proveedor = r.id_proveedor
         JOIN usuarios u ON u.id_usuario = r.id_usuario
         ORDER BY r.fecha DESC LIMIT 50'
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>Nuevo reclamo</h3>
        <?php abrirForm('reclamos', 'formulario-grid'); ?>
            <input type="hidden" name="accion" value="reclamo_crear">
            <div class="campo"><label for="id_proveedor">Proveedor</label>
                <select id="id_proveedor" name="id_proveedor" required>
                    <?php foreach ($proveedores as $p): ?>
                        <option value="<?php echo (int) $p['id_proveedor']; ?>" data-correo="<?php echo e($p['correo']); ?>"><?php echo e($p['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo doble"><label for="correo">Correo</label><input type="email" id="correo" name="correo" maxlength="150" required></div>
            <div class="campo todo"><label for="motivo">Motivo</label><input type="text" id="motivo" name="motivo" maxlength="200" required></div>
            <div class="campo todo"><label for="reclamo">Reclamo</label><textarea id="reclamo" name="reclamo" maxlength="2000" required></textarea></div>
            <div class="acciones"><button class="boton-principal" type="submit">Registrar reclamo</button></div>
        </form>
    </div>

    <div class="bloque">
        <h3>Reclamos registrados</h3>
        <?php if (!$reclamos): ?>
            <p class="vacio">Aún no hay reclamos.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>Proveedor</th><th>Motivo</th><th>Reclamo</th><th>Estado</th><th>Fecha</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($reclamos as $r): ?>
                <tr>
                    <td><?php echo e($r['proveedor']); ?><br><small><?php echo e($r['correo_contacto']); ?></small></td>
                    <td><?php echo e($r['motivo']); ?></td>
                    <td><?php echo e($r['reclamo']); ?><br><small><?php echo e($r['usuario']); ?></small></td>
                    <td><?php echo insignia($r['estado']); ?></td>
                    <td><?php echo fechaCorta($r['fecha']); ?></td>
                    <td>
                        <?php if (in_array($r['estado'], ['pendiente', 'en_revision'], true)): ?>
                            <?php abrirForm('reclamos', 'en-linea'); ?>
                                <input type="hidden" name="accion" value="reclamo_estado">
                                <input type="hidden" name="id_reclamo" value="<?php echo (int) $r['id_reclamo']; ?>">
                                <?php if ($r['estado'] === 'pendiente'): ?><button class="btn" name="estado" value="en_revision">En revisión</button><?php endif; ?>
                                <button class="btn btn-ok" name="estado" value="resuelto">Resuelto</button>
                                <button class="btn btn-no" name="estado" value="rechazado">Rechazar</button>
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
    const proveedor = document.getElementById('id_proveedor');
    const correo = document.getElementById('correo');

    function rellenarCorreo() {
        const op = proveedor.options[proveedor.selectedIndex];
        correo.value = op ? (op.dataset.correo || '') : '';
    }

    if (proveedor) {
        proveedor.addEventListener('change', rellenarCorreo);
        rellenarCorreo();
    }
</script>
HTML;
} elseif ($s === 'proveedores') {
    $proveedores = $pdo->query('SELECT * FROM proveedores ORDER BY estado, nombre')->fetchAll();
    ?>
    <div class="bloque">
        <h3>Agregar proveedor</h3>
        <?php abrirForm('proveedores', 'formulario-grid'); ?>
            <input type="hidden" name="accion" value="proveedor_crear">
            <div class="campo doble"><label for="nombre">Nombre</label><input type="text" id="nombre" name="nombre" maxlength="150" required></div>
            <div class="campo"><label for="telefono">Teléfono</label><input type="text" id="telefono" name="telefono" maxlength="20"></div>
            <div class="campo doble"><label for="correo">Correo</label><input type="email" id="correo" name="correo" maxlength="150"></div>
            <div class="campo"><label for="direccion">Dirección</label><input type="text" id="direccion" name="direccion" maxlength="250"></div>
            <div class="acciones"><button class="boton-principal" type="submit">Agregar proveedor</button></div>
        </form>
    </div>

    <div class="bloque">
        <h3>Proveedores</h3>
        <table class="tabla">
            <thead><tr><th>Nombre</th><th>Correo</th><th>Teléfono</th><th>Dirección</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($proveedores as $p): ?>
                <tr>
                    <td><?php echo e($p['nombre']); ?></td>
                    <td><?php echo e($p['correo']); ?></td>
                    <td><?php echo e($p['telefono']); ?></td>
                    <td><?php echo e($p['direccion']); ?></td>
                    <td><?php echo insignia($p['estado']); ?></td>
                    <td>
                        <?php abrirForm('proveedores', 'en-linea'); ?>
                            <input type="hidden" name="accion" value="proveedor_estado">
                            <input type="hidden" name="id_proveedor" value="<?php echo (int) $p['id_proveedor']; ?>">
                            <?php if ($p['estado'] === 'activo'): ?>
                                <button class="btn btn-gris" name="estado" value="inactivo">Desactivar</button>
                            <?php else: ?>
                                <button class="btn btn-ok" name="estado" value="activo">Activar</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
} elseif ($s === 'compras') {
    $compras = $pdo->query(
        'SELECT c.id_compra, c.total, c.estado, c.fecha_compra, p.nombre AS proveedor, a.nombre AS area
         FROM compras c
         JOIN proveedores p ON p.id_proveedor = c.id_proveedor
         JOIN areas a ON a.id_area = c.id_area
         ORDER BY c.fecha_compra DESC, c.id_compra DESC LIMIT 40'
    )->fetchAll();
    $detalle = [];
    foreach ($pdo->query('SELECT d.id_compra, d.cantidad, d.costo_unitario, pr.descripcion FROM detalle_compras d JOIN productos pr ON pr.id_producto = d.id_producto')->fetchAll() as $d) {
        $detalle[$d['id_compra']][] = $d;
    }
    ?>
    <div class="bloque">
        <h3>Compras a proveedores</h3>
        <p class="vacio" style="margin-bottom: 14px;">Las compras se registran desde Administración y finanzas, junto con su pago y aprobación.</p>
        <?php if (!$compras): ?>
            <p class="vacio">Aún no hay compras.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>#</th><th>Proveedor</th><th>Área</th><th>Productos</th><th class="num">Total</th><th>Estado</th><th>Fecha</th></tr></thead>
            <tbody>
            <?php foreach ($compras as $c): ?>
                <tr>
                    <td><?php echo (int) $c['id_compra']; ?></td>
                    <td><?php echo e($c['proveedor']); ?></td>
                    <td><?php echo e($c['area']); ?></td>
                    <td>
                        <?php foreach ($detalle[$c['id_compra']] ?? [] as $d): ?>
                            <?php echo (int) $d['cantidad']; ?> × <?php echo e($d['descripcion']); ?> (<?php echo dinero($d['costo_unitario']); ?>)<br>
                        <?php endforeach; ?>
                    </td>
                    <td class="num"><?php echo dinero($c['total']); ?></td>
                    <td><?php echo insignia($c['estado']); ?></td>
                    <td><?php echo fechaCorta($c['fecha_compra']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php
}

finPagina($pie ?? '');
