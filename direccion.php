<?php
require 'base.php';
requerirArea(1);

$secciones = [
    'gastos' => 'Gastos por aprobar',
    'presupuestos' => 'Presupuestos',
    'propuestas' => 'Propuestas de venta',
    'juntas' => 'Juntas',
    'comunicados' => 'Comunicados',
    'cuentas' => 'Cuentas'
];
$s = seccionActual($secciones);
$areas = listaAreas($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    try {
        switch (post('accion')) {
            case 'gasto_resolver':
                requerirDirector();
                $idGasto = entero('id_gasto');
                $aprobar = post('decision') === 'aprobado';
                $pdo->beginTransaction();

                $consulta = $pdo->prepare('SELECT estado FROM solicitudes_gastos WHERE id_gasto = ? FOR UPDATE');
                $consulta->execute([$idGasto]);
                if ($consulta->fetchColumn() !== 'pendiente') {
                    fallar('Ese reporte ya fue resuelto.');
                }

                $pdo->prepare(
                    'UPDATE solicitudes_gastos SET estado = ?, id_director = ?, observaciones = ?, fecha_respuesta = NOW()
                     WHERE id_gasto = ?'
                )->execute([$aprobar ? 'aprobado' : 'rechazado', usuarioId(), post('observaciones') ?: null, $idGasto]);

                $pdo->prepare("UPDATE pagos SET estado = ?, id_director = ? WHERE id_gasto = ? AND estado = 'pendiente'")
                    ->execute([$aprobar ? 'aprobado' : 'rechazado', usuarioId(), $idGasto]);

                $pdo->prepare(
                    "UPDATE compras SET estado = ?, id_director = ?
                     WHERE estado = 'pendiente' AND id_compra IN (
                         SELECT pc.id_compra FROM pagos_compras pc
                         JOIN pagos p ON p.id_pago = pc.id_pago WHERE p.id_gasto = ?)"
                )->execute([$aprobar ? 'aprobada' : 'rechazada', usuarioId(), $idGasto]);

                if ($aprobar) {
                    $pdo->prepare(
                        "UPDATE nominas SET estado = 'aprobada'
                         WHERE estado = 'pendiente' AND id_nomina IN (
                             SELECT pn.id_nomina FROM pagos_nomina pn
                             JOIN pagos p ON p.id_pago = pn.id_pago WHERE p.id_gasto = ?)"
                    )->execute([$idGasto]);
                }

                $pdo->commit();
                aviso('ok', $aprobar ? 'Gasto aprobado.' : 'Gasto rechazado.');
                break;

            case 'presupuesto_resolver':
                requerirDirector();
                $aprobar = post('decision') === 'aprobado';
                $consulta = $pdo->prepare(
                    "UPDATE presupuestos SET estado = ?, id_director = ? WHERE id_presupuesto = ? AND estado = 'pendiente'"
                );
                $consulta->execute([$aprobar ? 'aprobado' : 'rechazado', usuarioId(), entero('id_presupuesto')]);
                if (!$consulta->rowCount()) {
                    fallar('Ese presupuesto ya fue resuelto.');
                }
                aviso('ok', $aprobar ? 'Presupuesto aprobado.' : 'Presupuesto rechazado.');
                break;

            case 'solicitud_resolver':
                requerirDirector();
                $aprobar = post('decision') === 'aprobado';
                $pdo->beginTransaction();

                $consulta = $pdo->prepare('SELECT * FROM solicitudes_presupuesto WHERE id_solicitud = ? FOR UPDATE');
                $consulta->execute([entero('id_solicitud')]);
                $solicitud = $consulta->fetch();
                if (!$solicitud || $solicitud['estado'] !== 'pendiente') {
                    fallar('Esa solicitud ya fue resuelta.');
                }

                $pdo->prepare(
                    'UPDATE solicitudes_presupuesto SET estado = ?, id_director = ?, observaciones = ?, fecha_respuesta = NOW()
                     WHERE id_solicitud = ?'
                )->execute([$aprobar ? 'aprobado' : 'rechazado', usuarioId(), post('observaciones') ?: null, $solicitud['id_solicitud']]);

                if ($aprobar) {
                    $actualizar = $pdo->prepare(
                        "UPDATE presupuestos SET monto_asignado = monto_asignado + ?
                         WHERE id_area = ? AND periodo = ? AND estado = 'aprobado'"
                    );
                    $actualizar->execute([$solicitud['monto_solicitado'], $solicitud['id_area'], periodoActual()]);
                    if (!$actualizar->rowCount()) {
                        $pdo->prepare(
                            "INSERT INTO presupuestos (id_area, periodo, monto_asignado, estado, id_director)
                             VALUES (?, ?, ?, 'aprobado', ?)"
                        )->execute([$solicitud['id_area'], periodoActual(), $solicitud['monto_solicitado'], usuarioId()]);
                    }
                }

                $pdo->commit();
                aviso('ok', $aprobar ? 'Solicitud aprobada y presupuesto actualizado.' : 'Solicitud rechazada.');
                break;

            case 'propuesta_resolver':
                requerirDirector();
                $aprobar = post('decision') === 'aprobada';
                $consulta = $pdo->prepare(
                    "UPDATE propuestas_venta SET estado = ?, id_director = ?, observaciones = ?, fecha_respuesta = NOW()
                     WHERE id_propuesta = ? AND estado = 'pendiente'"
                );
                $consulta->execute([$aprobar ? 'aprobada' : 'rechazada', usuarioId(), post('observaciones') ?: null, entero('id_propuesta')]);
                if (!$consulta->rowCount()) {
                    fallar('Esa propuesta ya fue resuelta.');
                }
                aviso('ok', $aprobar ? 'Propuesta aprobada.' : 'Propuesta rechazada.');
                break;

            case 'junta_crear':
                $motivo = post('motivo');
                if (mb_strlen($motivo) < 5) {
                    fallar('Escribe el motivo de la junta.');
                }
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', post('fecha')) || !preg_match('/^\d{2}:\d{2}$/', post('hora'))) {
                    fallar('Indica la fecha y la hora de la junta.');
                }
                $destino = areasElegidas($areas);
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO juntas (motivo, fecha, hora, id_creador) VALUES (?, ?, ?, ?)')
                    ->execute([$motivo, post('fecha'), post('hora'), usuarioId()]);
                $idJunta = (int) $pdo->lastInsertId();
                $insertar = $pdo->prepare('INSERT INTO junta_areas (id_junta, id_area) VALUES (?, ?)');
                foreach ($destino as $idArea) {
                    $insertar->execute([$idJunta, $idArea]);
                }
                $pdo->commit();
                aviso('ok', 'Junta programada.');
                break;

            case 'comunicado_crear':
                $texto = post('comunicado');
                if (mb_strlen($texto) < 5) {
                    fallar('Escribe el comunicado.');
                }
                $destino = areasElegidas($areas);
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO comunicados (comunicado, id_area, id_emisor) VALUES (?, ?, ?)')
                    ->execute([$texto, $destino[0], usuarioId()]);
                $idComunicado = (int) $pdo->lastInsertId();
                $insertar = $pdo->prepare('INSERT INTO comunicado_areas (id_comunicado, id_area) VALUES (?, ?)');
                foreach ($destino as $idArea) {
                    $insertar->execute([$idComunicado, $idArea]);
                }
                $pdo->commit();
                aviso('ok', 'Comunicado enviado.');
                break;

            case 'cuenta_estado':
                requerirDirector();
                $estado = post('estado');
                if (!in_array($estado, ['activo', 'inactivo'], true)) {
                    fallar('Estado no válido.');
                }
                if (entero('id_usuario') === usuarioId()) {
                    fallar('No puedes cambiar el estado de tu propia cuenta.');
                }
                $pdo->prepare('UPDATE usuarios SET estado = ? WHERE id_usuario = ?')->execute([$estado, entero('id_usuario')]);
                aviso('ok', $estado === 'activo' ? 'Cuenta activada.' : 'Cuenta desactivada.');
                break;
        }
    } catch (Throwable $ex) {
        aviso('error', mensajeError($ex));
    }
    redirigir($s);
}

