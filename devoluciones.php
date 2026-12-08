<?php
require 'conexion.php';

$productos = $pdo->query(
    "SELECT id_producto, descripcion FROM productos WHERE estado <> 'inactivo' ORDER BY descripcion"
)->fetchAll();

$mensaje = '';
$tipo = 'error';
$datos = ['correo' => '', 'id_pedido' => '', 'id_producto' => '', 'cantidad' => '1', 'motivo' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($datos as $campo => $valor) {
        $datos[$campo] = trim($_POST[$campo] ?? '');
    }
    $cantidad = (int) $datos['cantidad'];

    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $mensaje = 'Escribe un correo válido.';
    } elseif (!ctype_digit($datos['id_pedido']) || $datos['id_pedido'] === '0') {
        $mensaje = 'Escribe un número de pedido válido.';
    } elseif (!ctype_digit($datos['id_producto'])) {
        $mensaje = 'Selecciona el producto a devolver.';
    } elseif ($cantidad < 1) {
        $mensaje = 'La cantidad debe ser al menos 1.';
    } elseif (mb_strlen($datos['motivo']) < 10) {
        $mensaje = 'Explica el motivo con al menos 10 caracteres.';
    } else {
        try {
            $consulta = $pdo->prepare(
                "SELECT c.id_cliente, d.cantidad
                 FROM pedidos p
                 JOIN propuestas_venta pv ON pv.id_propuesta = p.id_propuesta
                 JOIN clientes c ON c.id_cliente = pv.id_cliente
                 JOIN detalle_propuestas d ON d.id_propuesta = pv.id_propuesta
                 WHERE p.id_pedido = ? AND c.correo = ? AND d.id_producto = ? AND p.estado = 'entregado'"
            );
            $consulta->execute([$datos['id_pedido'], $datos['correo'], $datos['id_producto']]);
            $pedido = $consulta->fetch();

            if (!$pedido) {
                $mensaje = 'No encontramos un pedido entregado con esos datos.';
            } elseif ($cantidad > (int) $pedido['cantidad']) {
                $mensaje = 'La cantidad supera lo que compraste en ese pedido.';
            } else {
                $consulta = $pdo->prepare(
                    "SELECT id_devolucion FROM devoluciones_clientes
                     WHERE id_pedido = ? AND id_producto = ? AND estado IN ('pendiente', 'aprobada')"
                );
                $consulta->execute([$datos['id_pedido'], $datos['id_producto']]);

                if ($consulta->fetch()) {
                    $mensaje = 'Ya existe una devolución en proceso para ese producto.';
                } else {
                    $insertar = $pdo->prepare(
                        'INSERT INTO devoluciones_clientes (id_pedido, id_cliente, id_producto, cantidad, motivo)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    $insertar->execute([
                        $datos['id_pedido'],
                        $pedido['id_cliente'],
                        $datos['id_producto'],
                        $cantidad,
                        $datos['motivo']
                    ]);

                    $tipo = 'ok';
                    $mensaje = 'Solicitud de devolución recibida. Te contactaremos por correo.';
                    $datos = ['correo' => '', 'id_pedido' => '', 'id_producto' => '', 'cantidad' => '1', 'motivo' => ''];
                }
            }
        } catch (PDOException $e) {
            $mensaje = 'No se pudo enviar la solicitud. Intenta de nuevo.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diana | Devoluciones</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="pagina-formulario">
    <main class="dividido">
        <aside class="dividido-lado">
            <img class="dividido-logo" src="Diana_Logo.png" alt="Diana">
            <div class="dividido-texto">
                <h1>Devoluciones</h1>
                <p>Solo se aceptan pedidos que ya fueron entregados.</p>
            </div>
            <a class="dividido-volver" href="login.php">&larr; Iniciar sesión</a>
        </aside>

        <section class="dividido-form">
        <?php if ($mensaje !== ''): ?>
            <div class="alerta alerta-<?php echo $tipo; ?>"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>

        <form method="post" action="devoluciones.php">
            <div class="campo ancho">
                <label for="correo">Correo con el que compraste</label>
                <input type="email" id="correo" name="correo" maxlength="150" value="<?php echo htmlspecialchars($datos['correo']); ?>" required>
            </div>

            <div class="fila-doble">
                <div class="campo">
                    <label for="id_pedido">N.º de pedido</label>
                    <input type="number" id="id_pedido" name="id_pedido" min="1" value="<?php echo htmlspecialchars($datos['id_pedido']); ?>" required>
                </div>

                <div class="campo">
                    <label for="cantidad">Cantidad</label>
                    <input type="number" id="cantidad" name="cantidad" min="1" value="<?php echo htmlspecialchars($datos['cantidad']); ?>" required>
                </div>
            </div>

            <div class="campo ancho">
                <label for="id_producto">Producto</label>
                <select id="id_producto" name="id_producto" required>
                    <option value="">Selecciona</option>
                    <?php foreach ($productos as $producto): ?>
                        <option value="<?php echo $producto['id_producto']; ?>" <?php echo ((string) $producto['id_producto'] === $datos['id_producto']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($producto['descripcion']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo ancho">
                <label for="motivo">Motivo de la devolución</label>
                <textarea id="motivo" name="motivo" maxlength="2000" required><?php echo htmlspecialchars($datos['motivo']); ?></textarea>
            </div>

            <button type="submit" class="boton-principal">Solicitar devolución</button>
        </form>
        </section>
    </main>
</body>
</html>
