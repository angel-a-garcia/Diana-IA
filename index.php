<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}

$nombre = $_SESSION['nombre'];
$idArea = (int) $_SESSION['id_area'];
$esDirector = ($_SESSION['rol'] === 'director');

$areas = [
    1 => [
        'titulo' => 'Dirección general',
        'enlace' => 'direccion.php',
        'icono' => '<circle cx="12" cy="7" r="3.5"/><path d="M5 21v-3a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v3"/><path d="M12 13l-1.5 2.5L12 21l1.5-5.5z"/>'
    ],
    2 => [
        'titulo' => 'Administración y finanzas',
        'enlace' => 'finanzas.php',
        'icono' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 12h.01M18 12h.01"/>'
    ],
    3 => [
        'titulo' => 'Operaciones y almacén',
        'enlace' => 'almacen.php',
        'icono' => '<path d="M1 5h13v11H1zM14 9h4.5l3 3.5V16H14z"/><circle cx="6" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/>'
    ],
    4 => [
        'titulo' => 'Ventas y atención a clientes',
        'enlace' => 'ventas.php',
        'icono' => '<path d="M4 20V11M10 20V4M16 20v-9M22 20H2"/>'
    ],
    5 => [
        'titulo' => 'Compras y proveedores',
        'enlace' => 'compras.php',
        'icono' => '<path d="M6 7h12l1 13H5zM9 7a3 3 0 0 1 6 0"/>'
    ],
    6 => [
        'titulo' => 'Recursos humanos',
        'enlace' => 'rrhh.php',
        'icono' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>'
    ]
];

function posicion($indice)
{
    $angulo = deg2rad(-90 + 60 * $indice);
    $x = round(50 + 38 * cos($angulo), 2);
    $y = round(50 + 38 * sin($angulo), 2);
    return "left: {$x}%; top: {$y}%;";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diana | Panel principal</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="pagina-index">
<!-- Este código fue hecho con hambre porque no llegan las pizzas -->
    <header class="barra">
        <div class="marca">
            <img class="marca-logo" src="Diana_Logo.png" alt="Diana">
            <span class="marca-texto">Diana</span>
        </div>
        <div class="usuario">
            <span class="usuario-nombre"><?php echo htmlspecialchars($nombre); ?></span>
            <a class="boton-salir" href="logout.php">Cerrar sesión</a>
        </div>
    </header>

    <main class="contenedor">
        <section class="anillo">
            <img class="anillo-centro" src="Diana_Logo.png" alt="Diana">

            <?php $i = 0; ?>
            <?php foreach ($areas as $id => $area): ?>
                <?php $estilo = posicion($i); $i++; ?>
                <?php if ($esDirector || $id === $idArea): ?>
                    <a class="boton-redondo" style="<?php echo $estilo; ?>" href="<?php echo $area['enlace']; ?>">
                        <span class="circulo">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?php echo $area['icono']; ?></svg>
                        </span>
                        <span class="etiqueta"><?php echo $area['titulo']; ?></span>
                    </a>
                <?php else: ?>
                    <span class="boton-redondo bloqueado" style="<?php echo $estilo; ?>" aria-disabled="true">
                        <span class="circulo">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?php echo $area['icono']; ?></svg>
                        </span>
                        <span class="etiqueta"><?php echo $area['titulo']; ?></span>
                    </span>
                <?php endif; ?>
            <?php endforeach; ?>
        </section>
    </main>
</body>
</html>