inicioPagina('Dirección general', $secciones, $s);

if ($s === 'gastos') {
    $pendientes = $pdo->query(
        "SELECT g.*, a.nombre AS area, u.nombre AS solicitante,
                (p.monto_asignado - p.monto_gastado) AS disponible,
                (SELECT GROUP_CONCAT(DISTINCT pg.tipo_operacion) FROM pagos pg WHERE pg.id_gasto = g.id_gasto) AS tipos
         FROM solicitudes_gastos g
         JOIN areas a ON a.id_area = g.id_area
         JOIN usuarios u ON u.id_usuario = g.id_usuario
         LEFT JOIN presupuestos p ON p.id_presupuesto = g.id_presupuesto
         WHERE g.estado = 'pendiente' ORDER BY g.fecha_solicitud"
    )->fetchAll();

    $resueltos = $pdo->query(
        "SELECT g.numero_reporte, g.descripcion, g.cotizacion, g.estado, g.fecha_respuesta, a.nombre AS area
         FROM solicitudes_gastos g JOIN areas a ON a.id_area = g.id_area
         WHERE g.estado <> 'pendiente' ORDER BY g.fecha_respuesta DESC LIMIT 15"
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>Reportes enviados por finanzas</h3>
        <?php if (!$pendientes): ?>
            <p class="vacio">No hay reportes pendientes.</p>
        <?php else: ?>
        <table class="tabla">
            <thead>
                <tr><th>N.º reporte</th><th>Área</th><th>Descripción</th><th class="num">Cotización</th><th class="num">Disponible</th><th>Resolver</th></tr>
            </thead>
            <tbody>
            <?php foreach ($pendientes as $g): ?>
                <tr>
                    <td><strong><?php echo e($g['numero_reporte']); ?></strong><br><small><?php echo e($g['tipos']); ?></small></td>
                    <td><?php echo e($g['area']); ?></td>
                    <td><?php echo e($g['descripcion']); ?><br><small>Solicita: <?php echo e($g['solicitante']); ?> · <?php echo fechaCorta($g['fecha_solicitud']); ?></small></td>
                    <td class="num"><?php echo dinero($g['cotizacion']); ?></td>
                    <td class="num">
                        <?php if ($g['disponible'] === null): ?>
                            <small>Sin presupuesto</small>
                        <?php else: ?>
                            <?php echo dinero($g['disponible']); ?>
                            <?php if ($g['cotizacion'] > $g['disponible']): ?><br><small>Excede el disponible</small><?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php abrirForm('gastos', 'en-linea'); ?>
                            <input type="hidden" name="accion" value="gasto_resolver">
                            <input type="hidden" name="id_gasto" value="<?php echo (int) $g['id_gasto']; ?>">
                            <input type="text" name="observaciones" placeholder="Observaciones" maxlength="200">
                            <button class="btn btn-ok" name="decision" value="aprobado">Aprobar</button>
                            <button class="btn btn-no" name="decision" value="rechazado">Rechazar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="bloque">
        <h3>Últimas resoluciones</h3>
        <?php if (!$resueltos): ?>
            <p class="vacio">Aún no hay resoluciones.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>N.º reporte</th><th>Área</th><th>Descripción</th><th class="num">Monto</th><th>Estado</th><th>Fecha</th></tr></thead>
            <tbody>
            <?php foreach ($resueltos as $g): ?>
                <tr>
                    <td><?php echo e($g['numero_reporte']); ?></td>
                    <td><?php echo e($g['area']); ?></td>
                    <td><?php echo e($g['descripcion']); ?></td>
                    <td class="num"><?php echo dinero($g['cotizacion']); ?></td>
                    <td><?php echo insignia($g['estado']); ?></td>
                    <td><?php echo fechaCorta($g['fecha_respuesta']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php
} elseif ($s === 'presupuestos') {
    $pendientes = $pdo->query(
        "SELECT p.*, COALESCE(a.nombre, 'Presupuesto general') AS area
         FROM presupuestos p LEFT JOIN areas a ON a.id_area = p.id_area
         WHERE p.estado = 'pendiente' ORDER BY p.fecha_creacion"
    )->fetchAll();

    $rubros = [];
    foreach ($pdo->query('SELECT id_presupuesto, rubro, monto_final FROM presupuesto_detalle')->fetchAll() as $r) {
        $rubros[$r['id_presupuesto']][] = $r;
    }

    $solicitudes = $pdo->query(
        "SELECT s.*, a.nombre AS area, u.nombre AS solicitante
         FROM solicitudes_presupuesto s
         JOIN areas a ON a.id_area = s.id_area
         JOIN usuarios u ON u.id_usuario = s.id_usuario
         WHERE s.estado = 'pendiente' ORDER BY s.fecha_solicitud"
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>Presupuestos por aprobar</h3>
        <?php if (!$pendientes): ?>
            <p class="vacio">No hay presupuestos pendientes.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>Área</th><th>Periodo</th><th class="num">Monto</th><th>Rubros</th><th>Resolver</th></tr></thead>
            <tbody>
            <?php foreach ($pendientes as $p): ?>
                <tr>
                    <td><?php echo e($p['area']); ?></td>
                    <td><?php echo e($p['periodo']); ?></td>
                    <td class="num"><?php echo dinero($p['monto_asignado']); ?></td>
                    <td>
                        <?php if (!empty($rubros[$p['id_presupuesto']])): ?>
                            <details><summary>Ver rubros</summary><ul>
                            <?php foreach ($rubros[$p['id_presupuesto']] as $r): ?>
                                <li><?php echo e($r['rubro']); ?>: <?php echo dinero($r['monto_final']); ?></li>
                            <?php endforeach; ?>
                            </ul></details>
                        <?php else: ?>
                            <small>Sin detalle</small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php abrirForm('presupuestos', 'en-linea'); ?>
                            <input type="hidden" name="accion" value="presupuesto_resolver">
                            <input type="hidden" name="id_presupuesto" value="<?php echo (int) $p['id_presupuesto']; ?>">
                            <button class="btn btn-ok" name="decision" value="aprobado">Aprobar</button>
                            <button class="btn btn-no" name="decision" value="rechazado">Rechazar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="bloque">
        <h3>Solicitudes de presupuesto adicional</h3>
        <?php if (!$solicitudes): ?>
            <p class="vacio">No hay solicitudes pendientes.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>Área</th><th>Motivo</th><th class="num">Monto</th><th>Resolver</th></tr></thead>
            <tbody>
            <?php foreach ($solicitudes as $r): ?>
                <tr>
                    <td><?php echo e($r['area']); ?><br><small><?php echo e($r['solicitante']); ?></small></td>
                    <td><?php echo e($r['motivo']); ?></td>
                    <td class="num"><?php echo dinero($r['monto_solicitado']); ?></td>
                    <td>
                        <?php abrirForm('presupuestos', 'en-linea'); ?>
                            <input type="hidden" name="accion" value="solicitud_resolver">
                            <input type="hidden" name="id_solicitud" value="<?php echo (int) $r['id_solicitud']; ?>">
                            <input type="text" name="observaciones" placeholder="Observaciones" maxlength="200">
                            <button class="btn btn-ok" name="decision" value="aprobado">Aprobar</button>
                            <button class="btn btn-no" name="decision" value="rechazado">Rechazar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="bloque">
        <h3>Presupuesto del periodo <?php echo e(periodoActual()); ?></h3>
        <?php tablaPresupuestos(resumenPresupuestos($pdo, periodoActual())); ?>
    </div>
    <?php
} elseif ($s === 'propuestas') {
    $pendientes = $pdo->query(
        "SELECT pv.id_propuesta, pv.fecha_propuesta, c.nombre AS cliente, c.correo, u.nombre AS vendedor
         FROM propuestas_venta pv
         JOIN clientes c ON c.id_cliente = pv.id_cliente
         JOIN usuarios u ON u.id_usuario = pv.id_usuario
         WHERE pv.estado = 'pendiente' ORDER BY pv.fecha_propuesta"
    )->fetchAll();

    $detalles = [];
    if ($pendientes) {
        $ids = array_column($pendientes, 'id_propuesta');
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $consulta = $pdo->prepare(
            "SELECT d.*, p.descripcion FROM detalle_propuestas d
             JOIN productos p ON p.id_producto = d.id_producto
             WHERE d.id_propuesta IN ($marcas)"
        );
        $consulta->execute($ids);
        foreach ($consulta->fetchAll() as $d) {
            $detalles[$d['id_propuesta']][] = $d;
        }
    }
    ?>
    <div class="bloque">
        <h3>Propuestas pendientes de aprobación</h3>
        <?php if (!$pendientes): ?>
            <p class="vacio">No hay propuestas pendientes.</p>
        <?php endif; ?>
        <?php foreach ($pendientes as $p): ?>
            <?php $total = 0; ?>
            <div class="nota">
                <strong>Propuesta #<?php echo (int) $p['id_propuesta']; ?></strong> · <?php echo e($p['cliente']); ?> (<?php echo e($p['correo']); ?>)
                <br><small>Vendedor: <?php echo e($p['vendedor']); ?> · <?php echo fechaCorta($p['fecha_propuesta']); ?></small>
                <table class="tabla">
                    <thead><tr><th>Producto</th><th class="num">Cant.</th><th class="num">Costo compra</th><th class="num">Costo venta</th><th class="num">Desc.</th><th class="num">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($detalles[$p['id_propuesta']] ?? [] as $d): ?>
                        <?php $linea = totalLinea($d); $total += $linea; ?>
                        <tr>
                            <td><?php echo e($d['descripcion']); ?></td>
                            <td class="num"><?php echo (int) $d['cantidad']; ?></td>
                            <td class="num"><?php echo dinero($d['costo_compra']); ?></td>
                            <td class="num"><?php echo dinero($d['costo_venta']); ?></td>
                            <td class="num"><?php echo $d['tipo_descuento'] === 'monto' ? dinero($d['descuento']) : e($d['descuento']) . '%'; ?></td>
                            <td class="num"><?php echo dinero($linea); ?>
                                <?php if ($linea / $d['cantidad'] < $d['costo_compra']): ?><br><small>Bajo el costo</small><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr><td colspan="5">Total de la propuesta</td><td class="num"><?php echo dinero($total); ?></td></tr></tfoot>
                </table>
                <?php abrirForm('propuestas', 'en-linea'); ?>
                    <input type="hidden" name="accion" value="propuesta_resolver">
                    <input type="hidden" name="id_propuesta" value="<?php echo (int) $p['id_propuesta']; ?>">
                    <input type="text" name="observaciones" placeholder="Observaciones" maxlength="200">
                    <button class="btn btn-ok" name="decision" value="aprobada">Aprobar</button>
                    <button class="btn btn-no" name="decision" value="rechazada">Rechazar</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
} elseif ($s === 'juntas') {
    $juntas = $pdo->query(
        "SELECT j.motivo, j.fecha, j.hora, GROUP_CONCAT(a.nombre SEPARATOR ', ') AS areas
         FROM juntas j
         JOIN junta_areas ja ON ja.id_junta = j.id_junta
         JOIN areas a ON a.id_area = ja.id_area
         GROUP BY j.id_junta ORDER BY j.fecha DESC, j.hora DESC LIMIT 20"
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>Programar junta</h3>
        <?php abrirForm('juntas', 'formulario-grid'); ?>
            <input type="hidden" name="accion" value="junta_crear">
            <div class="campo todo"><label for="motivo">Motivo de la junta</label><input type="text" id="motivo" name="motivo" maxlength="300" required></div>
            <div class="campo"><label for="fecha">Fecha</label><input type="date" id="fecha" name="fecha" required></div>
            <div class="campo"><label for="hora">Hora</label><input type="time" id="hora" name="hora" required></div>
            <div class="campo todo"><label>Áreas a las que va dirigida</label><?php checksAreas($areas); ?></div>
            <div class="acciones"><button class="boton-principal" type="submit">Programar junta</button></div>
        </form>
    </div>
    <div class="bloque">
        <h3>Juntas programadas</h3>
        <?php if (!$juntas): ?>
            <p class="vacio">Aún no hay juntas.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>Motivo</th><th>Fecha</th><th>Hora</th><th>Áreas</th></tr></thead>
            <tbody>
            <?php foreach ($juntas as $j): ?>
                <tr><td><?php echo e($j['motivo']); ?></td><td><?php echo fechaCorta($j['fecha']); ?></td><td><?php echo e(substr($j['hora'], 0, 5)); ?></td><td><?php echo e($j['areas']); ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php
} elseif ($s === 'comunicados') {
    $comunicados = $pdo->query(
        "SELECT c.comunicado, c.fecha, GROUP_CONCAT(a.nombre SEPARATOR ', ') AS areas
         FROM comunicados c
         JOIN comunicado_areas ca ON ca.id_comunicado = c.id_comunicado
         JOIN areas a ON a.id_area = ca.id_area
         GROUP BY c.id_comunicado ORDER BY c.fecha DESC LIMIT 15"
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>Enviar comunicado</h3>
        <?php abrirForm('comunicados', 'formulario-grid'); ?>
            <input type="hidden" name="accion" value="comunicado_crear">
            <div class="campo todo"><label for="comunicado">Comunicado</label><textarea id="comunicado" name="comunicado" maxlength="2000" required></textarea></div>
            <div class="campo todo"><label>Área a la que va dirigido</label><?php checksAreas($areas); ?></div>
            <div class="acciones"><button class="boton-principal" type="submit">Enviar comunicado</button></div>
        </form>
    </div>
    <div class="bloque">
        <h3>Comunicados enviados</h3>
        <?php if (!$comunicados): ?>
            <p class="vacio">Aún no hay comunicados.</p>
        <?php endif; ?>
        <?php foreach ($comunicados as $c): ?>
            <div class="nota"><p><?php echo e($c['comunicado']); ?></p><small>Para: <?php echo e($c['areas']); ?> · <?php echo fechaHora($c['fecha']); ?></small></div>
        <?php endforeach; ?>
    </div>
    <?php
} elseif ($s === 'cuentas') {
    $usuarios = $pdo->query(
        "SELECT u.id_usuario, u.nombre, u.correo, u.telefono, u.puesto, u.rol, u.estado, u.fecha_registro, a.nombre AS area
         FROM usuarios u JOIN areas a ON a.id_area = u.id_area
         ORDER BY (u.estado = 'pendiente') DESC, u.fecha_registro DESC"
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>Cuentas de usuarios</h3>
        <table class="tabla">
            <thead><tr><th>Nombre</th><th>Correo</th><th>Área y puesto</th><th>Estado</th><th>Acción</th></tr></thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
                <tr>
                    <td><?php echo e($u['nombre']); ?><br><small><?php echo e($u['telefono']); ?></small></td>
                    <td><?php echo e($u['correo']); ?></td>
                    <td><?php echo e($u['area']); ?><br><small><?php echo e($u['puesto']); ?></small></td>
                    <td><?php echo insignia($u['estado']); ?></td>
                    <td>
                        <?php if ((int) $u['id_usuario'] !== usuarioId()): ?>
                            <?php abrirForm('cuentas', 'en-linea'); ?>
                                <input type="hidden" name="accion" value="cuenta_estado">
                                <input type="hidden" name="id_usuario" value="<?php echo (int) $u['id_usuario']; ?>">
                                <?php if ($u['estado'] !== 'activo'): ?>
                                    <button class="btn btn-ok" name="estado" value="activo">Activar</button>
                                <?php endif; ?>
                                <?php if ($u['estado'] !== 'inactivo'): ?>
                                    <button class="btn btn-no" name="estado" value="inactivo"><?php echo $u['estado'] === 'pendiente' ? 'Rechazar' : 'Desactivar'; ?></button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

finPagina();
