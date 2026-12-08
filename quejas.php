<?php
require 'conexion.php';

$motivos = ['Atención al cliente', 'Retraso en entrega', 'Producto defectuoso', 'Cobro incorrecto', 'Otro'];

$mensaje = '';
$tipo = 'error';
$datos = ['nombre' => '', 'correo' => '', 'motivo' => '', 'descripcion' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($datos as $campo => $valor) {
        $datos[$campo] = trim($_POST[$campo] ?? '');
    }

    if (mb_strlen($datos['nombre']) < 3) {
        $mensaje = 'Escribe tu nombre.';
    } elseif (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $mensaje = 'Escribe un correo válido.';
    } elseif (!in_array($datos['motivo'], $motivos, true)) {
        $mensaje = 'Selecciona un motivo.';
    } elseif (mb_strlen($datos['descripcion']) < 10) {
        $mensaje = 'Describe tu queja con al menos 10 caracteres.';
    } else {
        try {
            $consulta = $pdo->prepare('SELECT id_cliente FROM clientes WHERE correo = ?');
            $consulta->execute([$datos['correo']]);
            $cliente = $consulta->fetch();

            $insertar = $pdo->prepare(
                'INSERT INTO quejas (id_cliente, nombre, correo, motivo, descripcion) VALUES (?, ?, ?, ?, ?)'
            );
            $insertar->execute([
                $cliente ? $cliente['id_cliente'] : null,
                $datos['nombre'],
                $datos['correo'],
                $datos['motivo'],
                $datos['descripcion']
            ]);

            $tipo = 'ok';
            $mensaje = 'Queja recibida. Nos pondremos en contacto contigo.';
            $datos = ['nombre' => '', 'correo' => '', 'motivo' => '', 'descripcion' => ''];
        } catch (PDOException $e) {
            $mensaje = 'No se pudo enviar la queja. Intenta de nuevo.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diana | Quejas</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="pagina-formulario">
    <main class="dividido">
        <aside class="dividido-lado">
            <img class="dividido-logo" src="Diana_Logo.png" alt="Diana">
            <div class="dividido-texto">
                <h1>Quejas</h1>
                <p>Cuéntanos qué ocurrió y daremos seguimiento.</p>
            </div>
            <a class="dividido-volver" href="login.php">&larr; Iniciar sesión</a>
        </aside>

        <section class="dividido-form">
        <?php if ($mensaje !== ''): ?>
            <div class="alerta alerta-<?php echo $tipo; ?>"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>

        <form method="post" action="quejas.php">
            <div class="campo">
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" maxlength="150" value="<?php echo htmlspecialchars($datos['nombre']); ?>" required>
            </div>

            <div class="campo">
                <label for="correo">Correo</label>
                <input type="email" id="correo" name="correo" maxlength="150" value="<?php echo htmlspecialchars($datos['correo']); ?>" required>
            </div>

            <div class="campo ancho">
                <label for="motivo">Motivo</label>
                <select id="motivo" name="motivo" required>
                    <option value="">Selecciona</option>
                    <?php foreach ($motivos as $motivo): ?>
                        <option value="<?php echo htmlspecialchars($motivo); ?>" <?php echo ($motivo === $datos['motivo']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($motivo); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo ancho">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" maxlength="2000" required><?php echo htmlspecialchars($datos['descripcion']); ?></textarea>
            </div>

            <button type="submit" class="boton-principal">Enviar queja</button>
        </form>
        </section>
    </main>
</body>
</html>
