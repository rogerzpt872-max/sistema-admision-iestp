-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 30-07-2026 a las 10:47:05
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `bd_admision_iestp`
--

-- =============================================================
-- SISTEMA DE ADMISIÓN IESTP HUANCANÉ - BASE DE DATOS V9.6 COMPLETA
-- Importación única para phpMyAdmin / MariaDB 10.4+ / MySQL 8+
-- ADVERTENCIA: elimina y vuelve a crear bd_admision_iestp.
-- Realice una copia de seguridad si necesita conservar datos anteriores.
-- =============================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP DATABASE IF EXISTS `bd_admision_iestp`;
CREATE DATABASE `bd_admision_iestp`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `bd_admision_iestp`;
SET FOREIGN_KEY_CHECKS = 1;


-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria`
--

CREATE TABLE `auditoria` (
  `id_auditoria` bigint(20) UNSIGNED NOT NULL,
  `id_usuario` int(10) UNSIGNED DEFAULT NULL,
  `usuario` varchar(50) DEFAULT NULL,
  `modulo` varchar(100) NOT NULL,
  `accion` varchar(100) NOT NULL,
  `detalle` text DEFAULT NULL,
  `direccion_ip` varchar(45) DEFAULT NULL,
  `navegador` varchar(255) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `carreras`
--

CREATE TABLE `carreras` (
  `id_carrera` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(10) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `color_carnet` char(7) NOT NULL DEFAULT '#0D6EFD',
  `vacantes` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `estado` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `carreras`
--

INSERT INTO `carreras` (`id_carrera`, `codigo`, `nombre`, `descripcion`, `color_carnet`, `vacantes`, `estado`, `fecha_registro`, `fecha_actualizacion`) VALUES
(1, 'ENF', 'Enfermería Técnica', 'Programa de estudios de Enfermería Técnica.', '#1EE3F1', 40, 1, '2026-07-20 20:35:31', '2026-07-30 08:37:27'),
(2, 'APSTI', 'Arquitectura de Plataformas y Servicios de Tecnologías de Información', 'Programa de estudios relacionado con sistemas, redes y desarrollo de software.', '#0D6EFD', 40, 1, '2026-07-20 20:35:31', '2026-07-20 20:35:31'),
(3, 'MPI', 'Mecánica de Producción Industrial', 'Programa de estudios de Mecánica de Producción Industrial.', '#B3BAC2', 35, 1, '2026-07-20 20:35:31', '2026-07-30 08:37:52'),
(4, 'AGRO', 'Producción Agropecuaria', 'Programa de estudios de Producción Agropecuaria.', '#6B8E23', 35, 1, '2026-07-20 20:35:31', '2026-07-30 08:36:12');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `carrusel_login`
--

CREATE TABLE `carrusel_login` (
  `id_carrusel` int(10) UNSIGNED NOT NULL,
  `id_carrera` int(10) UNSIGNED NOT NULL,
  `titulo` varchar(180) DEFAULT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `imagen` varchar(255) NOT NULL,
  `orden` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `carrusel_login`
--

INSERT INTO `carrusel_login` (`id_carrusel`, `id_carrera`, `titulo`, `descripcion`, `imagen`, `orden`, `activo`, `creado_en`, `actualizado_en`) VALUES
(1, 4, NULL, NULL, 'uploads/carrusel/carrera_4_20260720232522_b15072.jpg', 1, 1, '2026-07-20 23:25:22', NULL),
(2, 2, NULL, NULL, 'uploads/carrusel/carrera_2_20260720232522_afd57e.jpg', 2, 1, '2026-07-20 23:25:22', '2026-07-21 23:34:44'),
(3, 1, NULL, NULL, 'uploads/carrusel/carrera_1_20260720232522_675d42.jpg', 3, 1, '2026-07-20 23:25:22', '2026-07-21 23:34:44'),
(4, 3, NULL, NULL, 'uploads/carrusel/carrera_3_20260720232522_1c9a9f.jpg', 4, 1, '2026-07-20 23:25:22', '2026-07-21 23:34:44');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cierres_caja`
--

