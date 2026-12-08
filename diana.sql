-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 08-12-2026 a las 00:55:11
-- Versión del servidor: 10.11.16-MariaDB
-- Versión de PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `diana`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `areas`
--

CREATE TABLE `areas` (
  `id_area` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `areas`
--

INSERT INTO `areas` (`id_area`, `nombre`, `descripcion`) VALUES
(1, 'Dirección general', NULL),
(2, 'Administración y finanzas', NULL),
(3, 'Operaciones y almacén', NULL),
(4, 'Ventas y atención a clientes', NULL),
(5, 'Compras y proveedores', NULL),
(6, 'Recursos humanos', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asistencias`
--

CREATE TABLE `asistencias` (
  `id_asistencia` int(11) NOT NULL,
  `id_empleado` int(11) NOT NULL,
  `turno` varchar(50) DEFAULT NULL,
  `fecha` date NOT NULL,
  `hora_entrada` time DEFAULT NULL,
  `hora_salida` time DEFAULT NULL,
  `estado` enum('asistencia','retardo','falta','permiso') DEFAULT 'asistencia',
  `horas_trabajadas` decimal(5,2) DEFAULT 0.00,
  `horas_extra` decimal(5,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `asistencias`
--

INSERT INTO `asistencias` (`id_asistencia`, `id_empleado`, `turno`, `fecha`, `hora_entrada`, `hora_salida`, `estado`, `horas_trabajadas`, `horas_extra`) VALUES
(1, 1, 'Matutino', '2026-12-01', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(2, 1, 'Matutino', '2026-12-02', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(3, 1, 'Matutino', '2026-12-03', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(4, 1, 'Matutino', '2026-12-04', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(5, 2, 'Matutino', '2026-12-01', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(6, 2, 'Matutino', '2026-12-02', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(7, 2, 'Matutino', '2026-12-03', NULL, NULL, 'falta', 0.00, 0.00),
(8, 2, 'Matutino', '2026-12-04', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(9, 3, 'Matutino', '2026-12-01', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(10, 3, 'Matutino', '2026-12-02', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(11, 3, 'Matutino', '2026-12-03', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(12, 3, 'Matutino', '2026-12-04', '07:00:00', '17:00:00', 'asistencia', 8.00, 2.00),
(13, 4, 'Matutino', '2026-12-01', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(14, 4, 'Matutino', '2026-12-02', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(15, 4, 'Matutino', '2026-12-03', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(16, 4, 'Matutino', '2026-12-04', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(17, 6, 'Matutino', '2026-12-01', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(18, 6, 'Matutino', '2026-12-02', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(19, 6, 'Matutino', '2026-12-03', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(20, 6, 'Matutino', '2026-12-04', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(21, 5, 'Matutino', '2026-12-01', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(22, 5, 'Matutino', '2026-12-02', '07:25:00', '15:00:00', 'retardo', 7.58, 0.00),
(23, 5, 'Matutino', '2026-12-03', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00),
(24, 5, 'Matutino', '2026-12-04', '07:00:00', '15:00:00', 'asistencia', 8.00, 0.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `capacitaciones`
--

CREATE TABLE `capacitaciones` (
  `id_capacitacion` int(11) NOT NULL,
  `titulo` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `tipo` enum('capacitacion','presentacion') DEFAULT 'capacitacion',
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `lugar` varchar(150) DEFAULT NULL,
  `id_creador` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `capacitaciones`
--

INSERT INTO `capacitaciones` (`id_capacitacion`, `titulo`, `descripcion`, `tipo`, `fecha`, `hora`, `lugar`, `id_creador`) VALUES
(1, 'Seguridad e higiene en almacén', 'Uso correcto de montacargas y equipo de protección.', 'capacitacion', '2026-12-10', '09:00:00', 'Sala de capacitación', 6),
(2, 'Presentación de resultados del año', 'Resultados de ventas y finanzas del año.', 'presentacion', '2026-12-16', '11:00:00', 'Sala de juntas', 6);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `capacitacion_areas`
--

CREATE TABLE `capacitacion_areas` (
  `id_capacitacion` int(11) NOT NULL,
  `id_area` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `capacitacion_areas`
--

INSERT INTO `capacitacion_areas` (`id_capacitacion`, `id_area`) VALUES
(1, 3),
(1, 5),
(2, 2),
(2, 4);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `id_cliente` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `fecha_registro` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `clientes`
--

INSERT INTO `clientes` (`id_cliente`, `nombre`, `correo`, `telefono`, `direccion`, `fecha_registro`) VALUES
(1, 'Constructora Aurora S.A. de C.V.', 'compras@constructoraaurora.com', '5512345678', 'Av. Insurgentes Sur 1250, Col. Del Valle, Ciudad de México', '2026-12-07 22:52:48'),
(2, 'María Fernanda López', 'mflopez@correo.com', '3398765432', 'Av. Chapultepec 420, Col. Americana, Guadalajara, Jalisco', '2026-12-07 22:52:48'),
(3, 'Grupo Educativo Horizonte', 'admin@horizonte.edu.mx', '8187654321', 'Calle Hidalgo 85, Centro, Monterrey, Nuevo León', '2026-12-07 22:52:48'),
(4, 'Ricardo Pineda Solís', 'ricardo.pineda@correo.com', '2221234567', 'Blvd. Atlixcáyotl 2301, Puebla, Puebla', '2026-12-07 22:52:48');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `compras`
--

CREATE TABLE `compras` (
  `id_compra` int(11) NOT NULL,
  `id_proveedor` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_area` int(11) NOT NULL,
  `id_director` int(11) DEFAULT NULL,
  `fecha_compra` timestamp NULL DEFAULT current_timestamp(),
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estado` enum('pendiente','aprobada','rechazada','recibida') DEFAULT 'pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `compras`
--

INSERT INTO `compras` (`id_compra`, `id_proveedor`, `id_usuario`, `id_area`, `id_director`, `fecha_compra`, `total`, `estado`) VALUES
(1, 1, 5, 5, 1, '2026-12-07 22:52:48', 116500.00, 'recibida'),
(2, 2, 5, 5, NULL, '2026-12-07 22:52:48', 43600.00, 'pendiente'),
(3, 3, 5, 5, 1, '2026-12-07 22:52:48', 16000.00, 'recibida');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `comunicados`
--

CREATE TABLE `comunicados` (
  `id_comunicado` int(11) NOT NULL,
  `comunicado` text NOT NULL,
  `id_area` int(11) DEFAULT NULL,
  `id_emisor` int(11) NOT NULL,
  `fecha` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `comunicados`
--

INSERT INTO `comunicados` (`id_comunicado`, `comunicado`, `id_area`, `id_emisor`, `fecha`) VALUES
(1, 'Se recuerda entregar las incidencias de asistencia antes del día 14.', 6, 1, '2026-12-07 22:52:49'),
(2, 'El inventario general se realizará el 18 de diciembre. Se solicita ordenar las áreas.', 3, 1, '2026-12-07 22:52:49');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `comunicado_areas`
--

CREATE TABLE `comunicado_areas` (
  `id_comunicado` int(11) NOT NULL,
  `id_area` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `comunicado_areas`
--

INSERT INTO `comunicado_areas` (`id_comunicado`, `id_area`) VALUES
(1, 6),
(2, 3),
(2, 5);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_compras`
--

CREATE TABLE `detalle_compras` (
  `id_detalle` int(11) NOT NULL,
  `id_compra` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `costo_unitario` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `detalle_compras`
--

INSERT INTO `detalle_compras` (`id_detalle`, `id_compra`, `id_producto`, `cantidad`, `costo_unitario`, `subtotal`) VALUES
(1, 1, 1, 10, 8500.00, 85000.00),
(2, 1, 2, 15, 2100.00, 31500.00),
(3, 2, 3, 40, 350.00, 14000.00),
(4, 2, 4, 60, 120.00, 7200.00),
(5, 2, 5, 8, 2800.00, 22400.00),
(6, 3, 6, 5, 3200.00, 16000.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_informes_financieros`
--

CREATE TABLE `detalle_informes_financieros` (
  `id_detalle` int(11) NOT NULL,
  `id_informe` int(11) NOT NULL,
  `id_pago` int(11) DEFAULT NULL,
  `id_venta` int(11) DEFAULT NULL,
  `tipo` enum('ingreso','egreso') NOT NULL,
  `concepto` varchar(200) NOT NULL,
  `monto` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `detalle_informes_financieros`
--

INSERT INTO `detalle_informes_financieros` (`id_detalle`, `id_informe`, `id_pago`, `id_venta`, `tipo`, `concepto`, `monto`) VALUES
(1, 1, NULL, 1, 'ingreso', 'Venta pedido 1', 8833.50),
(2, 1, NULL, 2, 'ingreso', 'Venta pedido 2', 1098.00),
(3, 1, 1, NULL, 'egreso', 'Pago de luz', 8450.50),
(4, 1, 2, NULL, 'egreso', 'Pago de internet', 1899.00),
(5, 1, 3, NULL, 'egreso', 'Nómina OB-001', 5530.00),
(6, 1, 4, NULL, 'egreso', 'Nómina OB-002', 4330.00),
(7, 1, 5, NULL, 'egreso', 'Nómina OB-003', 5220.00),
(8, 1, 6, NULL, 'egreso', 'Nómina OB-004', 5340.00),
(9, 1, 7, NULL, 'egreso', 'Nómina OB-005', 5500.00),
(10, 1, 8, NULL, 'egreso', 'Nómina OB-006', 4800.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_propuestas`
--

CREATE TABLE `detalle_propuestas` (
  `id_detalle` int(11) NOT NULL,
  `id_propuesta` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `costo_compra` decimal(12,2) NOT NULL,
  `costo_venta` decimal(12,2) NOT NULL,
  `descuento` decimal(12,2) DEFAULT 0.00,
  `tipo_descuento` enum('porcentaje','monto') NOT NULL DEFAULT 'porcentaje'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `detalle_propuestas`
--

INSERT INTO `detalle_propuestas` (`id_detalle`, `id_propuesta`, `id_producto`, `cantidad`, `costo_compra`, `costo_venta`, `descuento`, `tipo_descuento`) VALUES
(1, 1, 2, 3, 2100.00, 2890.00, 5.00, 'porcentaje'),
(2, 1, 4, 3, 120.00, 199.00, 0.00, 'porcentaje'),
(3, 2, 1, 2, 8500.00, 11990.00, 8.00, 'porcentaje'),
(4, 3, 5, 2, 2800.00, 3790.00, 10.00, 'porcentaje'),
(5, 4, 3, 5, 350.00, 549.00, 0.00, 'porcentaje'),
(6, 5, 6, 1, 3200.00, 4290.00, 15.00, 'porcentaje'),
(7, 6, 3, 2, 350.00, 549.00, 0.00, 'porcentaje');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `devoluciones_clientes`
--

CREATE TABLE `devoluciones_clientes` (
  `id_devolucion` int(11) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `motivo` text NOT NULL,
  `estado` enum('pendiente','aprobada','rechazada','completada') DEFAULT 'pendiente',
  `fecha` timestamp NULL DEFAULT current_timestamp(),
  `id_usuario_atiende` int(11) DEFAULT NULL,
  `fecha_respuesta` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `devoluciones_clientes`
--

INSERT INTO `devoluciones_clientes` (`id_devolucion`, `id_pedido`, `id_cliente`, `id_producto`, `cantidad`, `motivo`, `estado`, `fecha`, `id_usuario_atiende`, `fecha_respuesta`) VALUES
(1, 2, 2, 3, 1, 'Teclas defectuosas', 'pendiente', '2026-12-07 22:52:48', NULL, NULL),
(2, 1, 1, 4, 1, 'Producto distinto al solicitado', 'completada', '2026-12-07 22:52:48', 3, '2026-12-07 16:52:49');

--
-- Disparadores `devoluciones_clientes`
--
DELIMITER $$
CREATE TRIGGER `trg_devolucion_inventario` AFTER UPDATE ON `devoluciones_clientes` FOR EACH ROW BEGIN
    IF OLD.estado <> 'completada' AND NEW.estado = 'completada'
       AND NEW.id_usuario_atiende IS NOT NULL THEN
        INSERT INTO movimientos_inventario
            (id_producto, id_usuario, tipo_movimiento, descripcion,
             estado_producto, cantidad, motivo)
        VALUES
            (NEW.id_producto, NEW.id_usuario_atiende, 'devolucion',
             CONCAT('Devolución de cliente, pedido #', NEW.id_pedido),
             'Devuelto por cliente', NEW.cantidad, NEW.motivo);
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `empleados`
--

CREATE TABLE `empleados` (
  `id_empleado` int(11) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `id_area` int(11) NOT NULL,
  `numero_control` varchar(50) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `puesto` varchar(100) DEFAULT NULL,
  `sueldo_base` decimal(12,2) DEFAULT 0.00,
  `estado` enum('activo','inactivo') DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `empleados`
--

INSERT INTO `empleados` (`id_empleado`, `id_usuario`, `id_area`, `numero_control`, `nombre`, `puesto`, `sueldo_base`, `estado`) VALUES
(1, NULL, 3, 'OB-001', 'Ramón Salazar Díaz', 'Almacenista', 5200.00, 'activo'),
(2, NULL, 3, 'OB-002', 'Teresa Luna Pérez', 'Almacenista', 4800.00, 'activo'),
(3, NULL, 3, 'OB-003', 'Jorge Aguilar Mora', 'Montacarguista', 4800.00, 'activo'),
(4, NULL, 3, 'OB-004', 'Alma Rojas Cruz', 'Embarques', 5500.00, 'activo'),
(5, NULL, 5, 'OB-005', 'Héctor Medina Lara', 'Auxiliar de compras', 6000.00, 'activo'),
(6, NULL, 4, 'OB-006', 'Iris Campos Vega', 'Auxiliar de ventas', 5000.00, 'activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `informes_financieros`
--

CREATE TABLE `informes_financieros` (
  `id_informe` int(11) NOT NULL,
  `titulo` varchar(150) NOT NULL,
  `periodo` varchar(50) DEFAULT NULL,
  `contenido` text DEFAULT NULL,
  `ingresos` decimal(12,2) DEFAULT 0.00,
  `egresos` decimal(12,2) DEFAULT 0.00,
  `saldo` decimal(12,2) DEFAULT 0.00,
  `id_usuario` int(11) NOT NULL,
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `informes_financieros`
--

INSERT INTO `informes_financieros` (`id_informe`, `titulo`, `periodo`, `contenido`, `ingresos`, `egresos`, `saldo`, `id_usuario`, `fecha_creacion`) VALUES
(1, 'Informe financiero semanal', '2026-12-01 al 2026-12-07', 'Resumen de ingresos por ventas y egresos aprobados por dirección.', 9931.50, 41069.50, -31138.00, 2, '2026-12-07 22:52:49');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inventario_ubicacion`
--

CREATE TABLE `inventario_ubicacion` (
  `id_producto` int(11) NOT NULL,
  `id_ubicacion` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 0
) ;

--
-- Volcado de datos para la tabla `inventario_ubicacion`
--

INSERT INTO `inventario_ubicacion` (`id_producto`, `id_ubicacion`, `cantidad`) VALUES
(1, 1, 0),
(1, 2, 10),
(2, 1, 0),
(2, 2, 12),
(3, 1, 0),
(3, 2, 23),
(4, 1, 1),
(4, 2, 35),
(5, 1, 6),
(6, 1, 0),
(6, 2, 5);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `juntas`
--

CREATE TABLE `juntas` (
  `id_junta` int(11) NOT NULL,
  `motivo` text NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `id_creador` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `juntas`
--

INSERT INTO `juntas` (`id_junta`, `motivo`, `fecha`, `hora`, `id_creador`) VALUES
(1, 'Revisión de presupuesto del mes', '2026-12-09', '10:00:00', 1),
(2, 'Junta general de cierre de año', '2026-12-14', '09:00:00', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `junta_areas`
--

CREATE TABLE `junta_areas` (
  `id_junta` int(11) NOT NULL,
  `id_area` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `junta_areas`
--

INSERT INTO `junta_areas` (`id_junta`, `id_area`) VALUES
(1, 2),
(1, 4),
(2, 1),
(2, 2),
(2, 3),
(2, 4),
(2, 5),
(2, 6);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos_inventario`
--

CREATE TABLE `movimientos_inventario` (
  `id_movimiento` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_detalle_compra` int(11) DEFAULT NULL,
  `tipo_movimiento` enum('entrada','devolucion','merma','salida','movimiento_interno') NOT NULL,
  `descripcion` text DEFAULT NULL,
  `estado_producto` varchar(100) DEFAULT NULL,
  `cantidad` int(11) NOT NULL,
  `costo_compra` decimal(12,2) DEFAULT 0.00,
  `ubicacion_actual` varchar(100) DEFAULT NULL,
  `nueva_ubicacion` varchar(100) DEFAULT NULL,
  `id_ubicacion_origen` int(11) DEFAULT NULL,
  `id_ubicacion_destino` int(11) DEFAULT NULL,
  `motivo` text DEFAULT NULL,
  `fecha` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `movimientos_inventario`
--

INSERT INTO `movimientos_inventario` (`id_movimiento`, `id_producto`, `id_usuario`, `id_detalle_compra`, `tipo_movimiento`, `descripcion`, `estado_producto`, `cantidad`, `costo_compra`, `ubicacion_actual`, `nueva_ubicacion`, `id_ubicacion_origen`, `id_ubicacion_destino`, `motivo`, `fecha`) VALUES
(1, 1, 3, 1, 'entrada', 'Recepción de compra 1', 'Nuevo', 10, 8500.00, NULL, 'Recepción', NULL, 1, NULL, '2026-12-07 22:52:48'),
(2, 2, 3, 2, 'entrada', 'Recepción de compra 1', 'Nuevo', 15, 2100.00, NULL, 'Recepción', NULL, 1, NULL, '2026-12-07 22:52:48'),
(3, 3, 3, NULL, 'entrada', 'Inventario inicial', 'Nuevo', 25, 350.00, NULL, 'Recepción', NULL, 1, NULL, '2026-12-07 22:52:48'),
(4, 4, 3, NULL, 'entrada', 'Inventario inicial', 'Nuevo', 40, 120.00, NULL, 'Recepción', NULL, 1, NULL, '2026-12-07 22:52:48'),
(5, 5, 3, NULL, 'entrada', 'Inventario inicial', 'Nuevo', 6, 2800.00, NULL, 'Recepción', NULL, 1, NULL, '2026-12-07 22:52:48'),
(6, 6, 3, 6, 'entrada', 'Recepción de compra 3', 'Nuevo', 5, 3200.00, NULL, 'Recepción', NULL, 1, NULL, '2026-12-07 22:52:48'),
(7, 1, 3, NULL, 'movimiento_interno', 'Acomodo en bodega', 'Nuevo', 10, 0.00, 'Recepción', 'Bodega', 1, 2, NULL, '2026-12-07 22:52:48'),
(8, 2, 3, NULL, 'movimiento_interno', 'Acomodo en bodega', 'Nuevo', 15, 0.00, 'Recepción', 'Bodega', 1, 2, NULL, '2026-12-07 22:52:48'),
(9, 3, 3, NULL, 'movimiento_interno', 'Acomodo en bodega', 'Nuevo', 25, 0.00, 'Recepción', 'Bodega', 1, 2, NULL, '2026-12-07 22:52:48'),
(10, 4, 3, NULL, 'movimiento_interno', 'Acomodo en bodega', 'Nuevo', 40, 0.00, 'Recepción', 'Bodega', 1, 2, NULL, '2026-12-07 22:52:48'),
(11, 6, 3, NULL, 'movimiento_interno', 'Acomodo en bodega', 'Nuevo', 5, 0.00, 'Recepción', 'Bodega', 1, 2, NULL, '2026-12-07 22:52:48'),
(12, 4, 3, NULL, 'merma', 'Piezas dañadas en almacén', 'Dañado', 2, 0.00, 'Bodega', NULL, 2, NULL, 'Empaque dañado', '2026-12-07 22:52:48'),
(13, 2, 3, NULL, 'salida', 'Salida por pedido 1', 'Nuevo', 3, 0.00, 'Bodega', NULL, 2, NULL, 'Venta', '2026-12-07 22:52:48'),
(14, 4, 3, NULL, 'salida', 'Salida por pedido 1', 'Nuevo', 3, 0.00, 'Bodega', NULL, 2, NULL, 'Venta', '2026-12-07 22:52:48'),
(15, 3, 3, NULL, 'salida', 'Salida por pedido 2', 'Nuevo', 2, 0.00, 'Bodega', NULL, 2, NULL, 'Venta', '2026-12-07 22:52:48'),
(16, 4, 3, NULL, 'devolucion', 'Devolución de cliente, pedido #1', 'Devuelto por cliente', 1, 0.00, NULL, NULL, NULL, 1, 'Producto distinto al solicitado', '2026-12-07 22:52:49');

--
-- Disparadores `movimientos_inventario`
--
DELIMITER $$
CREATE TRIGGER `trg_mov_antes` BEFORE INSERT ON `movimientos_inventario` FOR EACH ROW BEGIN
    DECLARE v_recepcion INT;
    DECLARE v_stock INT DEFAULT 0;

    IF NEW.cantidad IS NULL OR NEW.cantidad <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad debe ser mayor a cero';
    END IF;

    -- Resolver ubicaciones por nombre si solo llegaron como texto
    IF NEW.id_ubicacion_origen IS NULL AND NEW.ubicacion_actual IS NOT NULL THEN
        SET NEW.id_ubicacion_origen =
            (SELECT id_ubicacion FROM ubicaciones WHERE nombre = NEW.ubicacion_actual LIMIT 1);
    END IF;
    IF NEW.id_ubicacion_destino IS NULL AND NEW.nueva_ubicacion IS NOT NULL THEN
        SET NEW.id_ubicacion_destino =
            (SELECT id_ubicacion FROM ubicaciones WHERE nombre = NEW.nueva_ubicacion LIMIT 1);
    END IF;

    -- Entradas y devoluciones llegan a Recepción por defecto
    IF NEW.tipo_movimiento IN ('entrada','devolucion') AND NEW.id_ubicacion_destino IS NULL THEN
        SET v_recepcion = (SELECT id_ubicacion FROM ubicaciones WHERE nombre = 'Recepción' LIMIT 1);
        SET NEW.id_ubicacion_destino = v_recepcion;
    END IF;

    -- Movimiento interno: requiere origen y destino distintos
    IF NEW.tipo_movimiento = 'movimiento_interno' THEN
        IF NEW.id_ubicacion_origen IS NULL OR NEW.id_ubicacion_destino IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El movimiento interno requiere ubicación actual y nueva ubicación';
        END IF;
        IF NEW.id_ubicacion_origen = NEW.id_ubicacion_destino THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La nueva ubicación debe ser distinta a la actual';
        END IF;
    END IF;

    -- Merma, salida e interno: verificar existencia suficiente
    IF NEW.tipo_movimiento IN ('merma','salida','movimiento_interno') THEN
        IF NEW.id_ubicacion_origen IS NOT NULL THEN
            SET v_stock = IFNULL((SELECT cantidad FROM inventario_ubicacion
                                  WHERE id_producto = NEW.id_producto
                                    AND id_ubicacion = NEW.id_ubicacion_origen), 0);
        ELSE
            SET v_stock = IFNULL((SELECT cantidad_existente FROM productos
                                  WHERE id_producto = NEW.id_producto), 0);
        END IF;
        IF v_stock < NEW.cantidad THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Existencia insuficiente para el movimiento';
        END IF;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_mov_despues` AFTER INSERT ON `movimientos_inventario` FOR EACH ROW BEGIN
    DECLARE v_delta INT DEFAULT 0;

    IF NEW.tipo_movimiento IN ('entrada','devolucion') THEN
        SET v_delta = NEW.cantidad;
    ELSEIF NEW.tipo_movimiento IN ('merma','salida') THEN
        SET v_delta = -NEW.cantidad;
    END IF;

    IF v_delta <> 0 THEN
        UPDATE productos
        SET cantidad_existente = cantidad_existente + v_delta
        WHERE id_producto = NEW.id_producto;

        UPDATE productos
        SET estado = CASE
            WHEN estado = 'inactivo' THEN 'inactivo'
            WHEN cantidad_existente <= 0 THEN 'agotado'
            ELSE 'disponible'
        END
        WHERE id_producto = NEW.id_producto;
    END IF;

    -- Descontar de la ubicación de origen
    IF NEW.tipo_movimiento IN ('merma','salida','movimiento_interno')
       AND NEW.id_ubicacion_origen IS NOT NULL THEN
        UPDATE inventario_ubicacion
        SET cantidad = cantidad - NEW.cantidad
        WHERE id_producto = NEW.id_producto AND id_ubicacion = NEW.id_ubicacion_origen;
    END IF;

    -- Sumar a la ubicación de destino
    IF NEW.tipo_movimiento IN ('entrada','devolucion','movimiento_interno')
       AND NEW.id_ubicacion_destino IS NOT NULL THEN
        INSERT INTO inventario_ubicacion (id_producto, id_ubicacion, cantidad)
        VALUES (NEW.id_producto, NEW.id_ubicacion_destino, NEW.cantidad)
        ON DUPLICATE KEY UPDATE cantidad = cantidad + NEW.cantidad;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `nominas`
--

CREATE TABLE `nominas` (
  `id_nomina` int(11) NOT NULL,
  `id_empleado` int(11) NOT NULL,
  `periodo_inicio` date NOT NULL,
  `periodo_fin` date NOT NULL,
  `horas_trabajadas` decimal(7,2) DEFAULT 0.00,
  `horas_extra` decimal(7,2) DEFAULT 0.00,
  `faltas` int(11) DEFAULT 0,
  `bonos` decimal(12,2) DEFAULT 0.00,
  `descuentos` decimal(12,2) DEFAULT 0.00,
  `sueldo_bruto` decimal(12,2) DEFAULT 0.00,
  `sueldo_neto` decimal(12,2) DEFAULT 0.00,
  `estado` enum('pendiente','aprobada','pagada') DEFAULT 'pendiente',
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `nominas`
--

INSERT INTO `nominas` (`id_nomina`, `id_empleado`, `periodo_inicio`, `periodo_fin`, `horas_trabajadas`, `horas_extra`, `faltas`, `bonos`, `descuentos`, `sueldo_bruto`, `sueldo_neto`, `estado`, `fecha_creacion`) VALUES
(1, 1, '2026-12-01', '2026-12-15', 88.00, 4.00, 0, 300.00, 250.00, 5480.00, 5530.00, 'aprobada', '2026-12-07 22:52:48'),
(2, 2, '2026-12-01', '2026-12-15', 88.00, 0.00, 1, 0.00, 150.00, 4480.00, 4330.00, 'aprobada', '2026-12-07 22:52:48'),
(3, 3, '2026-12-01', '2026-12-15', 88.00, 6.00, 0, 200.00, 200.00, 5220.00, 5220.00, 'aprobada', '2026-12-07 22:52:48'),
(4, 4, '2026-12-01', '2026-12-15', 88.00, 2.00, 0, 0.00, 300.00, 5640.00, 5340.00, 'aprobada', '2026-12-07 22:52:48'),
(5, 5, '2026-12-01', '2026-12-15', 80.00, 0.00, 1, 250.00, 350.00, 5600.00, 5500.00, 'aprobada', '2026-12-07 22:52:48'),
(6, 6, '2026-12-01', '2026-12-15', 88.00, 0.00, 0, 0.00, 200.00, 5000.00, 4800.00, 'aprobada', '2026-12-07 22:52:48');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos`
--

CREATE TABLE `pagos` (
  `id_pago` int(11) NOT NULL,
  `id_gasto` int(11) DEFAULT NULL,
  `id_presupuesto` int(11) DEFAULT NULL,
  `id_solicitante` int(11) NOT NULL,
  `id_area` int(11) NOT NULL,
  `id_director` int(11) DEFAULT NULL,
  `tipo_operacion` enum('servicio','compra','nomina') NOT NULL,
  `descripcion` text DEFAULT NULL,
  `monto` decimal(12,2) NOT NULL,
  `estado` enum('pendiente','aprobado','rechazado','pagado') DEFAULT 'pendiente',
  `fecha_solicitud` timestamp NULL DEFAULT current_timestamp(),
  `fecha_pago` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pagos`
--

INSERT INTO `pagos` (`id_pago`, `id_gasto`, `id_presupuesto`, `id_solicitante`, `id_area`, `id_director`, `tipo_operacion`, `descripcion`, `monto`, `estado`, `fecha_solicitud`, `fecha_pago`) VALUES
(1, 3, 3, 2, 2, 1, 'servicio', 'Pago de luz', 8450.50, 'aprobado', '2026-12-07 22:52:48', NULL),
(2, 4, 3, 2, 2, 1, 'servicio', 'Pago de internet', 1899.00, 'aprobado', '2026-12-07 22:52:48', NULL),
(3, 6, 3, 2, 2, 1, 'nomina', 'Nómina OB-001', 5530.00, 'aprobado', '2026-12-07 22:52:48', NULL),
(4, 6, 3, 2, 2, 1, 'nomina', 'Nómina OB-002', 4330.00, 'aprobado', '2026-12-07 22:52:48', NULL),
(5, 6, 3, 2, 2, 1, 'nomina', 'Nómina OB-003', 5220.00, 'aprobado', '2026-12-07 22:52:48', NULL),
(6, 6, 3, 2, 2, 1, 'nomina', 'Nómina OB-004', 5340.00, 'aprobado', '2026-12-07 22:52:48', NULL),
(7, 6, 3, 2, 2, 1, 'nomina', 'Nómina OB-005', 5500.00, 'aprobado', '2026-12-07 22:52:48', NULL),
(8, 6, 3, 2, 2, 1, 'nomina', 'Nómina OB-006', 4800.00, 'aprobado', '2026-12-07 22:52:48', NULL),
(9, 1, 6, 5, 5, NULL, 'compra', 'Compra de accesorios y mobiliario', 43600.00, 'pendiente', '2026-12-07 22:52:48', NULL),
(10, 2, 4, 3, 3, NULL, 'servicio', 'Renta de montacargas', 18000.00, 'pendiente', '2026-12-07 22:52:48', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos_compras`
--

CREATE TABLE `pagos_compras` (
  `id_pago_compra` int(11) NOT NULL,
  `id_pago` int(11) NOT NULL,
  `id_compra` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pagos_compras`
--

INSERT INTO `pagos_compras` (`id_pago_compra`, `id_pago`, `id_compra`) VALUES
(1, 9, 2);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos_nomina`
--

CREATE TABLE `pagos_nomina` (
  `id_pago_nomina` int(11) NOT NULL,
  `id_pago` int(11) NOT NULL,
  `id_nomina` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pagos_nomina`
--

INSERT INTO `pagos_nomina` (`id_pago_nomina`, `id_pago`, `id_nomina`) VALUES
(1, 3, 1),
(2, 4, 2),
(3, 5, 3),
(4, 6, 4),
(5, 7, 5),
(6, 8, 6);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos_servicios`
--

CREATE TABLE `pagos_servicios` (
  `id_servicio` int(11) NOT NULL,
  `id_pago` int(11) NOT NULL,
  `tipo_servicio` varchar(100) NOT NULL,
  `referencia` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pagos_servicios`
--

INSERT INTO `pagos_servicios` (`id_servicio`, `id_pago`, `tipo_servicio`, `referencia`) VALUES
(1, 1, 'Luz', 'CFE-0045872136'),
(2, 2, 'Internet', 'TELM-99120'),
(3, 10, 'Renta de montacargas', 'FAC-2231');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedidos`
--

CREATE TABLE `pedidos` (
  `id_pedido` int(11) NOT NULL,
  `id_propuesta` int(11) NOT NULL,
  `direccion_entrega` text DEFAULT NULL,
  `latitud` decimal(10,7) DEFAULT NULL,
  `longitud` decimal(10,7) DEFAULT NULL,
  `fecha_pedido` timestamp NULL DEFAULT current_timestamp(),
  `tiempo_entrega` datetime DEFAULT NULL,
  `estado` enum('pendiente','preparando','en_camino','entregado','cancelado') DEFAULT 'pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pedidos`
--

INSERT INTO `pedidos` (`id_pedido`, `id_propuesta`, `direccion_entrega`, `latitud`, `longitud`, `fecha_pedido`, `tiempo_entrega`, `estado`) VALUES
(1, 1, 'Av. Insurgentes Sur 1250, Col. Del Valle, Ciudad de México', 19.3700000, -99.1740000, '2026-12-07 22:52:48', '2026-12-09 16:52:48', 'en_camino'),
(2, 6, 'Av. Chapultepec 420, Col. Americana, Guadalajara, Jalisco', 20.6736000, -103.3440000, '2026-12-07 22:52:48', '2026-12-06 16:52:48', 'entregado');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `presupuestos`
--

CREATE TABLE `presupuestos` (
  `id_presupuesto` int(11) NOT NULL,
  `id_area` int(11) DEFAULT NULL,
  `periodo` varchar(30) NOT NULL,
  `monto_asignado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `monto_gastado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estado` enum('pendiente','aprobado','rechazado') DEFAULT 'pendiente',
  `id_director` int(11) DEFAULT NULL,
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp(),
  `id_area_clave` int(11) GENERATED ALWAYS AS (ifnull(`id_area`,0)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `presupuestos`
--

INSERT INTO `presupuestos` (`id_presupuesto`, `id_area`, `periodo`, `monto_asignado`, `monto_gastado`, `estado`, `id_director`, `fecha_creacion`) VALUES
(1, NULL, '2026-12', 500000.00, 0.00, 'aprobado', 1, '2026-12-07 22:52:48'),
(2, 1, '2026-12', 60000.00, 0.00, 'aprobado', 1, '2026-12-07 22:52:48'),
(3, 2, '2026-12', 120000.00, 41069.50, 'aprobado', 1, '2026-12-07 22:52:48'),
(4, 3, '2026-12', 90000.00, 0.00, 'aprobado', 1, '2026-12-07 22:52:48'),
(5, 4, '2026-12', 80000.00, 0.00, 'aprobado', 1, '2026-12-07 22:52:48'),
(6, 5, '2026-12', 100000.00, 0.00, 'aprobado', 1, '2026-12-07 22:52:48'),
(7, 6, '2026-12', 50000.00, 0.00, 'aprobado', 1, '2026-12-07 22:52:48');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `presupuesto_detalle`
--

CREATE TABLE `presupuesto_detalle` (
  `id_detalle` int(11) NOT NULL,
  `id_presupuesto` int(11) NOT NULL,
  `rubro` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `monto_sugerido_ia` decimal(12,2) DEFAULT NULL,
  `monto_final` decimal(12,2) NOT NULL DEFAULT 0.00,
  `origen` enum('manual','ia') NOT NULL DEFAULT 'manual',
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `presupuesto_detalle`
--

INSERT INTO `presupuesto_detalle` (`id_detalle`, `id_presupuesto`, `rubro`, `descripcion`, `monto_sugerido_ia`, `monto_final`, `origen`, `fecha_creacion`) VALUES
(1, 3, 'Servicios', 'Luz, agua e internet', 12000.00, 12000.00, 'ia', '2026-12-07 22:52:48'),
(2, 3, 'Nómina', 'Pago quincenal de obreros', 58000.00, 60000.00, 'ia', '2026-12-07 22:52:48'),
(3, 3, 'Compras', 'Compras generales autorizadas', 35000.00, 30000.00, 'ia', '2026-12-07 22:52:48'),
(4, 3, 'Imprevistos', 'Fondo de contingencia', NULL, 18000.00, 'manual', '2026-12-07 22:52:48');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id_producto` int(11) NOT NULL,
  `descripcion` text NOT NULL,
  `cantidad_existente` int(11) NOT NULL DEFAULT 0,
  `costo_compra` decimal(12,2) NOT NULL DEFAULT 0.00,
  `costo_mercado` decimal(12,2) DEFAULT 0.00,
  `imagen` varchar(255) DEFAULT NULL,
  `estado` enum('disponible','agotado','inactivo') DEFAULT 'disponible'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id_producto`, `descripcion`, `cantidad_existente`, `costo_compra`, `costo_mercado`, `imagen`, `estado`) VALUES
(1, 'Laptop 14 pulgadas, 8 GB RAM, 256 GB SSD', 10, 8500.00, 12990.00, 'laptop.jpg', 'disponible'),
(2, 'Monitor LED 24 pulgadas Full HD', 12, 2100.00, 3100.00, 'monitor.jpg', 'disponible'),
(3, 'Teclado inalámbrico', 23, 350.00, 599.00, 'teclado.jpg', 'disponible'),
(4, 'Mouse óptico USB', 36, 120.00, 219.00, 'mouse.jpg', 'disponible'),
(5, 'Silla ergonómica de oficina', 6, 2800.00, 4200.00, 'silla.jpg', 'disponible'),
(6, 'Impresora multifuncional láser', 5, 3200.00, 4890.00, 'impresora.jpg', 'disponible');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `propuestas_venta`
--

CREATE TABLE `propuestas_venta` (
  `id_propuesta` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_director` int(11) DEFAULT NULL,
  `fecha_propuesta` timestamp NULL DEFAULT current_timestamp(),
  `estado` enum('pendiente','aprobada','rechazada','comprada','no_aceptada') NOT NULL DEFAULT 'pendiente',
  `observaciones` text DEFAULT NULL,
  `fecha_respuesta` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `propuestas_venta`
--

INSERT INTO `propuestas_venta` (`id_propuesta`, `id_cliente`, `id_usuario`, `id_director`, `fecha_propuesta`, `estado`, `observaciones`, `fecha_respuesta`) VALUES
(1, 1, 4, 1, '2026-12-07 22:52:48', 'comprada', 'Cliente aceptó la propuesta', '2026-12-07 16:52:48'),
(2, 2, 4, 1, '2026-12-07 22:52:48', 'aprobada', 'Pendiente de respuesta del cliente', '2026-12-07 16:52:48'),
(3, 3, 4, NULL, '2026-12-07 22:52:48', 'pendiente', NULL, NULL),
(4, 4, 4, 1, '2026-12-07 22:52:48', 'no_aceptada', 'El cliente decidió no comprar', '2026-12-07 16:52:48'),
(5, 1, 4, 1, '2026-12-07 22:52:48', 'rechazada', 'Margen de venta insuficiente', '2026-12-07 16:52:48'),
(6, 2, 4, 1, '2026-12-07 22:52:48', 'comprada', 'Cliente aceptó la propuesta', '2026-12-07 16:52:48');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proveedores`
--

CREATE TABLE `proveedores` (
  `id_proveedor` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `correo` varchar(150) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `proveedores`
--

INSERT INTO `proveedores` (`id_proveedor`, `nombre`, `correo`, `telefono`, `direccion`, `estado`) VALUES
(1, 'Tecnologías del Norte S.A.', 'ventas@tecnorte.com', '8112345678', 'Parque Industrial Norte 45, Monterrey, Nuevo León', 'activo'),
(2, 'Mobiliario y Papelería Central', 'contacto@mpcentral.com', '5587654321', 'Calzada de Tlalpan 980, Ciudad de México', 'activo'),
(3, 'Suministros Industriales del Bajío', 'pedidos@sibajio.com', '4771234567', 'Blvd. Aeropuerto 300, León, Guanajuato', 'activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `puestos`
--

CREATE TABLE `puestos` (
  `id_puesto` int(11) NOT NULL,
  `id_area` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `puestos`
--

INSERT INTO `puestos` (`id_puesto`, `id_area`, `nombre`) VALUES
(6, 1, 'Asistente de dirección'),
(7, 1, 'Director general'),
(1, 2, 'Auxiliar administrativo'),
(2, 2, 'Contador'),
(3, 2, 'Gerente de finanzas'),
(8, 3, 'Almacenista'),
(9, 3, 'Jefe de almacén'),
(12, 4, 'Atención a clientes'),
(14, 4, 'Gerente de ventas'),
(13, 4, 'Vendedor'),
(4, 5, 'Comprador'),
(5, 5, 'Jefe de compras'),
(10, 6, 'Auxiliar de recursos humanos'),
(11, 6, 'Gerente de recursos humanos');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `quejas`
--

CREATE TABLE `quejas` (
  `id_queja` int(11) NOT NULL,
  `id_cliente` int(11) DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `motivo` varchar(200) DEFAULT NULL,
  `descripcion` text NOT NULL,
  `estado` enum('pendiente','en_revision','resuelta') DEFAULT 'pendiente',
  `fecha` timestamp NULL DEFAULT current_timestamp(),
  `id_usuario_atiende` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `quejas`
--

INSERT INTO `quejas` (`id_queja`, `id_cliente`, `nombre`, `correo`, `motivo`, `descripcion`, `estado`, `fecha`, `id_usuario_atiende`) VALUES
(1, 1, 'Constructora Aurora S.A. de C.V.', 'compras@constructoraaurora.com', 'Retraso en entrega', 'El pedido llegó un día después de la fecha acordada.', 'en_revision', '2026-12-07 22:52:49', NULL),
(2, 2, 'María Fernanda López', 'mflopez@correo.com', 'Atención al cliente', 'No recibí respuesta a mi correo en tres días.', 'pendiente', '2026-12-07 22:52:49', NULL),
(3, NULL, 'Luis Ortega', 'luis.ortega@correo.com', 'Cobro incorrecto', 'Me cobraron un producto que no pedí.', 'resuelta', '2026-12-07 22:52:49', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reclamos_proveedores`
--

CREATE TABLE `reclamos_proveedores` (
  `id_reclamo` int(11) NOT NULL,
  `id_proveedor` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `correo_contacto` varchar(150) DEFAULT NULL,
  `motivo` varchar(200) NOT NULL,
  `reclamo` text NOT NULL,
  `estado` enum('pendiente','en_revision','resuelto','rechazado') DEFAULT 'pendiente',
  `fecha` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `reclamos_proveedores`
--

INSERT INTO `reclamos_proveedores` (`id_reclamo`, `id_proveedor`, `id_usuario`, `correo_contacto`, `motivo`, `reclamo`, `estado`, `fecha`) VALUES
(1, 1, 5, 'ventas@tecnorte.com', 'Producto con defecto', 'Dos monitores de la compra 1 llegaron con pixeles muertos.', 'en_revision', '2026-12-07 22:52:49'),
(2, 3, 5, 'pedidos@sibajio.com', 'Retraso de entrega', 'La impresora llegó cinco días después de la fecha pactada.', 'pendiente', '2026-12-07 22:52:49');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reportes_operativos`
--

CREATE TABLE `reportes_operativos` (
  `id_reporte` int(11) NOT NULL,
  `id_area` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `titulo` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `reportes_operativos`
--

INSERT INTO `reportes_operativos` (`id_reporte`, `id_area`, `id_usuario`, `titulo`, `descripcion`, `fecha`) VALUES
(1, 3, 3, 'Reporte operativo semanal de almacén', 'Se recibieron 6 lotes, se registró 1 merma y 1 devolución de cliente.', '2026-12-07 22:52:49'),
(2, 4, 4, 'Reporte operativo semanal de ventas', 'Se enviaron 6 propuestas, 2 compradas, 1 rechazada y 1 no aceptada.', '2026-12-07 22:52:49');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `secuencias_reporte`
--

CREATE TABLE `secuencias_reporte` (
  `anio` smallint(6) NOT NULL,
  `ultimo` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `secuencias_reporte`
--

INSERT INTO `secuencias_reporte` (`anio`, `ultimo`) VALUES
(2026, 6);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes_gastos`
--

CREATE TABLE `solicitudes_gastos` (
  `id_gasto` int(11) NOT NULL,
  `numero_reporte` varchar(30) NOT NULL DEFAULT '',
  `id_area` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_presupuesto` int(11) DEFAULT NULL,
  `descripcion` text NOT NULL,
  `cotizacion` decimal(12,2) NOT NULL,
  `estado` enum('pendiente','aprobado','rechazado','pagado') DEFAULT 'pendiente',
  `id_director` int(11) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `fecha_solicitud` timestamp NULL DEFAULT current_timestamp(),
  `fecha_respuesta` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `solicitudes_gastos`
--

INSERT INTO `solicitudes_gastos` (`id_gasto`, `numero_reporte`, `id_area`, `id_usuario`, `id_presupuesto`, `descripcion`, `cotizacion`, `estado`, `id_director`, `observaciones`, `fecha_solicitud`, `fecha_respuesta`) VALUES
(1, 'GAS-2026-00001', 5, 5, 6, 'Compra de accesorios y mobiliario de oficina', 43600.00, 'pendiente', NULL, NULL, '2026-12-07 22:52:48', NULL),
(2, 'GAS-2026-00002', 3, 3, 4, 'Renta mensual de montacargas', 18000.00, 'pendiente', NULL, NULL, '2026-12-07 22:52:48', NULL),
(3, 'GAS-2026-00003', 2, 2, 3, 'Pago de servicio de luz, bimestre diciembre-enero', 8450.50, 'aprobado', 1, 'Aprobado', '2026-12-07 22:52:48', '2026-12-07 16:52:48'),
(4, 'GAS-2026-00004', 2, 2, 3, 'Pago de internet empresarial', 1899.00, 'aprobado', 1, 'Aprobado', '2026-12-07 22:52:48', '2026-12-07 16:52:48'),
(5, 'GAS-2026-00005', 4, 4, 5, 'Campaña publicitaria en redes sociales', 25000.00, 'rechazado', 1, 'Fuera del presupuesto del periodo', '2026-12-07 22:52:48', '2026-12-07 16:52:48'),
(6, 'GAS-2026-00006', 2, 2, 3, 'Pago de nómina, primera quincena de diciembre', 30720.00, 'aprobado', 1, 'Aprobado', '2026-12-07 22:52:48', '2026-12-07 16:52:48');

--
-- Disparadores `solicitudes_gastos`
--
DELIMITER $$
CREATE TRIGGER `trg_gastos_numero` BEFORE INSERT ON `solicitudes_gastos` FOR EACH ROW BEGIN
    DECLARE v_anio SMALLINT;
    DECLARE v_n INT;
    IF NEW.numero_reporte IS NULL OR NEW.numero_reporte = '' THEN
        SET v_anio = YEAR(CURDATE());
        INSERT INTO secuencias_reporte (anio, ultimo) VALUES (v_anio, 1)
            ON DUPLICATE KEY UPDATE ultimo = ultimo + 1;
        SELECT ultimo INTO v_n FROM secuencias_reporte WHERE anio = v_anio;
        SET NEW.numero_reporte = CONCAT('GAS-', v_anio, '-', LPAD(v_n, 5, '0'));
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_gastos_presupuesto` AFTER UPDATE ON `solicitudes_gastos` FOR EACH ROW BEGIN
    IF OLD.estado IN ('aprobado','pagado') AND OLD.id_presupuesto IS NOT NULL THEN
        UPDATE presupuestos
        SET monto_gastado = monto_gastado - OLD.cotizacion
        WHERE id_presupuesto = OLD.id_presupuesto;
    END IF;
    IF NEW.estado IN ('aprobado','pagado') AND NEW.id_presupuesto IS NOT NULL THEN
        UPDATE presupuestos
        SET monto_gastado = monto_gastado + NEW.cotizacion
        WHERE id_presupuesto = NEW.id_presupuesto;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes_presupuesto`
--

CREATE TABLE `solicitudes_presupuesto` (
  `id_solicitud` int(11) NOT NULL,
  `id_area` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `monto_solicitado` decimal(12,2) NOT NULL,
  `motivo` text NOT NULL,
  `estado` enum('pendiente','aprobado','rechazado') DEFAULT 'pendiente',
  `id_director` int(11) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `fecha_solicitud` timestamp NULL DEFAULT current_timestamp(),
  `fecha_respuesta` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `solicitudes_presupuesto`
--

INSERT INTO `solicitudes_presupuesto` (`id_solicitud`, `id_area`, `id_usuario`, `monto_solicitado`, `motivo`, `estado`, `id_director`, `observaciones`, `fecha_solicitud`, `fecha_respuesta`) VALUES
(1, 4, 4, 15000.00, 'Presupuesto adicional para campaña de fin de año', 'pendiente', NULL, NULL, '2026-12-07 22:52:48', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ubicaciones`
--

CREATE TABLE `ubicaciones` (
  `id_ubicacion` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ubicaciones`
--

INSERT INTO `ubicaciones` (`id_ubicacion`, `nombre`) VALUES
(2, 'Bodega'),
(3, 'Embarques'),
(4, 'Exhibición'),
(1, 'Recepción');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `id_area` int(11) NOT NULL,
  `id_puesto` int(11) DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `puesto` varchar(100) NOT NULL,
  `rol` enum('director','empleado') DEFAULT 'empleado',
  `estado` enum('pendiente','activo','inactivo') DEFAULT 'pendiente',
  `fecha_registro` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `id_area`, `id_puesto`, `nombre`, `correo`, `telefono`, `password_hash`, `puesto`, `rol`, `estado`, `fecha_registro`) VALUES
(1, 1, 7, 'Ángel Ramírez Torres', 'angel123@gmail.com', '5511223344', '$2y$10$1KR5Kr9knQUdE6gvQDzh5.V5nM0Nj9eSksvod3nRvkVKsfU/E0VzS', 'Director general', 'director', 'activo', '2026-12-07 22:52:48'),
(2, 2, 3, 'Laura Méndez Ortiz', 'laura.mendez@diana.com', '5522334455', '$2y$10$1KR5Kr9knQUdE6gvQDzh5.V5nM0Nj9eSksvod3nRvkVKsfU/E0VzS', 'Gerente de finanzas', 'empleado', 'activo', '2026-12-07 22:52:48'),
(3, 3, 9, 'Carlos Herrera Soto', 'carlos.herrera@diana.com', '5533445566', '$2y$10$1KR5Kr9knQUdE6gvQDzh5.V5nM0Nj9eSksvod3nRvkVKsfU/E0VzS', 'Jefe de almacén', 'empleado', 'activo', '2026-12-07 22:52:48'),
(4, 4, 14, 'Sofía Vargas Ruiz', 'sofia.vargas@diana.com', '5544556677', '$2y$10$1KR5Kr9knQUdE6gvQDzh5.V5nM0Nj9eSksvod3nRvkVKsfU/E0VzS', 'Gerente de ventas', 'empleado', 'activo', '2026-12-07 22:52:48'),
(5, 5, 5, 'Miguel Castillo Peña', 'miguel.castillo@diana.com', '5555667788', '$2y$10$1KR5Kr9knQUdE6gvQDzh5.V5nM0Nj9eSksvod3nRvkVKsfU/E0VzS', 'Jefe de compras', 'empleado', 'activo', '2026-12-07 22:52:48'),
(6, 6, 11, 'Daniela Flores Reyes', 'daniela.flores@diana.com', '5566778899', '$2y$10$1KR5Kr9knQUdE6gvQDzh5.V5nM0Nj9eSksvod3nRvkVKsfU/E0VzS', 'Gerente de recursos humanos', 'empleado', 'activo', '2026-12-07 22:52:48'),
(7, 4, 13, 'Pedro Navarro Gil', 'pedro.navarro@diana.com', '5577889900', '$2y$10$1KR5Kr9knQUdE6gvQDzh5.V5nM0Nj9eSksvod3nRvkVKsfU/E0VzS', 'Vendedor', 'empleado', 'pendiente', '2026-12-07 22:52:48');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas`
--

CREATE TABLE `ventas` (
  `id_venta` int(11) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `descuento` decimal(12,2) DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL,
  `fecha_venta` timestamp NULL DEFAULT current_timestamp(),
  `estado` enum('registrada','cancelada') DEFAULT 'registrada'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ventas`
--

INSERT INTO `ventas` (`id_venta`, `id_pedido`, `subtotal`, `descuento`, `total`, `fecha_venta`, `estado`) VALUES
(1, 1, 9267.00, 433.50, 8833.50, '2026-12-07 22:52:48', 'registrada'),
(2, 2, 1098.00, 0.00, 1098.00, '2026-12-07 22:52:48', 'registrada');

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_resumen_presupuestos`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_resumen_presupuestos` (
`id_presupuesto` int(11)
,`area` varchar(100)
,`periodo` varchar(30)
,`monto_asignado` decimal(12,2)
,`monto_gastado` decimal(12,2)
,`disponible` decimal(13,2)
,`estado` enum('pendiente','aprobado','rechazado')
);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `areas`
--
ALTER TABLE `areas`
  ADD PRIMARY KEY (`id_area`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `asistencias`
--
ALTER TABLE `asistencias`
  ADD PRIMARY KEY (`id_asistencia`),
  ADD UNIQUE KEY `id_empleado` (`id_empleado`,`fecha`,`turno`);

--
-- Indices de la tabla `capacitaciones`
--
ALTER TABLE `capacitaciones`
  ADD PRIMARY KEY (`id_capacitacion`),
  ADD KEY `id_creador` (`id_creador`);

--
-- Indices de la tabla `capacitacion_areas`
--
ALTER TABLE `capacitacion_areas`
  ADD PRIMARY KEY (`id_capacitacion`,`id_area`),
  ADD KEY `id_area` (`id_area`);

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id_cliente`),
  ADD UNIQUE KEY `correo` (`correo`);

--
-- Indices de la tabla `compras`
--
ALTER TABLE `compras`
  ADD PRIMARY KEY (`id_compra`),
  ADD KEY `id_proveedor` (`id_proveedor`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_director` (`id_director`),
  ADD KEY `fk_compras_area` (`id_area`);

--
-- Indices de la tabla `comunicados`
--
ALTER TABLE `comunicados`
  ADD PRIMARY KEY (`id_comunicado`),
  ADD KEY `id_area` (`id_area`),
  ADD KEY `id_emisor` (`id_emisor`);

--
-- Indices de la tabla `comunicado_areas`
--
ALTER TABLE `comunicado_areas`
  ADD PRIMARY KEY (`id_comunicado`,`id_area`),
  ADD KEY `id_area` (`id_area`);

--
-- Indices de la tabla `detalle_compras`
--
ALTER TABLE `detalle_compras`
  ADD PRIMARY KEY (`id_detalle`),
  ADD KEY `id_compra` (`id_compra`),
  ADD KEY `id_producto` (`id_producto`);

--
-- Indices de la tabla `detalle_informes_financieros`
--
ALTER TABLE `detalle_informes_financieros`
  ADD PRIMARY KEY (`id_detalle`),
  ADD KEY `id_informe` (`id_informe`),
  ADD KEY `id_pago` (`id_pago`),
  ADD KEY `id_venta` (`id_venta`);

--
-- Indices de la tabla `detalle_propuestas`
--
ALTER TABLE `detalle_propuestas`
  ADD PRIMARY KEY (`id_detalle`),
  ADD KEY `id_propuesta` (`id_propuesta`),
  ADD KEY `id_producto` (`id_producto`);

--
-- Indices de la tabla `devoluciones_clientes`
--
ALTER TABLE `devoluciones_clientes`
  ADD PRIMARY KEY (`id_devolucion`),
  ADD KEY `id_pedido` (`id_pedido`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_producto` (`id_producto`),
  ADD KEY `fk_dev_usuario` (`id_usuario_atiende`);

--
-- Indices de la tabla `empleados`
--
ALTER TABLE `empleados`
  ADD PRIMARY KEY (`id_empleado`),
  ADD UNIQUE KEY `numero_control` (`numero_control`),
  ADD UNIQUE KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_area` (`id_area`);

--
-- Indices de la tabla `informes_financieros`
--
ALTER TABLE `informes_financieros`
  ADD PRIMARY KEY (`id_informe`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `inventario_ubicacion`
--
ALTER TABLE `inventario_ubicacion`
  ADD PRIMARY KEY (`id_producto`,`id_ubicacion`),
  ADD KEY `id_ubicacion` (`id_ubicacion`);

--
-- Indices de la tabla `juntas`
--
ALTER TABLE `juntas`
  ADD PRIMARY KEY (`id_junta`),
  ADD KEY `id_creador` (`id_creador`);

--
-- Indices de la tabla `junta_areas`
--
ALTER TABLE `junta_areas`
  ADD PRIMARY KEY (`id_junta`,`id_area`),
  ADD KEY `id_area` (`id_area`);

--
-- Indices de la tabla `movimientos_inventario`
--
ALTER TABLE `movimientos_inventario`
  ADD PRIMARY KEY (`id_movimiento`),
  ADD KEY `id_producto` (`id_producto`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_detalle_compra` (`id_detalle_compra`),
  ADD KEY `fk_mov_ubic_origen` (`id_ubicacion_origen`),
  ADD KEY `fk_mov_ubic_destino` (`id_ubicacion_destino`);

--
-- Indices de la tabla `nominas`
--
ALTER TABLE `nominas`
  ADD PRIMARY KEY (`id_nomina`),
  ADD UNIQUE KEY `uq_nomina_empleado_periodo` (`id_empleado`,`periodo_inicio`,`periodo_fin`);

--
-- Indices de la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`id_pago`),
  ADD KEY `id_gasto` (`id_gasto`),
  ADD KEY `id_presupuesto` (`id_presupuesto`),
  ADD KEY `id_solicitante` (`id_solicitante`),
  ADD KEY `id_director` (`id_director`),
  ADD KEY `fk_pagos_area` (`id_area`);

--
-- Indices de la tabla `pagos_compras`
--
ALTER TABLE `pagos_compras`
  ADD PRIMARY KEY (`id_pago_compra`),
  ADD UNIQUE KEY `id_pago` (`id_pago`),
  ADD KEY `id_compra` (`id_compra`);

--
-- Indices de la tabla `pagos_nomina`
--
ALTER TABLE `pagos_nomina`
  ADD PRIMARY KEY (`id_pago_nomina`),
  ADD UNIQUE KEY `id_pago` (`id_pago`),
  ADD KEY `id_nomina` (`id_nomina`);

--
-- Indices de la tabla `pagos_servicios`
--
ALTER TABLE `pagos_servicios`
  ADD PRIMARY KEY (`id_servicio`),
  ADD UNIQUE KEY `id_pago` (`id_pago`);

--
-- Indices de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD PRIMARY KEY (`id_pedido`),
  ADD UNIQUE KEY `id_propuesta` (`id_propuesta`);

--
-- Indices de la tabla `presupuestos`
--
ALTER TABLE `presupuestos`
  ADD PRIMARY KEY (`id_presupuesto`),
  ADD UNIQUE KEY `uq_presupuesto_area_periodo` (`id_area_clave`,`periodo`),
  ADD KEY `id_area` (`id_area`),
  ADD KEY `id_director` (`id_director`);

--
-- Indices de la tabla `presupuesto_detalle`
--
ALTER TABLE `presupuesto_detalle`
  ADD PRIMARY KEY (`id_detalle`),
  ADD KEY `id_presupuesto` (`id_presupuesto`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id_producto`);

--
-- Indices de la tabla `propuestas_venta`
--
ALTER TABLE `propuestas_venta`
  ADD PRIMARY KEY (`id_propuesta`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_director` (`id_director`);

--
-- Indices de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  ADD PRIMARY KEY (`id_proveedor`);

--
-- Indices de la tabla `puestos`
--
ALTER TABLE `puestos`
  ADD PRIMARY KEY (`id_puesto`),
  ADD UNIQUE KEY `id_area` (`id_area`,`nombre`);

--
-- Indices de la tabla `quejas`
--
ALTER TABLE `quejas`
  ADD PRIMARY KEY (`id_queja`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `fk_queja_usuario` (`id_usuario_atiende`);

--
-- Indices de la tabla `reclamos_proveedores`
--
ALTER TABLE `reclamos_proveedores`
  ADD PRIMARY KEY (`id_reclamo`),
  ADD KEY `id_proveedor` (`id_proveedor`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `reportes_operativos`
--
ALTER TABLE `reportes_operativos`
  ADD PRIMARY KEY (`id_reporte`),
  ADD KEY `id_area` (`id_area`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `secuencias_reporte`
--
ALTER TABLE `secuencias_reporte`
  ADD PRIMARY KEY (`anio`);

--
-- Indices de la tabla `solicitudes_gastos`
--
ALTER TABLE `solicitudes_gastos`
  ADD PRIMARY KEY (`id_gasto`),
  ADD UNIQUE KEY `numero_reporte` (`numero_reporte`),
  ADD KEY `id_area` (`id_area`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_presupuesto` (`id_presupuesto`),
  ADD KEY `id_director` (`id_director`);

--
-- Indices de la tabla `solicitudes_presupuesto`
--
ALTER TABLE `solicitudes_presupuesto`
  ADD PRIMARY KEY (`id_solicitud`),
  ADD KEY `id_area` (`id_area`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_director` (`id_director`);

--
-- Indices de la tabla `ubicaciones`
--
ALTER TABLE `ubicaciones`
  ADD PRIMARY KEY (`id_ubicacion`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `correo` (`correo`),
  ADD KEY `id_area` (`id_area`),
  ADD KEY `fk_usuarios_puesto` (`id_puesto`);

--
-- Indices de la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD PRIMARY KEY (`id_venta`),
  ADD UNIQUE KEY `id_pedido` (`id_pedido`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `areas`
--
ALTER TABLE `areas`
  MODIFY `id_area` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `asistencias`
--
ALTER TABLE `asistencias`
  MODIFY `id_asistencia` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT de la tabla `capacitaciones`
--
ALTER TABLE `capacitaciones`
  MODIFY `id_capacitacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id_cliente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `compras`
--
ALTER TABLE `compras`
  MODIFY `id_compra` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `comunicados`
--
ALTER TABLE `comunicados`
  MODIFY `id_comunicado` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `detalle_compras`
--
ALTER TABLE `detalle_compras`
  MODIFY `id_detalle` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `detalle_informes_financieros`
--
ALTER TABLE `detalle_informes_financieros`
  MODIFY `id_detalle` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `detalle_propuestas`
--
ALTER TABLE `detalle_propuestas`
  MODIFY `id_detalle` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `devoluciones_clientes`
--
ALTER TABLE `devoluciones_clientes`
  MODIFY `id_devolucion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `empleados`
--
ALTER TABLE `empleados`
  MODIFY `id_empleado` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `informes_financieros`
--
ALTER TABLE `informes_financieros`
  MODIFY `id_informe` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `juntas`
--
ALTER TABLE `juntas`
  MODIFY `id_junta` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `movimientos_inventario`
--
ALTER TABLE `movimientos_inventario`
  MODIFY `id_movimiento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT de la tabla `nominas`
--
ALTER TABLE `nominas`
  MODIFY `id_nomina` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `pagos`
--
ALTER TABLE `pagos`
  MODIFY `id_pago` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `pagos_compras`
--
ALTER TABLE `pagos_compras`
  MODIFY `id_pago_compra` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `pagos_nomina`
--
ALTER TABLE `pagos_nomina`
  MODIFY `id_pago_nomina` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `pagos_servicios`
--
ALTER TABLE `pagos_servicios`
  MODIFY `id_servicio` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  MODIFY `id_pedido` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `presupuestos`
--
ALTER TABLE `presupuestos`
  MODIFY `id_presupuesto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `presupuesto_detalle`
--
ALTER TABLE `presupuesto_detalle`
  MODIFY `id_detalle` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id_producto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `propuestas_venta`
--
ALTER TABLE `propuestas_venta`
  MODIFY `id_propuesta` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  MODIFY `id_proveedor` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `puestos`
--
ALTER TABLE `puestos`
  MODIFY `id_puesto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de la tabla `quejas`
--
ALTER TABLE `quejas`
  MODIFY `id_queja` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `reclamos_proveedores`
--
ALTER TABLE `reclamos_proveedores`
  MODIFY `id_reclamo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `reportes_operativos`
--
ALTER TABLE `reportes_operativos`
  MODIFY `id_reporte` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `solicitudes_gastos`
--
ALTER TABLE `solicitudes_gastos`
  MODIFY `id_gasto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `solicitudes_presupuesto`
--
ALTER TABLE `solicitudes_presupuesto`
  MODIFY `id_solicitud` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `ubicaciones`
--
ALTER TABLE `ubicaciones`
  MODIFY `id_ubicacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id_venta` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

-- --------------------------------------------------------

--
-- Estructura para la vista `v_resumen_presupuestos`
--
DROP TABLE IF EXISTS `v_resumen_presupuestos`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_resumen_presupuestos`  AS SELECT `p`.`id_presupuesto` AS `id_presupuesto`, coalesce(`a`.`nombre`,'Presupuesto general') AS `area`, `p`.`periodo` AS `periodo`, `p`.`monto_asignado` AS `monto_asignado`, `p`.`monto_gastado` AS `monto_gastado`, `p`.`monto_asignado`- `p`.`monto_gastado` AS `disponible`, `p`.`estado` AS `estado` FROM (`presupuestos` `p` left join `areas` `a` on(`a`.`id_area` = `p`.`id_area`)) ;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `asistencias`
--
ALTER TABLE `asistencias`
  ADD CONSTRAINT `asistencias_ibfk_1` FOREIGN KEY (`id_empleado`) REFERENCES `empleados` (`id_empleado`);

--
-- Filtros para la tabla `capacitaciones`
--
ALTER TABLE `capacitaciones`
  ADD CONSTRAINT `capacitaciones_ibfk_1` FOREIGN KEY (`id_creador`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `capacitacion_areas`
--
ALTER TABLE `capacitacion_areas`
  ADD CONSTRAINT `capacitacion_areas_ibfk_1` FOREIGN KEY (`id_capacitacion`) REFERENCES `capacitaciones` (`id_capacitacion`),
  ADD CONSTRAINT `capacitacion_areas_ibfk_2` FOREIGN KEY (`id_area`) REFERENCES `areas` (`id_area`);

--
-- Filtros para la tabla `compras`
--
ALTER TABLE `compras`
  ADD CONSTRAINT `compras_ibfk_1` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`),
  ADD CONSTRAINT `compras_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `compras_ibfk_3` FOREIGN KEY (`id_director`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `fk_compras_area` FOREIGN KEY (`id_area`) REFERENCES `areas` (`id_area`);

--
-- Filtros para la tabla `comunicados`
--
ALTER TABLE `comunicados`
  ADD CONSTRAINT `comunicados_ibfk_1` FOREIGN KEY (`id_area`) REFERENCES `areas` (`id_area`),
  ADD CONSTRAINT `comunicados_ibfk_2` FOREIGN KEY (`id_emisor`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `comunicado_areas`
--
ALTER TABLE `comunicado_areas`
  ADD CONSTRAINT `comunicado_areas_ibfk_1` FOREIGN KEY (`id_comunicado`) REFERENCES `comunicados` (`id_comunicado`) ON DELETE CASCADE,
  ADD CONSTRAINT `comunicado_areas_ibfk_2` FOREIGN KEY (`id_area`) REFERENCES `areas` (`id_area`);

--
-- Filtros para la tabla `detalle_compras`
--
ALTER TABLE `detalle_compras`
  ADD CONSTRAINT `detalle_compras_ibfk_1` FOREIGN KEY (`id_compra`) REFERENCES `compras` (`id_compra`),
  ADD CONSTRAINT `detalle_compras_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`);

--
-- Filtros para la tabla `detalle_informes_financieros`
--
ALTER TABLE `detalle_informes_financieros`
  ADD CONSTRAINT `detalle_informes_financieros_ibfk_1` FOREIGN KEY (`id_informe`) REFERENCES `informes_financieros` (`id_informe`),
  ADD CONSTRAINT `detalle_informes_financieros_ibfk_2` FOREIGN KEY (`id_pago`) REFERENCES `pagos` (`id_pago`),
  ADD CONSTRAINT `detalle_informes_financieros_ibfk_3` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`);

--
-- Filtros para la tabla `detalle_propuestas`
--
ALTER TABLE `detalle_propuestas`
  ADD CONSTRAINT `detalle_propuestas_ibfk_1` FOREIGN KEY (`id_propuesta`) REFERENCES `propuestas_venta` (`id_propuesta`),
  ADD CONSTRAINT `detalle_propuestas_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`);

--
-- Filtros para la tabla `devoluciones_clientes`
--
ALTER TABLE `devoluciones_clientes`
  ADD CONSTRAINT `devoluciones_clientes_ibfk_1` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id_pedido`),
  ADD CONSTRAINT `devoluciones_clientes_ibfk_2` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`),
  ADD CONSTRAINT `devoluciones_clientes_ibfk_3` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`),
  ADD CONSTRAINT `fk_dev_usuario` FOREIGN KEY (`id_usuario_atiende`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `empleados`
--
ALTER TABLE `empleados`
  ADD CONSTRAINT `empleados_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `empleados_ibfk_2` FOREIGN KEY (`id_area`) REFERENCES `areas` (`id_area`);

--
-- Filtros para la tabla `informes_financieros`
--
ALTER TABLE `informes_financieros`
  ADD CONSTRAINT `informes_financieros_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `inventario_ubicacion`
--
ALTER TABLE `inventario_ubicacion`
  ADD CONSTRAINT `inventario_ubicacion_ibfk_1` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`),
  ADD CONSTRAINT `inventario_ubicacion_ibfk_2` FOREIGN KEY (`id_ubicacion`) REFERENCES `ubicaciones` (`id_ubicacion`);

--
-- Filtros para la tabla `juntas`
--
ALTER TABLE `juntas`
  ADD CONSTRAINT `juntas_ibfk_1` FOREIGN KEY (`id_creador`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `junta_areas`
--
ALTER TABLE `junta_areas`
  ADD CONSTRAINT `junta_areas_ibfk_1` FOREIGN KEY (`id_junta`) REFERENCES `juntas` (`id_junta`),
  ADD CONSTRAINT `junta_areas_ibfk_2` FOREIGN KEY (`id_area`) REFERENCES `areas` (`id_area`);

--
-- Filtros para la tabla `movimientos_inventario`
--
ALTER TABLE `movimientos_inventario`
  ADD CONSTRAINT `fk_mov_ubic_destino` FOREIGN KEY (`id_ubicacion_destino`) REFERENCES `ubicaciones` (`id_ubicacion`),
  ADD CONSTRAINT `fk_mov_ubic_origen` FOREIGN KEY (`id_ubicacion_origen`) REFERENCES `ubicaciones` (`id_ubicacion`),
  ADD CONSTRAINT `movimientos_inventario_ibfk_1` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`),
  ADD CONSTRAINT `movimientos_inventario_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `movimientos_inventario_ibfk_3` FOREIGN KEY (`id_detalle_compra`) REFERENCES `detalle_compras` (`id_detalle`);

--
-- Filtros para la tabla `nominas`
--
ALTER TABLE `nominas`
  ADD CONSTRAINT `nominas_ibfk_1` FOREIGN KEY (`id_empleado`) REFERENCES `empleados` (`id_empleado`);

--
-- Filtros para la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD CONSTRAINT `fk_pagos_area` FOREIGN KEY (`id_area`) REFERENCES `areas` (`id_area`),
  ADD CONSTRAINT `pagos_ibfk_1` FOREIGN KEY (`id_gasto`) REFERENCES `solicitudes_gastos` (`id_gasto`),
  ADD CONSTRAINT `pagos_ibfk_2` FOREIGN KEY (`id_presupuesto`) REFERENCES `presupuestos` (`id_presupuesto`),
  ADD CONSTRAINT `pagos_ibfk_3` FOREIGN KEY (`id_solicitante`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `pagos_ibfk_4` FOREIGN KEY (`id_director`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `pagos_compras`
--
ALTER TABLE `pagos_compras`
  ADD CONSTRAINT `pagos_compras_ibfk_1` FOREIGN KEY (`id_pago`) REFERENCES `pagos` (`id_pago`),
  ADD CONSTRAINT `pagos_compras_ibfk_2` FOREIGN KEY (`id_compra`) REFERENCES `compras` (`id_compra`);

--
-- Filtros para la tabla `pagos_nomina`
--
ALTER TABLE `pagos_nomina`
  ADD CONSTRAINT `pagos_nomina_ibfk_1` FOREIGN KEY (`id_pago`) REFERENCES `pagos` (`id_pago`),
  ADD CONSTRAINT `pagos_nomina_ibfk_2` FOREIGN KEY (`id_nomina`) REFERENCES `nominas` (`id_nomina`);

--
-- Filtros para la tabla `pagos_servicios`
--
ALTER TABLE `pagos_servicios`
  ADD CONSTRAINT `pagos_servicios_ibfk_1` FOREIGN KEY (`id_pago`) REFERENCES `pagos` (`id_pago`);

--
-- Filtros para la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD CONSTRAINT `pedidos_ibfk_1` FOREIGN KEY (`id_propuesta`) REFERENCES `propuestas_venta` (`id_propuesta`);

--
-- Filtros para la tabla `presupuestos`
--
ALTER TABLE `presupuestos`
  ADD CONSTRAINT `presupuestos_ibfk_1` FOREIGN KEY (`id_area`) REFERENCES `areas` (`id_area`),
  ADD CONSTRAINT `presupuestos_ibfk_2` FOREIGN KEY (`id_director`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `presupuesto_detalle`
--
ALTER TABLE `presupuesto_detalle`
  ADD CONSTRAINT `presupuesto_detalle_ibfk_1` FOREIGN KEY (`id_presupuesto`) REFERENCES `presupuestos` (`id_presupuesto`) ON DELETE CASCADE;

--
-- Filtros para la tabla `propuestas_venta`
--
ALTER TABLE `propuestas_venta`
  ADD CONSTRAINT `propuestas_venta_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`),
  ADD CONSTRAINT `propuestas_venta_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `propuestas_venta_ibfk_3` FOREIGN KEY (`id_director`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `puestos`
--
ALTER TABLE `puestos`
  ADD CONSTRAINT `puestos_ibfk_1` FOREIGN KEY (`id_area`) REFERENCES `areas` (`id_area`);

--
-- Filtros para la tabla `quejas`
--
ALTER TABLE `quejas`
  ADD CONSTRAINT `fk_queja_usuario` FOREIGN KEY (`id_usuario_atiende`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `quejas_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`);

--
-- Filtros para la tabla `reclamos_proveedores`
--
ALTER TABLE `reclamos_proveedores`
  ADD CONSTRAINT `reclamos_proveedores_ibfk_1` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`),
  ADD CONSTRAINT `reclamos_proveedores_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `reportes_operativos`
--
ALTER TABLE `reportes_operativos`
  ADD CONSTRAINT `reportes_operativos_ibfk_1` FOREIGN KEY (`id_area`) REFERENCES `areas` (`id_area`),
  ADD CONSTRAINT `reportes_operativos_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `solicitudes_gastos`
--
ALTER TABLE `solicitudes_gastos`
  ADD CONSTRAINT `solicitudes_gastos_ibfk_1` FOREIGN KEY (`id_area`) REFERENCES `areas` (`id_area`),
  ADD CONSTRAINT `solicitudes_gastos_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `solicitudes_gastos_ibfk_3` FOREIGN KEY (`id_presupuesto`) REFERENCES `presupuestos` (`id_presupuesto`),
  ADD CONSTRAINT `solicitudes_gastos_ibfk_4` FOREIGN KEY (`id_director`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `solicitudes_presupuesto`
--
ALTER TABLE `solicitudes_presupuesto`
  ADD CONSTRAINT `solicitudes_presupuesto_ibfk_1` FOREIGN KEY (`id_area`) REFERENCES `areas` (`id_area`),
  ADD CONSTRAINT `solicitudes_presupuesto_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `solicitudes_presupuesto_ibfk_3` FOREIGN KEY (`id_director`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuarios_puesto` FOREIGN KEY (`id_puesto`) REFERENCES `puestos` (`id_puesto`),
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`id_area`) REFERENCES `areas` (`id_area`);

--
-- Filtros para la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD CONSTRAINT `ventas_ibfk_1` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id_pedido`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
