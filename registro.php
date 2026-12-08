<?php
session_start();

if (isset($_SESSION['id_usuario'])) {
    header('Location: index.php');
    exit;
}

require 'conexion.php';

$areas = $pdo->query('SELECT id_area, nombre FROM areas ORDER BY id_area')->fetchAll();
$puestos = $pdo->query('SELECT id_puesto, id_area, nombre FROM puestos ORDER BY nombre')->fetchAll();

$mensaje = '';
$tipo = 'error';
$listo = false;
$datos = ['nombre' => '', 'correo' => '', 'telefono' => '', 'id_area' => '', 'id_puesto' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($datos as $campo => $valor) {
        $datos[$campo] = trim($_POST[$campo] ?? '');
    }
    $password = $_POST['password'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';

    if (mb_strlen($datos['nombre']) < 3) {
        $mensaje = 'Escribe tu nombre completo.';
    } elseif (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $mensaje = 'Escribe un correo válido.';
    } elseif (!preg_match('/^[0-9]{10}$/', $datos['telefono'])) {
        $mensaje = 'El teléfono debe tener 10 dígitos.';
    } elseif ($datos['id_area'] === '' || $datos['id_puesto'] === '') {
        $mensaje = 'Selecciona tu área y tu puesto.';
    } elseif (strlen($password) < 8) {
        $mensaje = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($password !== $confirmar) {
        $mensaje = 'Las contraseñas no coinciden.';
    } else {
        $consulta = $pdo->prepare('SELECT nombre FROM puestos WHERE id_puesto = ? AND id_area = ?');
        $consulta->execute([$datos['id_puesto'], $datos['id_area']]);
        $puesto = $consulta->fetch();

        $consulta = $pdo->prepare('SELECT id_usuario FROM usuarios WHERE correo = ?');
        $consulta->execute([$datos['correo']]);

        if (!$puesto) {
            $mensaje = 'El puesto no corresponde al área seleccionada.';
        } elseif ($consulta->fetch()) {
            $mensaje = 'Ese correo ya está registrado.';
        } else {
            try {
                $insertar = $pdo->prepare(
                    "INSERT INTO usuarios (id_area, id_puesto, nombre, correo, telefono, password_hash, puesto, rol, estado)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'empleado', 'pendiente')"
                );
                $insertar->execute([
                    $datos['id_area'],
                    $datos['id_puesto'],
                    $datos['nombre'],
                    $datos['correo'],
                    $datos['telefono'],
                    password_hash($password, PASSWORD_DEFAULT),
                    $puesto['nombre']
                ]);
                $listo = true;
                $tipo = 'ok';
                $mensaje = 'Registro enviado. Tu cuenta será activada por dirección.';
            } catch (PDOException $e) {
                $mensaje = 'No se pudo completar el registro. Intenta de nuevo.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diana | Registro</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="pagina-formulario">
    <main class="dividido">
        <aside class="dividido-lado">
            <img class="dividido-logo" src="Diana_Logo.png" alt="Diana">
            <div class="dividido-texto">
                <h1>Crear cuenta</h1>
                <p>Completa tus datos para solicitar acceso.</p>
            </div>
            <a class="dividido-volver" href="login.php">&larr; Iniciar sesión</a>
        </aside>

        <section class="dividido-form">
        <?php if ($mensaje !== ''): ?>
            <div class="alerta alerta-<?php echo $tipo; ?>"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>

        <?php if (!$listo): ?>
        <form method="post" action="registro.php">
            <div class="campo ancho">
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" maxlength="150" value="<?php echo htmlspecialchars($datos['nombre']); ?>" required>
            </div>

            <div class="campo">
                <label for="correo">Correo</label>
                <input type="email" id="correo" name="correo" maxlength="150" value="<?php echo htmlspecialchars($datos['correo']); ?>" required>
            </div>

            <div class="campo">
                <label for="telefono">Teléfono</label>
                <input type="tel" id="telefono" name="telefono" maxlength="10" inputmode="numeric" placeholder="10 dígitos" value="<?php echo htmlspecialchars($datos['telefono']); ?>" required>
            </div>

            <div class="fila-doble">
                <div class="campo">
                    <label for="id_area">Área</label>
                    <select id="id_area" name="id_area" required>
                        <option value="">Selecciona</option>
                        <?php foreach ($areas as $area): ?>
                            <option value="<?php echo $area['id_area']; ?>" <?php echo ((string) $area['id_area'] === $datos['id_area']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($area['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="id_puesto">Puesto</label>
                    <select id="id_puesto" name="id_puesto" required disabled>
                        <option value="">Selecciona un área</option>
                    </select>
                </div>
            </div>

            <div class="fila-doble">
                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>
                </div>

                <div class="campo">
                    <label for="confirmar">Confirmar</label>
                    <input type="password" id="confirmar" name="confirmar" minlength="8" autocomplete="new-password" required>
                </div>
            </div>

            <button type="submit" class="boton-principal">Registrarme</button>
        </form>
        <?php endif; ?>
        </section>
    </main>

    <script>
        const puestos = <?php echo json_encode($puestos, JSON_HEX_TAG | JSON_HEX_AMP); ?>;
        let seleccionado = "<?php echo htmlspecialchars($datos['id_puesto'], ENT_QUOTES); ?>";
        const area = document.getElementById('id_area');
        const puesto = document.getElementById('id_puesto');

        function cargarPuestos() {
            if (!area || !puesto) {
                return;
            }
            puesto.innerHTML = '';
            puesto.add(new Option(area.value === '' ? 'Selecciona un área' : 'Selecciona un puesto', ''));
            puestos.filter(function (p) {
                return String(p.id_area) === area.value;
            }).forEach(function (p) {
                const opcion = new Option(p.nombre, p.id_puesto);
                opcion.selected = String(p.id_puesto) === seleccionado;
                puesto.add(opcion);
            });
            puesto.disabled = area.value === '';
        }

        if (area) {
            area.addEventListener('change', function () {
                seleccionado = '';
                cargarPuestos();
            });
            cargarPuestos();
        }
    </script>
</body>
</html>