CREATE TABLE `cierres_caja` (
  `id_cierre` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `hora_apertura` time DEFAULT NULL,
  `hora_cierre` time DEFAULT NULL,
  `monto_inicial` decimal(10,2) DEFAULT 0.00,
  `ingresos` decimal(10,2) DEFAULT 0.00,
  `egresos` decimal(10,2) DEFAULT 0.00,
  `monto_final` decimal(10,2) DEFAULT 0.00,
  `diferencia` decimal(10,2) DEFAULT 0.00,
  `observacion` text DEFAULT NULL,
  `id_usuario` int(10) UNSIGNED DEFAULT NULL,
  `estado` enum('ABIERTO','CERRADO') DEFAULT 'ABIERTO',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion`
--

CREATE TABLE `configuracion` (
  `id_configuracion` int(10) UNSIGNED NOT NULL,
  `nombre_institucion` varchar(200) NOT NULL,
  `nombre_sistema` varchar(200) NOT NULL,
  `lema_institucional` varchar(255) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `correo` varchar(150) DEFAULT NULL,
  `pagina_web` varchar(255) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `fondo_login` varchar(255) DEFAULT NULL,
  `nombre_director` varchar(150) DEFAULT NULL,
  `firma_director` varchar(255) DEFAULT NULL,
  `presidente_admision` varchar(150) DEFAULT NULL,
  `secretario_academico` varchar(150) DEFAULT NULL,
  `periodo_admision` varchar(20) DEFAULT NULL,
  `fecha_examen` date DEFAULT NULL,
  `hora_examen` time DEFAULT NULL,
  `estado_proceso` enum('ABIERTO','CERRADO','FINALIZADO') NOT NULL DEFAULT 'ABIERTO',
  `puntaje_aprobatorio` decimal(5,2) NOT NULL DEFAULT 55.00,
  `puntaje_maximo` decimal(5,2) NOT NULL DEFAULT 100.00,
  `criterio_desempate` varchar(255) DEFAULT NULL,
  `estado_automatico_examen` tinyint(1) NOT NULL DEFAULT 1,
  `vacantes_defecto` smallint(5) UNSIGNED NOT NULL DEFAULT 40,
  `texto_reverso_carnet` text DEFAULT NULL,
  `pie_reportes` varchar(500) DEFAULT NULL,
  `texto_legal` text DEFAULT NULL,
  `color_principal` char(7) NOT NULL DEFAULT '#0C56F5',
  `color_secundario` char(7) NOT NULL DEFAULT '#7C2CFF',
  `color_menu` char(7) NOT NULL DEFAULT '#0D6EFD',
  `moneda` varchar(10) NOT NULL DEFAULT 'S/',
  `monto_admision` decimal(10,2) NOT NULL DEFAULT 0.00,
  `serie_recibo` varchar(20) NOT NULL DEFAULT 'ADM',
  `correlativo_inicial` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `responsable_caja` varchar(150) DEFAULT NULL,
  `texto_comprobante` varchar(500) DEFAULT NULL,
  `permitir_pago_duplicado` tinyint(1) NOT NULL DEFAULT 0,
  `mostrar_firma_recibo` tinyint(1) NOT NULL DEFAULT 1,
  `publicar_resultados` tinyint(1) NOT NULL DEFAULT 0,
  `mostrar_ranking_general` tinyint(1) NOT NULL DEFAULT 1,
  `ranking_por_carrera` tinyint(1) NOT NULL DEFAULT 1,
  `registros_pdf` tinyint(3) UNSIGNED NOT NULL DEFAULT 25,
  `orientacion_reportes` varchar(20) NOT NULL DEFAULT 'VERTICAL',
  `auditoria_activa` tinyint(1) NOT NULL DEFAULT 1,
  `mostrar_ultimo_acceso` tinyint(1) NOT NULL DEFAULT 1,
  `duracion_sesion` smallint(5) UNSIGNED NOT NULL DEFAULT 30,
  `intentos_login` tinyint(3) UNSIGNED NOT NULL DEFAULT 5,
  `minutos_bloqueo` smallint(5) UNSIGNED NOT NULL DEFAULT 15,
  `dias_cambio_clave` smallint(5) UNSIGNED NOT NULL DEFAULT 90,
  `correo_notificaciones` varchar(150) DEFAULT NULL,
  `alerta_sin_pago` tinyint(1) NOT NULL DEFAULT 1,
  `alerta_sin_examen` tinyint(1) NOT NULL DEFAULT 1,
  `alerta_vacantes_completas` tinyint(1) NOT NULL DEFAULT 1,
  `alerta_proceso_cierre` tinyint(1) NOT NULL DEFAULT 1,
  `modo_mantenimiento` tinyint(1) NOT NULL DEFAULT 0,
  `mensaje_mantenimiento` varchar(500) DEFAULT NULL,
  `registro_postulantes_activo` tinyint(1) NOT NULL DEFAULT 1,
  `impresion_carnet_activa` tinyint(1) NOT NULL DEFAULT 1,
  `consulta_publica_activa` tinyint(1) NOT NULL DEFAULT 1,
  `prefijo_postulante` varchar(20) NOT NULL DEFAULT 'ADM',
  `texto_bienvenida` varchar(255) DEFAULT NULL,
  `subtexto_bienvenida` varchar(500) DEFAULT NULL,
  `frase_login` varchar(500) DEFAULT NULL,
  `autor_frase_login` varchar(150) DEFAULT NULL,
  `correo_admision` varchar(150) DEFAULT NULL,
  `facebook_url` varchar(500) DEFAULT NULL,
  `instagram_url` varchar(500) DEFAULT NULL,
  `youtube_url` varchar(500) DEFAULT NULL,
  `tiktok_url` varchar(500) DEFAULT NULL,
  `whatsapp_url` varchar(500) DEFAULT NULL,
  `google_maps_url` varchar(500) DEFAULT NULL,
  `prospecto_url` varchar(500) DEFAULT NULL,
  `cronograma_url` varchar(500) DEFAULT NULL,
  `resultados_url` varchar(500) DEFAULT NULL,
  `mesa_partes_url` varchar(500) DEFAULT NULL,
  `opacidad_fondo_login` decimal(3,2) NOT NULL DEFAULT 0.74,
  `intervalo_carrusel` int(10) UNSIGNED NOT NULL DEFAULT 5000,
  `mostrar_enlaces_login` tinyint(1) NOT NULL DEFAULT 1,
  `mostrar_carrusel_login` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `configuracion`
--

INSERT INTO `configuracion` (`id_configuracion`, `nombre_institucion`, `nombre_sistema`, `lema_institucional`, `direccion`, `telefono`, `correo`, `pagina_web`, `logo`, `fondo_login`, `nombre_director`, `firma_director`, `presidente_admision`, `secretario_academico`, `periodo_admision`, `fecha_examen`, `hora_examen`, `estado_proceso`, `puntaje_aprobatorio`, `puntaje_maximo`, `criterio_desempate`, `estado_automatico_examen`, `vacantes_defecto`, `texto_reverso_carnet`, `pie_reportes`, `texto_legal`, `color_principal`, `color_secundario`, `color_menu`, `moneda`, `monto_admision`, `serie_recibo`, `correlativo_inicial`, `responsable_caja`, `texto_comprobante`, `permitir_pago_duplicado`, `mostrar_firma_recibo`, `publicar_resultados`, `mostrar_ranking_general`, `ranking_por_carrera`, `registros_pdf`, `orientacion_reportes`, `auditoria_activa`, `mostrar_ultimo_acceso`, `duracion_sesion`, `intentos_login`, `minutos_bloqueo`, `dias_cambio_clave`, `correo_notificaciones`, `alerta_sin_pago`, `alerta_sin_examen`, `alerta_vacantes_completas`, `alerta_proceso_cierre`, `modo_mantenimiento`, `mensaje_mantenimiento`, `registro_postulantes_activo`, `impresion_carnet_activa`, `consulta_publica_activa`, `prefijo_postulante`, `texto_bienvenida`, `subtexto_bienvenida`, `frase_login`, `autor_frase_login`, `correo_admision`, `facebook_url`, `instagram_url`, `youtube_url`, `tiktok_url`, `whatsapp_url`, `google_maps_url`, `prospecto_url`, `cronograma_url`, `resultados_url`, `mesa_partes_url`, `opacidad_fondo_login`, `intervalo_carrusel`, `mostrar_enlaces_login`, `mostrar_carrusel_login`, `fecha_registro`, `fecha_actualizacion`) VALUES
(1, 'IESTP Huancané', 'Sistema de Gestión de Admisión', 'Formando profesionales para el futuro', 'Huancané - Puno - Perú', NULL, 'admision@iestphuancane.edu.pe', 'https://www.iestphuancane.edu.pe', 'assets/img/logo.png', 'assets/img/fondo_login.jpg', 'Director General', NULL, NULL, NULL, '2026', NULL, NULL, 'ABIERTO', 55.00, 100.00, 'APELLIDOS', 1, 40, 'Documento personal e intransferible. Su uso está sujeto a las disposiciones del proceso de admisión.', 'Documento generado automáticamente por el Sistema de Gestión de Admisión.', NULL, '#0c56f5', '#7c2cff', '#0d6efd', 'PEN', 0.00, 'ADM', 1, NULL, 'Pago correspondiente al derecho de admisión.', 0, 1, 0, 1, 1, 25, 'VERTICAL', 1, 1, 30, 5, 2, 90, NULL, 1, 1, 1, 1, 0, 'El sistema se encuentra temporalmente en mantenimiento.', 1, 1, 1, 'ADM', 'Bienvenido al Sistema de Admisión', 'Ingrese sus credenciales para acceder.', 'La educación es el arma más poderosa que puedes usar para cambiar el mundo.', 'Nelson Mandela', 'admision@iestphuancane.edu.pe', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.75, 5000, 1, 1, '2026-07-20 20:35:31', '2026-07-21 05:09:56');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examenes`
--

CREATE TABLE `examenes` (
  `id_examen` int(10) UNSIGNED NOT NULL,
  `id_postulante` int(10) UNSIGNED NOT NULL,
  `puntaje` decimal(5,2) NOT NULL DEFAULT 0.00,
  `resultado` enum('APROBADO','DESAPROBADO','PENDIENTE') NOT NULL DEFAULT 'PENDIENTE',
  `fecha_examen` date NOT NULL,
  `observaciones` varchar(1000) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `examenes`
--

INSERT INTO `examenes` (`id_examen`, `id_postulante`, `puntaje`, `resultado`, `fecha_examen`, `observaciones`, `fecha_registro`, `fecha_actualizacion`) VALUES
(1, 1, 90.00, 'APROBADO', '2026-07-17', '', '2026-07-21 04:51:58', '2026-07-21 04:51:58');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos`
--

CREATE TABLE `pagos` (
  `id_pago` int(10) UNSIGNED NOT NULL,
  `id_postulante` int(10) UNSIGNED NOT NULL,
  `id_usuario` int(10) UNSIGNED DEFAULT NULL,
  `codigo_recibo` varchar(40) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `metodo_pago` enum('EFECTIVO','TRANSFERENCIA','DEPOSITO','YAPE','PLIN') NOT NULL,
  `numero_operacion` varchar(100) DEFAULT NULL,
  `observacion` varchar(500) DEFAULT NULL,
  `estado` enum('PAGADO','ANULADO') NOT NULL DEFAULT 'PAGADO',
  `fecha_pago` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pagos`
--

INSERT INTO `pagos` (`id_pago`, `id_postulante`, `id_usuario`, `codigo_recibo`, `monto`, `metodo_pago`, `numero_operacion`, `observacion`, `estado`, `fecha_pago`, `fecha_actualizacion`) VALUES
(1, 1, 1, 'REC-2026-A2ECD61A', 100.00, 'EFECTIVO', '00001', NULL, 'PAGADO', '2026-07-21 04:57:04', '2026-07-21 04:57:04');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `permisos`
--

CREATE TABLE `permisos` (
  `id_permiso` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(80) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `permisos`
--

INSERT INTO `permisos` (`id_permiso`, `codigo`, `nombre`, `descripcion`) VALUES
(1, 'dashboard.ver', 'Ver dashboard', 'Permite abrir el panel principal.'),
(2, 'usuarios.ver', 'Ver usuarios', 'Permite listar usuarios.'),
(3, 'usuarios.crear', 'Crear usuarios', 'Permite registrar usuarios.'),
(4, 'usuarios.editar', 'Editar usuarios', 'Permite modificar usuarios.'),
(5, 'usuarios.eliminar', 'Eliminar usuarios', 'Permite eliminar usuarios.'),
(6, 'carreras.ver', 'Ver carreras', 'Permite listar carreras.'),
(7, 'carreras.crear', 'Crear carreras', 'Permite registrar carreras.'),
(8, 'carreras.editar', 'Editar carreras', 'Permite modificar carreras.'),
(9, 'carreras.eliminar', 'Eliminar carreras', 'Permite eliminar carreras.'),
(10, 'postulantes.ver', 'Ver postulantes', 'Permite listar postulantes.'),
(11, 'postulantes.buscar', 'Buscar postulantes', 'Permite buscar postulantes.'),
(12, 'postulantes.crear', 'Crear postulantes', 'Permite registrar postulantes.'),
(13, 'postulantes.editar', 'Editar postulantes', 'Permite modificar postulantes.'),
(14, 'postulantes.eliminar', 'Eliminar postulantes', 'Permite eliminar postulantes.'),
(15, 'postulantes.carnet', 'Generar carnet', 'Permite generar e imprimir carnets.'),
(16, 'carnets.ver', 'Ver carnets', 'Permite consultar carnets.'),
(17, 'resultados.ver', 'Ver resultados', 'Permite listar resultados.'),
(18, 'resultados.crear', 'Crear resultados', 'Permite registrar resultados.'),
(19, 'resultados.editar', 'Editar resultados', 'Permite modificar resultados.'),
(20, 'resultados.eliminar', 'Eliminar resultados', 'Permite eliminar resultados.'),
(21, 'consultas.nota', 'Consultar notas', 'Permite consultar notas por DNI.'),
(22, 'pagos.ver', 'Ver pagos', 'Permite consultar pagos.'),
(23, 'pagos.crear', 'Registrar pagos', 'Permite registrar pagos.'),
(24, 'pagos.anular', 'Anular pagos', 'Permite anular pagos.'),
(25, 'reportes.ver', 'Ver reportes', 'Permite abrir el centro de reportes.'),
(26, 'reportes.postulantes_pdf', 'PDF de postulantes', 'Permite generar el PDF de postulantes.'),
(27, 'reportes.postulantes_excel', 'Excel de postulantes', 'Permite generar el Excel de postulantes.'),
(28, 'reportes.resultados_pdf', 'PDF de resultados', 'Permite generar el PDF de resultados.'),
(29, 'reportes.resultados_excel', 'Excel de resultados', 'Permite generar el Excel de resultados.'),
(30, 'reportes.carreras_pdf', 'PDF de carreras', 'Permite generar el PDF de carreras.'),
(31, 'reportes.carreras_excel', 'Excel de carreras', 'Permite generar el Excel de carreras.'),
(32, 'auditoria.ver', 'Ver auditoría', 'Permite consultar el historial del sistema.'),
(33, 'configuracion.editar', 'Editar configuración', 'Permite modificar los datos institucionales.'),
(34, 'caja.cerrar', 'Cerrar caja', 'Permite registrar y consultar el cierre diario de caja.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `personas_demo`
--

CREATE TABLE `personas_demo` (
  `dni` char(8) NOT NULL,
  `apellido_paterno` varchar(80) NOT NULL,
  `apellido_materno` varchar(80) NOT NULL,
  `nombres` varchar(150) NOT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `sexo` enum('M','F') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `personas_demo`
--

INSERT INTO `personas_demo` (`dni`, `apellido_paterno`, `apellido_materno`, `nombres`, `fecha_nacimiento`, `sexo`) VALUES
('72547895', 'CONDORI', 'FLORES', 'MARÍA ELENA', '2003-09-21', 'F'),
('74256381', 'QUISPE', 'MAMANI', 'JUAN CARLOS', '2004-05-12', 'M'),
('74859632', 'MAMANI', 'HUANCA', 'LUIS ALBERTO', '2005-02-10', 'M');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `postulantes`
--

CREATE TABLE `postulantes` (
  `id_postulante` int(10) UNSIGNED NOT NULL,
  `codigo_postulante` varchar(30) DEFAULT NULL,
  `dni` char(8) NOT NULL,
  `apellido_paterno` varchar(80) NOT NULL,
  `apellido_materno` varchar(80) NOT NULL,
  `nombres` varchar(150) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `sexo` enum('M','F') NOT NULL,
  `correo` varchar(150) DEFAULT NULL,
  `celular` char(9) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `id_carrera` int(10) UNSIGNED NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `firma` varchar(255) DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT 1,
  `estado_postulacion` enum('REGISTRADO','EVALUADO','ADMITIDO','NO ADMITIDO') NOT NULL DEFAULT 'REGISTRADO',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `postulantes`
--

INSERT INTO `postulantes` (`id_postulante`, `codigo_postulante`, `dni`, `apellido_paterno`, `apellido_materno`, `nombres`, `fecha_nacimiento`, `sexo`, `correo`, `celular`, `direccion`, `id_carrera`, `foto`, `firma`, `estado`, `estado_postulacion`, `fecha_registro`, `fecha_actualizacion`) VALUES
(1, 'ADM-2026-000001', '71115811', 'ZAPATA', 'MAMANIN', 'JAIME ROGER', '2001-05-22', 'M', 'jaime19mamani@gmail.com', '782115126', 'HUANCANE', 2, '71115811.jpg', NULL, 1, 'ADMITIDO', '2026-07-20 21:00:25', '2026-07-30 08:40:27');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id_rol` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(30) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id_rol`, `nombre`, `descripcion`, `estado`, `fecha_registro`) VALUES
(1, 'Administrador', 'Acceso total a todos los módulos y configuraciones.', 1, '2026-07-20 20:35:31'),
(2, 'Docente', 'Gestiona resultados, notas y consultas académicas.', 1, '2026-07-20 20:35:31'),
(3, 'Usuario', 'Acceso personal de consulta para el postulante.', 1, '2026-07-20 20:35:31'),
(4, 'Docente de Admisión', 'Rol operativo amplio para postulantes, pagos, resultados, carnets y reportes, sin administración sensible.', 1, '2026-07-21 12:32:53'),
(5, 'Secretaría', 'Gestiona postulantes, carnets y reportes operativos.', 1, '2026-07-21 13:44:30'),
(6, 'Caja', 'Gestiona pagos, recibos y consulta de postulantes.', 1, '2026-07-21 13:44:30'),
(7, 'Director', 'Consulta estadísticas, reportes, pagos y auditoría.', 1, '2026-07-21 13:44:30'),
(8, 'Consulta', 'Acceso institucional de solo lectura.', 1, '2026-07-21 13:44:30');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rol_permisos`
--

CREATE TABLE `rol_permisos` (
  `id_rol` int(10) UNSIGNED NOT NULL,
  `id_permiso` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `rol_permisos`
--

INSERT INTO `rol_permisos` (`id_rol`, `id_permiso`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(1, 6),
(1, 7),
(1, 8),
(1, 9),
(1, 10),
(1, 11),
(1, 12),
(1, 13),
(1, 14),
(1, 15),
(1, 16),
(1, 17),
(1, 18),
(1, 19),
(1, 20),
(1, 21),
(1, 22),
(1, 23),
(1, 24),
(1, 25),
(1, 26),
(1, 27),
(1, 28),
(1, 29),
(1, 30),
(1, 31),
(1, 32),
(1, 33),
(2, 1),
(2, 6),
(2, 10),
(2, 11),
(2, 17),
(2, 18),
(2, 19),
(2, 21),
(2, 25),
(2, 28),
(2, 29),
(3, 1),
(3, 10),
(3, 11),
(3, 16),
(3, 17),
(3, 21),
(4, 1),
(4, 6),
(4, 10),
(4, 11),
(4, 12),
(4, 13),
(4, 15),
(4, 16),
(4, 17),
(4, 18),
(4, 19),
(4, 21),
(4, 22),
(4, 23),
(4, 25),
(4, 26),
(4, 27),
(4, 28),
(4, 29),
(4, 30),
(4, 31),
(5, 1),
(5, 6),
(5, 10),
(5, 11),
(5, 12),
(5, 13),
(5, 15),
(5, 16),
(5, 21),
(5, 25),
(5, 26),
(5, 27),
(5, 30),
(5, 31),
(6, 1),
(6, 10),
(6, 11),
(6, 22),
(6, 23),
(7, 1),
(7, 6),
(7, 10),
(7, 11),
(7, 16),
(7, 17),
(7, 21),
(7, 22),
(7, 25),
(7, 26),
(7, 27),
(7, 28),
(7, 29),
(7, 30),
(7, 31),
(7, 32),
(8, 1),
(8, 6),
(8, 10),
(8, 11),
(8, 16),
(8, 17),
(8, 21),
(8, 25),
(1, 34),
(6, 34),
(7, 34);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(10) UNSIGNED NOT NULL,
  `id_rol` int(10) UNSIGNED NOT NULL,
  `id_postulante` int(10) UNSIGNED DEFAULT NULL,
  `nombre_completo` varchar(150) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `correo` varchar(150) DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT 1,
  `intentos_fallidos` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `bloqueado_hasta` datetime DEFAULT NULL,
  `ultimo_acceso` datetime DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `id_rol`, `id_postulante`, `nombre_completo`, `usuario`, `password`, `correo`, `estado`, `intentos_fallidos`, `bloqueado_hasta`, `ultimo_acceso`, `fecha_registro`, `fecha_actualizacion`) VALUES
(1, 1, NULL, 'Administrador General', 'admin', '$2y$12$Pul2Q.HXuvlAsvyElP0nfefx1rlX4brI160yKgAHr6czDigO6YEzK', 'admin@iestphuancane.edu.pe', 1, 0, NULL, '2026-07-30 03:36:34', '2026-07-20 20:35:31', '2026-07-30 08:36:34'),
(2, 2, NULL, 'Docente de Admisión 1', 'docente1', '$2y$12$36xlwe8STpJvmnoDd/x0RepvubV6ZjXDL9NSnzPNMQHvdx.BKy6Ye', 'docente1@iestphuancane.edu.pe', 1, 0, NULL, NULL, '2026-07-20 20:35:31', '2026-07-20 20:35:31'),
(3, 3, NULL, 'Docente de Admisión 2', 'docente2', '$2y$12$36xlwe8STpJvmnoDd/x0RepvubV6ZjXDL9NSnzPNMQHvdx.BKy6Ye', 'docente2@iestphuancane.edu.pe', 1, 0, NULL, NULL, '2026-07-20 20:35:31', '2026-07-21 14:19:11'),
(4, 3, NULL, 'Usuario de Consulta', 'usuario', '$2y$10$3WanJ550G5FIcirUwZxVoOEu1KGiUfPukUH2MuM.rElGFPgRw7qMC', 'usuario@iestphuancane.edu.pe', 1, 0, NULL, NULL, '2026-07-20 20:35:31', '2026-07-21 14:19:57'),
(5, 4, NULL, 'ANGELICA', 'angelica', '$2y$10$xR2DrpKQowKBNL7DD9aCKui0rTV5ixKTU.LkL2DsPTZuQLTRkAnvm', 'angelica@gmail.com', 1, 0, NULL, NULL, '2026-07-21 14:15:50', '2026-07-21 14:15:50');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `auditoria`
--
ALTER TABLE `auditoria`
  ADD PRIMARY KEY (`id_auditoria`),
  ADD KEY `idx_auditoria_usuario_fecha` (`id_usuario`,`fecha`),
  ADD KEY `idx_auditoria_modulo_fecha` (`modulo`,`fecha`),
  ADD KEY `idx_auditoria_accion` (`accion`);

--
-- Indices de la tabla `carreras`
--
ALTER TABLE `carreras`
  ADD PRIMARY KEY (`id_carrera`),
  ADD UNIQUE KEY `uq_carreras_codigo` (`codigo`),
  ADD UNIQUE KEY `uq_carreras_nombre` (`nombre`),
  ADD KEY `idx_carreras_estado_nombre` (`estado`,`nombre`);

--
-- Indices de la tabla `carrusel_login`
--
ALTER TABLE `carrusel_login`
  ADD PRIMARY KEY (`id_carrusel`),
  ADD KEY `idx_carrusel_activo_orden` (`activo`,`orden`),
  ADD KEY `idx_carrusel_carrera` (`id_carrera`);

--
-- Indices de la tabla `cierres_caja`
--
ALTER TABLE `cierres_caja`
  ADD PRIMARY KEY (`id_cierre`),
  ADD UNIQUE KEY `uq_cierres_caja_fecha` (`fecha`),
  ADD KEY `idx_cierres_caja_usuario` (`id_usuario`),
  ADD KEY `idx_cierres_caja_estado` (`estado`);

--
-- Indices de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  ADD PRIMARY KEY (`id_configuracion`);

--
-- Indices de la tabla `examenes`
--
ALTER TABLE `examenes`
  ADD PRIMARY KEY (`id_examen`),
  ADD UNIQUE KEY `uq_examenes_postulante` (`id_postulante`),
  ADD KEY `idx_examenes_resultado_puntaje` (`resultado`,`puntaje`),
  ADD KEY `idx_examenes_fecha` (`fecha_examen`);

--
-- Indices de la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`id_pago`),
  ADD UNIQUE KEY `uq_pagos_codigo_recibo` (`codigo_recibo`),
  ADD KEY `idx_pagos_postulante_estado` (`id_postulante`,`estado`),
  ADD KEY `idx_pagos_fecha` (`fecha_pago`),
  ADD KEY `idx_pagos_usuario` (`id_usuario`);

--
-- Indices de la tabla `permisos`
--
ALTER TABLE `permisos`
  ADD PRIMARY KEY (`id_permiso`),
  ADD UNIQUE KEY `uq_permisos_codigo` (`codigo`);

--
-- Indices de la tabla `personas_demo`
--
ALTER TABLE `personas_demo`
  ADD PRIMARY KEY (`dni`);

--
-- Indices de la tabla `postulantes`
--
ALTER TABLE `postulantes`
  ADD PRIMARY KEY (`id_postulante`),
  ADD UNIQUE KEY `uq_postulantes_dni` (`dni`),
  ADD UNIQUE KEY `uq_postulantes_codigo` (`codigo_postulante`),
  ADD KEY `idx_postulantes_carrera_estado` (`id_carrera`,`estado_postulacion`),
  ADD KEY `idx_postulantes_activo` (`estado`),
  ADD KEY `idx_postulantes_apellidos` (`apellido_paterno`,`apellido_materno`,`nombres`),
  ADD KEY `idx_postulantes_fecha_registro` (`fecha_registro`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `uq_roles_nombre` (`nombre`),
  ADD KEY `idx_roles_estado` (`estado`);

--
-- Indices de la tabla `rol_permisos`
--
ALTER TABLE `rol_permisos`
  ADD PRIMARY KEY (`id_rol`,`id_permiso`),
  ADD KEY `fk_rol_permisos_permiso` (`id_permiso`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `uq_usuarios_usuario` (`usuario`),
  ADD UNIQUE KEY `uq_usuarios_correo` (`correo`),
  ADD KEY `fk_usuarios_postulante` (`id_postulante`),
  ADD KEY `idx_usuarios_rol_estado` (`id_rol`,`estado`),
  ADD KEY `idx_usuarios_bloqueo` (`bloqueado_hasta`),
  ADD KEY `idx_usuarios_ultimo_acceso` (`ultimo_acceso`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `auditoria`
--
ALTER TABLE `auditoria`
  MODIFY `id_auditoria` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `carreras`
--
ALTER TABLE `carreras`
  MODIFY `id_carrera` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `carrusel_login`
--
ALTER TABLE `carrusel_login`
  MODIFY `id_carrusel` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `cierres_caja`
--
ALTER TABLE `cierres_caja`
  MODIFY `id_cierre` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  MODIFY `id_configuracion` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `examenes`
--
ALTER TABLE `examenes`
  MODIFY `id_examen` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `pagos`
--
ALTER TABLE `pagos`
  MODIFY `id_pago` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `permisos`
--
ALTER TABLE `permisos`
  MODIFY `id_permiso` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT de la tabla `postulantes`
--
ALTER TABLE `postulantes`
  MODIFY `id_postulante` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id_rol` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `auditoria`
--
ALTER TABLE `auditoria`
  ADD CONSTRAINT `fk_auditoria_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `carrusel_login`
--
ALTER TABLE `carrusel_login`
  ADD CONSTRAINT `fk_carrusel_login_carrera` FOREIGN KEY (`id_carrera`) REFERENCES `carreras` (`id_carrera`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `cierres_caja`
--
ALTER TABLE `cierres_caja`
  ADD CONSTRAINT `fk_cierres_caja_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `examenes`
--
ALTER TABLE `examenes`
  ADD CONSTRAINT `fk_examenes_postulante` FOREIGN KEY (`id_postulante`) REFERENCES `postulantes` (`id_postulante`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD CONSTRAINT `fk_pagos_postulante` FOREIGN KEY (`id_postulante`) REFERENCES `postulantes` (`id_postulante`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pagos_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `postulantes`
--
ALTER TABLE `postulantes`
  ADD CONSTRAINT `fk_postulantes_carrera` FOREIGN KEY (`id_carrera`) REFERENCES `carreras` (`id_carrera`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `rol_permisos`
--
ALTER TABLE `rol_permisos`
  ADD CONSTRAINT `fk_rol_permisos_permiso` FOREIGN KEY (`id_permiso`) REFERENCES `permisos` (`id_permiso`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rol_permisos_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuarios_postulante` FOREIGN KEY (`id_postulante`) REFERENCES `postulantes` (`id_postulante`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_usuarios_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
