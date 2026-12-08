<?php
session_start();
require_once __DIR__ . '/conexion.php';

class ErrorNegocio extends Exception
{
}

function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function dinero($n)
{
    return '$' . number_format((float) $n, 2);
}

function fechaCorta($f)
{
    return $f ? date('d/m/Y', strtotime($f)) : '—';
}

function fechaHora($f)
{
    return $f ? date('d/m/Y H:i', strtotime($f)) : '—';
}

function periodoActual()
{
    return date('Y-m');
}

function fallar($mensaje)
{
    throw new ErrorNegocio($mensaje);
}

function post($campo)
{
    return trim((string) ($_POST[$campo] ?? ''));
}

function entero($campo)
{
    return (int) ($_POST[$campo] ?? 0);
}

function decimal($campo)
{
    return (float) str_replace(',', '', (string) ($_POST[$campo] ?? 0));
}

function listaPost($campo)
{
    $valor = $_POST[$campo] ?? [];
    return is_array($valor) ? $valor : [];
}

function usuarioId()
{
    return (int) $_SESSION['id_usuario'];
}

function esDirector()
{
    return ($_SESSION['rol'] ?? '') === 'director';
}

function requerirArea($idArea)
{
    if (!isset($_SESSION['id_usuario'])) {
        header('Location: login.php');
        exit;
    }
    if (!esDirector() && (int) $_SESSION['id_area'] !== $idArea) {
        header('Location: index.php');
        exit;
    }
}

function requerirDirector()
{
    if (!esDirector()) {
        fallar('Solo el director general puede realizar esta acción.');
    }
}

function csrf()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function aviso($tipo, $texto)
{
    $_SESSION['aviso'] = [$tipo, $texto];
}

function redirigir($seccion = null)
{
    $seccion = $seccion ?? ($_GET['s'] ?? '');
    header('Location: ' . basename($_SERVER['PHP_SELF']) . ($seccion !== '' ? '?s=' . preg_replace('/[^a-zA-Z0-9_&=]/', '', $seccion) : ''));
    exit;
}

function validarCsrf()
{
    if (!hash_equals(csrf(), (string) ($_POST['csrf'] ?? ''))) {
        aviso('error', 'El formulario expiró. Intenta de nuevo.');
        redirigir();
    }
}

function abrirForm($seccion, $clase = '')
{
    echo '<form method="post" action="?s=' . e($seccion) . '" class="' . e($clase) . '">';
    echo '<input type="hidden" name="csrf" value="' . e(csrf()) . '">';
}

function mensajeError($ex)
{
    global $pdo;
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($ex instanceof ErrorNegocio) {
        return $ex->getMessage();
    }
    if ($ex instanceof PDOException) {
        if (($ex->errorInfo[0] ?? '') === '45000') {
            return $ex->errorInfo[2];
        }
        if ((int) ($ex->errorInfo[1] ?? 0) === 1062) {
            return 'Ya existe un registro con esos datos.';
        }
    }
    return 'Ocurrió un error al guardar. Intenta de nuevo.';
}

function seccionActual($secciones)
{
    $s = $_GET['s'] ?? '';
    return isset($secciones[$s]) ? $s : array_key_first($secciones);
}

function listaAreas($pdo)
{
    return $pdo->query('SELECT id_area, nombre FROM areas ORDER BY id_area')->fetchAll();
}

function opcionesAreas($areas, $seleccionada = null)
{
    foreach ($areas as $area) {
        $sel = ((int) $seleccionada === (int) $area['id_area']) ? ' selected' : '';
        echo '<option value="' . (int) $area['id_area'] . '"' . $sel . '>' . e($area['nombre']) . '</option>';
    }
}

function checksAreas($areas, $nombre = 'areas[]')
{
    echo '<div class="checks">';
    foreach ($areas as $area) {
        echo '<label class="check"><input type="checkbox" name="' . e($nombre) . '" value="' . (int) $area['id_area'] . '"> ' . e($area['nombre']) . '</label>';
    }
    echo '</div>';
}

function areasElegidas($areas, $campo = 'areas')
{
    $validas = array_map('intval', array_column($areas, 'id_area'));
    $elegidas = [];
    foreach (listaPost($campo) as $id) {
        if (in_array((int) $id, $validas, true)) {
            $elegidas[] = (int) $id;
        }
    }
    $elegidas = array_values(array_unique($elegidas));
    if (!$elegidas) {
        fallar('Selecciona al menos un área.');
    }
    return $elegidas;
}

