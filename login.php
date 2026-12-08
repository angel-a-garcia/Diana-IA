<?php
session_start();

if (isset($_SESSION['id_usuario'])) {
    header('Location: index.php');
    exit;
}

require 'conexion.php';

$mensaje = '';
$tipo = 'error';
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($correo === '' || $password === '') {
        $mensaje = 'Ingresa tu correo y tu contraseña.';
    } else {
        $consulta = $pdo->prepare(
            'SELECT id_usuario, id_area, nombre, password_hash, rol, estado
             FROM usuarios WHERE correo = ?'
        );
        $consulta->execute([$correo]);
        $usuario = $consulta->fetch();

        if (!$usuario || !password_verify($password, $usuario['password_hash'])) {
            $mensaje = 'Correo o contraseña incorrectos.';
        } elseif ($usuario['estado'] === 'pendiente') {
            $mensaje = 'Tu cuenta aún está pendiente de aprobación.';
            $tipo = 'aviso';
        } elseif ($usuario['estado'] === 'inactivo') {
            $mensaje = 'Tu cuenta se encuentra inactiva. Contacta a dirección.';
        } else {
            session_regenerate_id(true);
            $_SESSION['id_usuario'] = (int) $usuario['id_usuario'];
            $_SESSION['id_area'] = (int) $usuario['id_area'];
            $_SESSION['nombre'] = $usuario['nombre'];
            $_SESSION['rol'] = $usuario['rol'];
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diana | Iniciar sesión</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="pagina-login">
    <header class="login-barra">
        <div class="login-marca">
            <img class="login-logo" src="Diana_Logo.png" alt="Diana">
            <span class="login-marca-texto">Diana</span>
        </div>

        <form class="login-formulario" method="post" action="login.php">
            <input type="email" name="correo" placeholder="Correo electrónico" aria-label="Correo electrónico"
                   value="<?php echo htmlspecialchars($correo); ?>" autocomplete="email" required>
            <input type="password" name="password" placeholder="Contraseña" aria-label="Contraseña"
                   autocomplete="current-password" required>
            <button type="submit" class="boton-principal">Iniciar sesión</button>
        </form>
    </header>

    <?php if ($mensaje !== ''): ?>
        <div class="alerta alerta-<?php echo $tipo; ?>">
            <?php echo htmlspecialchars($mensaje); ?>
        </div>
    <?php endif; ?>

    <nav class="login-esquinas">
        <a class="boton-esquina" href="registro.php">Registro</a>
        <div class="login-esquina-derecha">
            <a class="boton-esquina" href="quejas.php">Quejas</a>
            <a class="boton-esquina" href="devoluciones.php">Devoluciones</a>
        </div>
    </nav>
</body>
</html>
