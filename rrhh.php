<?php
require 'base.php';
requerirArea(6);

$secciones = [
    'avisos' => 'Avisos',
    'asistencia' => 'Control de asistencia',
    'nomina' => 'Cálculo de nómina',
    'capacitaciones' => 'Capacitaciones',
    'personal' => 'Reporte de personal',
    'obreros' => 'Obreros'
];
$s = seccionActual($secciones);
$areas = listaAreas($pdo);
$turnos = ['Matutino' => '07:00', 'Vespertino' => '15:00', 'Nocturno' => '23:00'];

function fechaOk($fecha)
{
    return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $fecha);
}

function horasEntre($entrada, $salida)
{
    $e = strtotime('1970-01-01 ' . $entrada);
    $f = strtotime('1970-01-01 ' . $salida);
    if ($f <= $e) {
        $f += 86400;
    }
    return round(($f - $e) / 3600, 2);
}

function calcularNomina($pdo, $empleado, $desde, $hasta, $bono, $descuento)
{
    $consulta = $pdo->prepare(
        "SELECT COALESCE(SUM(horas_trabajadas), 0) AS horas, COALESCE(SUM(horas_extra), 0) AS extra,
                COALESCE(SUM(estado = 'falta'), 0) AS faltas
         FROM asistencias WHERE id_empleado = ? AND fecha BETWEEN ? AND ?"
    );
    $consulta->execute([$empleado['id_empleado'], $desde, $hasta]);
    $a = $consulta->fetch();

    $valorDia = $empleado['sueldo_base'] / 15;
    $valorHora = $valorDia / 8;
    $bruto = max(0, $empleado['sueldo_base'] - $a['faltas'] * $valorDia + $a['extra'] * $valorHora * 2);
    $neto = max(0, $bruto + $bono - $descuento);

    return [
        'horas' => (float) $a['horas'],
        'extra' => (float) $a['extra'],
        'faltas' => (int) $a['faltas'],
        'bruto' => round($bruto, 2),
        'neto' => round($neto, 2)
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    try {
        switch (post('accion')) {
            case 'obrero_crear':
                if (!preg_match('/^[\w\-]{1,50}$/', post('numero_control'))) {
                    fallar('El número de control solo puede tener letras, números y guiones.');
                }
                if (mb_strlen(post('nombre')) < 3) {
                    fallar('Escribe el nombre del obrero.');
                }
                $valida = false;
                foreach ($areas as $a) {
                    if ((int) $a['id_area'] === entero('id_area')) {
                        $valida = true;
                    }
                }
                if (!$valida) {
                    fallar('Selecciona el área del obrero.');
                }
                $pdo->prepare('INSERT INTO empleados (id_area, numero_control, nombre, puesto, sueldo_base) VALUES (?, ?, ?, ?, ?)')
                    ->execute([entero('id_area'), post('numero_control'), post('nombre'), post('puesto') ?: null, max(0, decimal('sueldo_base'))]);
                aviso('ok', 'Obrero agregado.');
                break;

            case 'obrero_estado':
                if (!in_array(post('estado'), ['activo', 'inactivo'], true)) {
                    fallar('Estado no válido.');
                }
                $pdo->prepare('UPDATE empleados SET estado = ? WHERE id_empleado = ?')->execute([post('estado'), entero('id_empleado')]);
                aviso('ok', 'Obrero actualizado.');
                break;

            case 'asistencia_registrar':
                $consulta = $pdo->prepare("SELECT id_empleado FROM empleados WHERE id_empleado = ? AND estado = 'activo'");
                $consulta->execute([entero('id_empleado')]);
                if (!$consulta->fetchColumn()) {
                    fallar('Selecciona un obrero activo.');
                }
                $turno = post('turno');
                if (!isset($turnos[$turno])) {
                    fallar('Selecciona el turno.');
                }
                if (!fechaOk(post('fecha'))) {
                    fallar('Indica la fecha.');
                }
                $estado = post('estado');
                if (!in_array($estado, ['asistencia', 'retardo', 'falta', 'permiso'], true)) {
                    fallar('Selecciona el estado.');
                }

                $entrada = null;
                $salida = null;
                $trabajadas = 0;
                $extra = 0;
                if ($estado === 'asistencia' || $estado === 'retardo') {
                    if (!preg_match('/^\d{2}:\d{2}$/', post('hora_entrada')) || !preg_match('/^\d{2}:\d{2}$/', post('hora_salida'))) {
                        fallar('Indica la hora de entrada y la de salida.');
                    }
                    $entrada = post('hora_entrada') . ':00';
                    $salida = post('hora_salida') . ':00';
                    $horas = horasEntre($entrada, $salida);
                    $trabajadas = min($horas, 8);
                    $extra = max(0, $horas - 8);

                    $diferencia = strtotime('1970-01-01 ' . $entrada) - strtotime('1970-01-01 ' . $turnos[$turno] . ':00');
                    if ($diferencia < -43200) {
                        $diferencia += 86400;
                    }
                    if ($estado === 'asistencia' && $diferencia > 600) {
                        $estado = 'retardo';
                    }
                }

                $pdo->prepare(
                    'INSERT INTO asistencias (id_empleado, turno, fecha, hora_entrada, hora_salida, estado, horas_trabajadas, horas_extra)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE hora_entrada = VALUES(hora_entrada), hora_salida = VALUES(hora_salida),
                         estado = VALUES(estado), horas_trabajadas = VALUES(horas_trabajadas), horas_extra = VALUES(horas_extra)'
                )->execute([entero('id_empleado'), $turno, post('fecha'), $entrada, $salida, $estado, $trabajadas, $extra]);
                aviso('ok', 'Asistencia registrada como ' . $estado . '.');
                break;

            case 'nomina_guardar':
                $desde = post('desde');
                $hasta = post('hasta');
                if (!fechaOk($desde) || !fechaOk($hasta) || $desde > $hasta) {
                    fallar('Indica un periodo válido.');
                }
                $bonos = $_POST['bono'] ?? [];
                $descuentos = $_POST['descuento'] ?? [];
                $existe = $pdo->prepare('SELECT 1 FROM nominas WHERE id_empleado = ? AND periodo_inicio = ? AND periodo_fin = ?');
                $insertar = $pdo->prepare(
                    'INSERT INTO nominas (id_empleado, periodo_inicio, periodo_fin, horas_trabajadas, horas_extra, faltas, bonos, descuentos, sueldo_bruto, sueldo_neto)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );

                $pdo->beginTransaction();
                $guardadas = 0;
                $omitidas = 0;
                foreach ($pdo->query("SELECT * FROM empleados WHERE estado = 'activo'")->fetchAll() as $emp) {
                    $existe->execute([$emp['id_empleado'], $desde, $hasta]);
                    if ($existe->fetchColumn()) {
                        $omitidas++;
                        continue;
                    }
                    $bono = max(0, (float) ($bonos[$emp['id_empleado']] ?? 0));
                    $descuento = max(0, (float) ($descuentos[$emp['id_empleado']] ?? 0));
                    $n = calcularNomina($pdo, $emp, $desde, $hasta, $bono, $descuento);
                    $insertar->execute([$emp['id_empleado'], $desde, $hasta, $n['horas'], $n['extra'], $n['faltas'], $bono, $descuento, $n['bruto'], $n['neto']]);
                    $guardadas++;
                }
                $pdo->commit();
                aviso('ok', $guardadas . ' nómina(s) guardada(s)' . ($omitidas ? ' y ' . $omitidas . ' omitida(s) por ya existir en ese periodo' : '') . '. Finanzas ya puede pagarlas.');
                break;

            case 'capacitacion_crear':
                if (mb_strlen(post('titulo')) < 3) {
                    fallar('Escribe el título.');
                }
                if (!in_array(post('tipo'), ['capacitacion', 'presentacion'], true)) {
                    fallar('Selecciona el tipo.');
                }
                if (!fechaOk(post('fecha')) || !preg_match('/^\d{2}:\d{2}$/', post('hora'))) {
                    fallar('Indica la fecha y la hora.');
                }
                $destino = areasElegidas($areas);
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO capacitaciones (titulo, descripcion, tipo, fecha, hora, lugar, id_creador) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([post('titulo'), post('descripcion') ?: null, post('tipo'), post('fecha'), post('hora'), post('lugar') ?: null, usuarioId()]);
                $idCapacitacion = (int) $pdo->lastInsertId();
                $insertar = $pdo->prepare('INSERT INTO capacitacion_areas (id_capacitacion, id_area) VALUES (?, ?)');
                foreach ($destino as $idArea) {
                    $insertar->execute([$idCapacitacion, $idArea]);
                }
                $pdo->commit();
                aviso('ok', 'Evento agendado y enviado a las áreas seleccionadas.');
                break;
        }
    } catch (Throwable $ex) {
        aviso('error', mensajeError($ex));
    }
    redirigir($s);
}

inicioPagina('Recursos humanos', $secciones, $s);

if ($s === 'avisos') {
    avisosArea($pdo, 6);
} elseif ($s === 'asistencia') {
    $empleados = $pdo->query("SELECT id_empleado, numero_control, nombre FROM empleados WHERE estado = 'activo' ORDER BY numero_control")->fetchAll();
    $desde = fechaOk($_GET['desde'] ?? '') ? $_GET['desde'] : date('Y-m-d', strtotime('-7 days'));
    $hasta = fechaOk($_GET['hasta'] ?? '') ? $_GET['hasta'] : date('Y-m-d');
    $consulta = $pdo->prepare(
        'SELECT a.*, e.numero_control, e.nombre FROM asistencias a
         JOIN empleados e ON e.id_empleado = a.id_empleado
         WHERE a.fecha BETWEEN ? AND ? ORDER BY a.fecha DESC, e.numero_control LIMIT 300'
    );
    $consulta->execute([$desde, $hasta]);
    $registros = $consulta->fetchAll();
    ?>
    <div class="bloque">
        <h3>Registrar asistencia</h3>
        <?php abrirForm('asistencia', 'formulario-grid'); ?>
            <input type="hidden" name="accion" value="asistencia_registrar">
            <div class="campo doble"><label for="id_empleado">ID, placa o N.º de control y nombre</label>
                <select id="id_empleado" name="id_empleado" required>
                    <?php foreach ($empleados as $e): ?><option value="<?php echo (int) $e['id_empleado']; ?>"><?php echo e($e['numero_control'] . ' · ' . $e['nombre']); ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="campo"><label for="fecha">Fecha</label><input type="date" id="fecha" name="fecha" value="<?php echo date('Y-m-d'); ?>" required></div>
            <div class="campo"><label for="turno">Turno</label>
                <select id="turno" name="turno"><?php foreach ($turnos as $nombre => $inicio): ?><option value="<?php echo e($nombre); ?>"><?php echo e($nombre . ' (' . $inicio . ')'); ?></option><?php endforeach; ?></select>
            </div>
            <div class="campo"><label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <option value="asistencia">Asistencia</option>
                    <option value="retardo">Retardo</option>
                    <option value="falta">Falta</option>
                    <option value="permiso">Permiso</option>
                </select>
            </div>
            <div class="campo"><label for="hora_entrada">Hora de entrada</label><input type="time" id="hora_entrada" name="hora_entrada"></div>
            <div class="campo"><label for="hora_salida">Hora de salida</label><input type="time" id="hora_salida" name="hora_salida"></div>
            <div class="acciones"><button class="boton-principal" type="submit">Registrar</button></div>
        </form>
        <p class="vacio" style="margin-top: 10px;">Si la entrada es más de 10 minutos tarde respecto al turno, se marca como retardo. Más de 8 horas cuentan como extra. Registrar de nuevo el mismo día y turno corrige el registro.</p>
    </div>

    <div class="bloque">
        <h3>Registros</h3>
        <form method="get" class="filtro">
            <input type="hidden" name="s" value="asistencia">
            <div class="campo"><label for="d">Desde</label><input type="date" id="d" name="desde" value="<?php echo e($desde); ?>"></div>
            <div class="campo"><label for="h">Hasta</label><input type="date" id="h" name="hasta" value="<?php echo e($hasta); ?>"></div>
            <button class="btn" type="submit">Filtrar</button>
        </form>
        <?php if (!$registros): ?>
            <p class="vacio">No hay registros en ese rango.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>Fecha</th><th>N.º control</th><th>Nombre</th><th>Turno</th><th>Entrada</th><th>Salida</th><th>Estado</th><th class="num">Horas</th><th class="num">Extra</th></tr></thead>
            <tbody>
            <?php foreach ($registros as $r): ?>
                <tr>
                    <td><?php echo fechaCorta($r['fecha']); ?></td>
                    <td><?php echo e($r['numero_control']); ?></td>
                    <td><?php echo e($r['nombre']); ?></td>
                    <td><?php echo e($r['turno']); ?></td>
                    <td><?php echo $r['hora_entrada'] ? e(substr($r['hora_entrada'], 0, 5)) : '—'; ?></td>
                    <td><?php echo $r['hora_salida'] ? e(substr($r['hora_salida'], 0, 5)) : '—'; ?></td>
                    <td><?php echo insignia($r['estado']); ?></td>
                    <td class="num"><?php echo e($r['horas_trabajadas']); ?></td>
                    <td class="num"><?php echo e($r['horas_extra']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php
    $pie = <<<'HTML'
<script>
    const estado = document.getElementById('estado');
    const entrada = document.getElementById('hora_entrada');
    const salida = document.getElementById('hora_salida');

    function horarios() {
        const conHoras = estado.value === 'asistencia' || estado.value === 'retardo';
        entrada.disabled = !conHoras;
        salida.disabled = !conHoras;
        entrada.required = conHoras;
        salida.required = conHoras;
    }

    estado.addEventListener('change', horarios);
    horarios();
</script>
HTML;
} elseif ($s === 'nomina') {
    $desde = fechaOk($_GET['desde'] ?? '') ? $_GET['desde'] : '';
    $hasta = fechaOk($_GET['hasta'] ?? '') ? $_GET['hasta'] : '';
    $vista = [];
    if ($desde !== '' && $hasta !== '' && $desde <= $hasta) {
        foreach ($pdo->query("SELECT * FROM empleados WHERE estado = 'activo' ORDER BY numero_control")->fetchAll() as $emp) {
            $vista[] = ['emp' => $emp, 'calc' => calcularNomina($pdo, $emp, $desde, $hasta, 0, 0)];
        }
    }
    $nominas = $pdo->query(
        'SELECT n.*, e.numero_control, e.nombre FROM nominas n JOIN empleados e ON e.id_empleado = n.id_empleado
         ORDER BY n.periodo_fin DESC, e.numero_control LIMIT 60'
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>1. Elegir periodo</h3>
        <form method="get" class="filtro">
            <input type="hidden" name="s" value="nomina">
            <div class="campo"><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="<?php echo e($desde ?: date('Y-m-01')); ?>" required></div>
            <div class="campo"><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="<?php echo e($hasta ?: date('Y-m-15')); ?>" required></div>
            <button class="btn" type="submit">Calcular</button>
        </form>
    </div>

    <?php if ($vista): ?>
    <div class="bloque">
        <h3>2. Revisar y guardar (<?php echo fechaCorta($desde); ?> al <?php echo fechaCorta($hasta); ?>)</h3>
        <?php abrirForm('nomina'); ?>
            <input type="hidden" name="accion" value="nomina_guardar">
            <input type="hidden" name="desde" value="<?php echo e($desde); ?>">
            <input type="hidden" name="hasta" value="<?php echo e($hasta); ?>">
            <table class="tabla">
                <thead><tr><th>N.º control</th><th>Nombre</th><th class="num">Horas</th><th class="num">Extra</th><th class="num">Faltas</th><th class="num">Bonos</th><th class="num">Descuentos</th><th class="num">Bruto</th><th class="num">Neto</th></tr></thead>
                <tbody>
                <?php foreach ($vista as $v): ?>
                    <tr data-bruto="<?php echo e($v['calc']['bruto']); ?>">
                        <td><?php echo e($v['emp']['numero_control']); ?></td>
                        <td><?php echo e($v['emp']['nombre']); ?></td>
                        <td class="num"><?php echo e($v['calc']['horas']); ?></td>
                        <td class="num"><?php echo e($v['calc']['extra']); ?></td>
                        <td class="num"><?php echo (int) $v['calc']['faltas']; ?></td>
                        <td class="num"><div class="campo"><input type="number" class="bono" name="bono[<?php echo (int) $v['emp']['id_empleado']; ?>]" min="0" step="0.01" value="0" style="width: 100px; text-align: right;"></div></td>
                        <td class="num"><div class="campo"><input type="number" class="descuento" name="descuento[<?php echo (int) $v['emp']['id_empleado']; ?>]" min="0" step="0.01" value="0" style="width: 100px; text-align: right;"></div></td>
                        <td class="num"><?php echo dinero($v['calc']['bruto']); ?></td>
                        <td class="num"><strong class="neto"><?php echo dinero($v['calc']['neto']); ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p class="vacio" style="margin: 12px 0;">Sueldo base por quincena. Cada falta descuenta 1/15 del sueldo y cada hora extra se paga doble. Los obreros que ya tienen nómina en este periodo se omiten.</p>
            <div style="display: flex; justify-content: flex-end;"><button class="boton-principal" type="submit">Guardar nómina</button></div>
        </form>
    </div>
    <?php endif; ?>

    <div class="bloque">
        <h3>Nóminas calculadas</h3>
        <?php if (!$nominas): ?>
            <p class="vacio">Aún no hay nóminas.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>N.º control</th><th>Nombre</th><th>Periodo</th><th class="num">Horas</th><th class="num">Extra</th><th class="num">Faltas</th><th class="num">Bonos</th><th class="num">Descuentos</th><th class="num">Neto</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($nominas as $n): ?>
                <tr>
                    <td><?php echo e($n['numero_control']); ?></td>
                    <td><?php echo e($n['nombre']); ?></td>
                    <td><?php echo fechaCorta($n['periodo_inicio']); ?> al <?php echo fechaCorta($n['periodo_fin']); ?></td>
                    <td class="num"><?php echo e($n['horas_trabajadas']); ?></td>
                    <td class="num"><?php echo e($n['horas_extra']); ?></td>
                    <td class="num"><?php echo (int) $n['faltas']; ?></td>
                    <td class="num"><?php echo dinero($n['bonos']); ?></td>
                    <td class="num"><?php echo dinero($n['descuentos']); ?></td>
                    <td class="num"><strong><?php echo dinero($n['sueldo_neto']); ?></strong></td>
                    <td><?php echo insignia($n['estado']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php
    $pie = <<<'HTML'
<script>
    document.querySelectorAll('tr[data-bruto]').forEach(function (fila) {
        const bruto = parseFloat(fila.dataset.bruto);
        const bono = fila.querySelector('.bono');
        const desc = fila.querySelector('.descuento');
        const neto = fila.querySelector('.neto');

        function recalcular() {
            const n = Math.max(0, bruto + (parseFloat(bono.value) || 0) - (parseFloat(desc.value) || 0));
            neto.textContent = '$' + n.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        bono.addEventListener('input', recalcular);
        desc.addEventListener('input', recalcular);
    });
</script>
HTML;
} elseif ($s === 'capacitaciones') {
    $eventos = $pdo->query(
        "SELECT c.titulo, c.descripcion, c.tipo, c.fecha, c.hora, c.lugar, GROUP_CONCAT(a.nombre SEPARATOR ', ') AS areas
         FROM capacitaciones c
         JOIN capacitacion_areas ca ON ca.id_capacitacion = c.id_capacitacion
         JOIN areas a ON a.id_area = ca.id_area
         GROUP BY c.id_capacitacion ORDER BY c.fecha DESC, c.hora DESC LIMIT 20"
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>Agendar capacitación o presentación</h3>
        <?php abrirForm('capacitaciones', 'formulario-grid'); ?>
            <input type="hidden" name="accion" value="capacitacion_crear">
            <div class="campo doble"><label for="titulo">Título</label><input type="text" id="titulo" name="titulo" maxlength="150" required></div>
            <div class="campo"><label for="tipo">Tipo</label>
                <select id="tipo" name="tipo"><option value="capacitacion">Capacitación</option><option value="presentacion">Presentación</option></select>
            </div>
            <div class="campo"><label for="fecha">Fecha</label><input type="date" id="fecha" name="fecha" required></div>
            <div class="campo"><label for="hora">Hora</label><input type="time" id="hora" name="hora" required></div>
            <div class="campo"><label for="lugar">Lugar</label><input type="text" id="lugar" name="lugar" maxlength="150"></div>
            <div class="campo todo"><label for="descripcion">Descripción</label><input type="text" id="descripcion" name="descripcion" maxlength="500"></div>
            <div class="campo todo"><label>Áreas a las que se envía</label><?php checksAreas($areas); ?></div>
            <div class="acciones"><button class="boton-principal" type="submit">Agendar y enviar</button></div>
        </form>
    </div>
    <div class="bloque">
        <h3>Eventos agendados</h3>
        <?php if (!$eventos): ?>
            <p class="vacio">Aún no hay eventos.</p>
        <?php else: ?>
        <table class="tabla">
            <thead><tr><th>Título</th><th>Tipo</th><th>Fecha</th><th>Hora</th><th>Lugar</th><th>Áreas</th></tr></thead>
            <tbody>
            <?php foreach ($eventos as $ev): ?>
                <tr>
                    <td><?php echo e($ev['titulo']); ?><br><small><?php echo e($ev['descripcion']); ?></small></td>
                    <td><?php echo e($ev['tipo']); ?></td>
                    <td><?php echo fechaCorta($ev['fecha']); ?></td>
                    <td><?php echo e(substr($ev['hora'], 0, 5)); ?></td>
                    <td><?php echo e($ev['lugar']); ?></td>
                    <td><?php echo e($ev['areas']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php
} elseif ($s === 'personal') {
    $desde = fechaOk($_GET['desde'] ?? '') ? $_GET['desde'] : date('Y-m-01');
    $hasta = fechaOk($_GET['hasta'] ?? '') ? $_GET['hasta'] : date('Y-m-d');
    $consulta = $pdo->prepare(
        "SELECT e.id_empleado, e.numero_control, e.nombre,
                COALESCE(SUM(a.horas_trabajadas), 0) AS horas,
                COALESCE(SUM(a.horas_extra), 0) AS extra,
                COALESCE(SUM(a.estado IN ('asistencia', 'retardo')), 0) AS dias,
                COALESCE(SUM(a.estado = 'asistencia'), 0) AS asistencias,
                COALESCE(SUM(a.estado = 'retardo'), 0) AS retardos,
                COALESCE(SUM(a.estado = 'falta'), 0) AS faltas,
                COALESCE(SUM(a.estado = 'permiso'), 0) AS permisos
         FROM empleados e
         LEFT JOIN asistencias a ON a.id_empleado = e.id_empleado AND a.fecha BETWEEN ? AND ?
         WHERE e.estado = 'activo'
         GROUP BY e.id_empleado, e.numero_control, e.nombre ORDER BY e.numero_control"
    );
    $consulta->execute([$desde, $hasta]);
    $personal = $consulta->fetchAll();
    $totales = ['horas' => 0, 'extra' => 0, 'dias' => 0, 'asistencias' => 0, 'retardos' => 0, 'faltas' => 0, 'permisos' => 0];
    foreach ($personal as $p) {
        foreach ($totales as $clave => $valor) {
            $totales[$clave] += $p[$clave];
        }
    }
    ?>
    <form method="get" class="filtro">
        <input type="hidden" name="s" value="personal">
        <div class="campo"><label for="d">Desde</label><input type="date" id="d" name="desde" value="<?php echo e($desde); ?>"></div>
        <div class="campo"><label for="h">Hasta</label><input type="date" id="h" name="hasta" value="<?php echo e($hasta); ?>"></div>
        <button class="btn" type="submit">Ver reporte</button>
    </form>

    <div class="tarjetas-datos">
        <div class="dato"><span>Obreros activos</span><strong><?php echo count($personal); ?></strong></div>
        <div class="dato"><span>Horas trabajadas</span><strong><?php echo e($totales['horas']); ?></strong></div>
        <div class="dato"><span>Retardos</span><strong><?php echo (int) $totales['retardos']; ?></strong></div>
        <div class="dato"><span>Faltas</span><strong><?php echo (int) $totales['faltas']; ?></strong></div>
    </div>

    <div class="bloque">
        <h3>Estadística por obrero</h3>
        <table class="tabla">
            <thead><tr><th>ID</th><th>Nombre</th><th class="num">Horas trabajadas</th><th class="num">Horas extra</th><th class="num">Días laborados</th><th class="num">Asistencias</th><th class="num">Retardos</th><th class="num">Faltas</th><th class="num">Permisos</th></tr></thead>
            <tbody>
            <?php foreach ($personal as $p): ?>
                <tr>
                    <td><?php echo e($p['numero_control']); ?></td>
                    <td><?php echo e($p['nombre']); ?></td>
                    <td class="num"><?php echo e($p['horas']); ?></td>
                    <td class="num"><?php echo e($p['extra']); ?></td>
                    <td class="num"><?php echo (int) $p['dias']; ?></td>
                    <td class="num"><?php echo (int) $p['asistencias']; ?></td>
                    <td class="num"><?php echo (int) $p['retardos']; ?></td>
                    <td class="num"><?php echo (int) $p['faltas']; ?></td>
                    <td class="num"><?php echo (int) $p['permisos']; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td colspan="2">Total</td><td class="num"><?php echo e($totales['horas']); ?></td><td class="num"><?php echo e($totales['extra']); ?></td><td class="num"><?php echo (int) $totales['dias']; ?></td><td class="num"><?php echo (int) $totales['asistencias']; ?></td><td class="num"><?php echo (int) $totales['retardos']; ?></td><td class="num"><?php echo (int) $totales['faltas']; ?></td><td class="num"><?php echo (int) $totales['permisos']; ?></td></tr></tfoot>
        </table>
    </div>
    <?php
} elseif ($s === 'obreros') {
    $obreros = $pdo->query(
        'SELECT e.*, a.nombre AS area FROM empleados e JOIN areas a ON a.id_area = e.id_area ORDER BY e.estado, e.numero_control'
    )->fetchAll();
    ?>
    <div class="bloque">
        <h3>Dar de alta un obrero</h3>
        <?php abrirForm('obreros', 'formulario-grid'); ?>
            <input type="hidden" name="accion" value="obrero_crear">
            <div class="campo"><label for="numero_control">ID, placa o N.º de control</label><input type="text" id="numero_control" name="numero_control" maxlength="50" required></div>
            <div class="campo doble"><label for="nombre">Nombre</label><input type="text" id="nombre" name="nombre" maxlength="150" required></div>
            <div class="campo"><label for="puesto">Puesto</label><input type="text" id="puesto" name="puesto" maxlength="100"></div>
            <div class="campo"><label for="id_area">Área</label><select id="id_area" name="id_area" required><?php opcionesAreas($areas); ?></select></div>
            <div class="campo"><label for="sueldo_base">Sueldo base por quincena</label><input type="number" id="sueldo_base" name="sueldo_base" min="0" step="0.01" required></div>
            <div class="acciones"><button class="boton-principal" type="submit">Agregar obrero</button></div>
        </form>
    </div>
    <div class="bloque">
        <h3>Obreros</h3>
        <table class="tabla">
            <thead><tr><th>N.º control</th><th>Nombre</th><th>Puesto</th><th>Área</th><th class="num">Sueldo base</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($obreros as $o): ?>
                <tr>
                    <td><?php echo e($o['numero_control']); ?></td>
                    <td><?php echo e($o['nombre']); ?></td>
                    <td><?php echo e($o['puesto']); ?></td>
                    <td><?php echo e($o['area']); ?></td>
                    <td class="num"><?php echo dinero($o['sueldo_base']); ?></td>
                    <td><?php echo insignia($o['estado']); ?></td>
                    <td>
                        <?php abrirForm('obreros', 'en-linea'); ?>
                            <input type="hidden" name="accion" value="obrero_estado">
                            <input type="hidden" name="id_empleado" value="<?php echo (int) $o['id_empleado']; ?>">
                            <?php if ($o['estado'] === 'activo'): ?>
                                <button class="btn btn-gris" name="estado" value="inactivo">Dar de baja</button>
                            <?php else: ?>
                                <button class="btn btn-ok" name="estado" value="activo">Reactivar</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

finPagina($pie ?? '');