function insignia($estado)
{
    return '<span class="insignia insignia-' . e($estado) . '">' . e(str_replace('_', ' ', $estado)) . '</span>';
}

function totalLinea($d)
{
    $bruto = $d['cantidad'] * $d['costo_venta'];
    if (($d['tipo_descuento'] ?? 'porcentaje') === 'monto') {
        return max(0, $bruto - $d['descuento']);
    }
    return $bruto * (1 - $d['descuento'] / 100);
}

function presupuestoAprobado($pdo, $idArea, $periodo)
{
    $consulta = $pdo->prepare(
        "SELECT id_presupuesto FROM presupuestos WHERE id_area = ? AND periodo = ? AND estado = 'aprobado'"
    );
    $consulta->execute([$idArea, $periodo]);
    $id = $consulta->fetchColumn();
    return $id ? (int) $id : null;
}

function ubicacionConStock($pdo, $idProducto, $cantidad)
{
    $consulta = $pdo->prepare(
        'SELECT u.nombre FROM inventario_ubicacion iu
         JOIN ubicaciones u ON u.id_ubicacion = iu.id_ubicacion
         WHERE iu.id_producto = ? AND iu.cantidad >= ?
         ORDER BY iu.cantidad DESC LIMIT 1'
    );
    $consulta->execute([$idProducto, $cantidad]);
    $nombre = $consulta->fetchColumn();
    return $nombre ? $nombre : null;
}

function avisosArea($pdo, $idArea)
{
    $consulta = $pdo->prepare(
        'SELECT c.comunicado, c.fecha, u.nombre
         FROM comunicados c
         JOIN comunicado_areas ca ON ca.id_comunicado = c.id_comunicado
         JOIN usuarios u ON u.id_usuario = c.id_emisor
         WHERE ca.id_area = ? ORDER BY c.fecha DESC LIMIT 8'
    );
    $consulta->execute([$idArea]);
    $comunicados = $consulta->fetchAll();

    $consulta = $pdo->prepare(
        'SELECT j.motivo, j.fecha, j.hora
         FROM juntas j JOIN junta_areas ja ON ja.id_junta = j.id_junta
         WHERE ja.id_area = ? AND j.fecha >= CURDATE() ORDER BY j.fecha, j.hora LIMIT 8'
    );
    $consulta->execute([$idArea]);
    $juntas = $consulta->fetchAll();

    $consulta = $pdo->prepare(
        'SELECT c.titulo, c.tipo, c.fecha, c.hora, c.lugar
         FROM capacitaciones c JOIN capacitacion_areas ca ON ca.id_capacitacion = c.id_capacitacion
         WHERE ca.id_area = ? AND c.fecha >= CURDATE() ORDER BY c.fecha, c.hora LIMIT 8'
    );
    $consulta->execute([$idArea]);
    $capacitaciones = $consulta->fetchAll();

    echo '<div class="bloque"><h3>Comunicados</h3>';
    if (!$comunicados) {
        echo '<p class="vacio">No hay comunicados para tu área.</p>';
    }
    foreach ($comunicados as $c) {
        echo '<div class="nota"><p>' . e($c['comunicado']) . '</p><small>' . e($c['nombre']) . ' · ' . fechaHora($c['fecha']) . '</small></div>';
    }
    echo '</div>';

    echo '<div class="bloque"><h3>Próximas juntas</h3>';
    if (!$juntas) {
        echo '<p class="vacio">No hay juntas programadas.</p>';
    } else {
        echo '<table class="tabla"><thead><tr><th>Motivo</th><th>Fecha</th><th>Hora</th></tr></thead><tbody>';
        foreach ($juntas as $j) {
            echo '<tr><td>' . e($j['motivo']) . '</td><td>' . fechaCorta($j['fecha']) . '</td><td>' . e(substr($j['hora'], 0, 5)) . '</td></tr>';
        }
        echo '</tbody></table>';
    }
    echo '</div>';

    echo '<div class="bloque"><h3>Capacitaciones y presentaciones</h3>';
    if (!$capacitaciones) {
        echo '<p class="vacio">No hay eventos programados.</p>';
    } else {
        echo '<table class="tabla"><thead><tr><th>Título</th><th>Tipo</th><th>Fecha</th><th>Hora</th><th>Lugar</th></tr></thead><tbody>';
        foreach ($capacitaciones as $c) {
            echo '<tr><td>' . e($c['titulo']) . '</td><td>' . e($c['tipo']) . '</td><td>' . fechaCorta($c['fecha']) . '</td><td>' . e(substr($c['hora'], 0, 5)) . '</td><td>' . e($c['lugar']) . '</td></tr>';
        }
        echo '</tbody></table>';
    }
    echo '</div>';
}

function inicioPagina($titulo, $secciones, $actual, $cabeza = '')
{
    $aviso = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    $pagina = basename($_SERVER['PHP_SELF']);
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diana | <?php echo e($titulo); ?></title>
    <link rel="stylesheet" href="estilos.css">
    <?php echo $cabeza; ?>
</head>
<body class="pagina-area">
    <div class="panel">
        <aside class="panel-lado">
            <div class="panel-marca">
                <img src="Diana_Logo.png" alt="Diana">
                <span>Diana</span>
            </div>
            <h1><?php echo e($titulo); ?></h1>
            <nav class="panel-menu">
                <?php foreach ($secciones as $clave => $etiqueta): ?>
                    <a class="<?php echo $clave === $actual ? 'activo' : ''; ?>" href="<?php echo e($pagina); ?>?s=<?php echo e($clave); ?>"><?php echo e($etiqueta); ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="panel-pie">
                <span><?php echo e($_SESSION['nombre']); ?></span>
                <a href="index.php">&larr; Panel principal</a>
                <a href="logout.php">Cerrar sesión</a>
            </div>
        </aside>
        <main class="panel-contenido">
            <h2><?php echo e($secciones[$actual]); ?></h2>
            <?php if ($aviso): ?>
                <div class="alerta alerta-<?php echo e($aviso[0]); ?>"><?php echo e($aviso[1]); ?></div>
            <?php endif; ?>
    <?php
}

function finPagina($pie = '')
{
    ?>
        </main>
    </div>
    <?php echo $pie; ?>
</body>
</html>
    <?php
}

function resumenPresupuestos($pdo, $periodo)
{
    $consulta = $pdo->prepare(
        "SELECT p.id_presupuesto, p.id_area, COALESCE(a.nombre, 'Presupuesto general') AS area,
                p.periodo, p.monto_asignado, p.monto_gastado, p.estado
         FROM presupuestos p LEFT JOIN areas a ON a.id_area = p.id_area
         WHERE p.periodo = ? ORDER BY (p.id_area IS NULL) DESC, p.id_area"
    );
    $consulta->execute([$periodo]);
    $filas = $consulta->fetchAll();

    $gastadoAreas = 0;
    foreach ($filas as $fila) {
        if ($fila['id_area'] !== null) {
            $gastadoAreas += $fila['monto_gastado'];
        }
    }
    foreach ($filas as $i => $fila) {
        if ($fila['id_area'] === null) {
            $filas[$i]['monto_gastado'] = $gastadoAreas;
        }
        $filas[$i]['disponible'] = $fila['monto_asignado'] - $filas[$i]['monto_gastado'];
    }
    return $filas;
}

function tablaPresupuestos($filas)
{
    if (!$filas) {
        echo '<p class="vacio">No hay presupuestos registrados para este periodo.</p>';
        return;
    }
    echo '<table class="tabla"><thead><tr><th>Área</th><th class="num">Asignado</th><th class="num">Gastado</th><th class="num">Disponible</th><th>Uso</th><th>Estado</th></tr></thead><tbody>';
    foreach ($filas as $f) {
        $uso = $f['monto_asignado'] > 0 ? min(100, round($f['monto_gastado'] / $f['monto_asignado'] * 100)) : 0;
        echo '<tr><td>' . e($f['area']) . '</td>';
        echo '<td class="num">' . dinero($f['monto_asignado']) . '</td>';
        echo '<td class="num">' . dinero($f['monto_gastado']) . '</td>';
        echo '<td class="num">' . dinero($f['disponible']) . '</td>';
        echo '<td><div class="barra-uso' . ($uso >= 90 ? ' alta' : '') . '"><div style="width: ' . $uso . '%"></div></div></td>';
        echo '<td>' . insignia($f['estado']) . '</td></tr>';
    }
    echo '</tbody></table>';
}
