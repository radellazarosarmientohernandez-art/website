-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: sql209.infinityfree.com
-- Tiempo de generación: 21-12-2026 a las 13:48:15
-- Versión del servidor: 11.8.10-MariaDB
-- Versión de PHP: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `if0_43637320_sitio_prueba`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `comentarios`
--

CREATE TABLE `comentarios` (
  `id` int(10) UNSIGNED NOT NULL,
  `producto_id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `nombre` varchar(80) NOT NULL DEFAULT 'Anónimo',
  `comentario` text NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `contenido`
--

CREATE TABLE `contenido` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `titulo` varchar(255) NOT NULL DEFAULT 'Contenido sin título',
  `imagen` varchar(255) DEFAULT NULL,
  `descripcion` text NOT NULL,
  `precio` decimal(12,2) NOT NULL DEFAULT 0.00,
  `fecha_actualizacion` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `contenido`
--

INSERT INTO `contenido` (`id`, `usuario_id`, `titulo`, `imagen`, `descripcion`, `precio`, `fecha_actualizacion`) VALUES
(2, 1, 'Project I.G.I 1', NULL, '**Project I.G.I.: I’m Going In** es un videojuego de acción táctica y disparos en primera persona, lanzado en 2000.\r\n\r\nLa historia sigue a **David Jones**, un exsoldado y agente encubierto que trabaja para una organización internacional. Su misión es detener a **Josef Priboi**, un traficante de armas ruso relacionado con el robo de una ojiva nuclear. A lo largo de la campaña, Jones descubre que el verdadero responsable del plan es **Ekk**, una exagente que pretende provocar un conflicto entre Rusia y Occidente.\r\n\r\nEl juego destaca por sus grandes mapas, el enfoque de infiltración y la posibilidad de utilizar armas, vehículos y equipos de vigilancia. A diferencia de muchos juegos de acción de la época, los enemigos son peligrosos y no existen puntos de guardado frecuentes, lo que lo convierte en una experiencia bastante difícil y estratégica.\r\n\r\nEn resumen, *Project I.G.I.* combina **acción militar, espionaje, sigilo y exploración**, con una campaña centrada en impedir una amenaza nuclear internacional.', 1000.00, '2026-12-11 20:05:33'),
(3, 1, 'Juego de Sala Elegancia Dorada – Negro', NULL, 'Elegancia, distinción y confort para tu hogar.\r\n\r\nEste hermoso juego de sala combina el color negro con delicados detalles dorados que le aportan un estilo moderno, sofisticado y elegante. Su diseño capitoné en los respaldos, sus amplios apoyabrazos acolchados y sus acabados decorativos crean una apariencia distinguida que realza cualquier espacio.\r\n\r\nEl conjunto incluye:\r\n\r\n- 1 sofá de tres plazas.\r\n- 2 sillones individuales.\r\n- 1 mesa central tipo puff a juego.\r\n\r\nUna excelente opción para quienes buscan darle a su hogar un toque de lujo, elegancia y personalidad.', 50000.00, '2026-12-11 20:04:34'),
(4, 1, 'Juego de Sala Pasión Dorada – Rojo', NULL, 'Color, elegancia y personalidad en un solo conjunto.\r\n\r\nEste atractivo juego de sala destaca por su intenso color rojo combinado con elegantes detalles dorados. Su diseño capitoné, sus respaldos acolchados y sus amplios apoyabrazos ofrecen una estética llamativa y sofisticada, convirtiéndolo en el protagonista de cualquier sala.\r\n\r\nEl conjunto incluye:\r\n\r\n- 1 sofá de tres plazas.\r\n- 2 sillones individuales.\r\n- 1 mesa central tipo puff a juego.\r\n\r\nIdeal para quienes desean crear un ambiente acogedor, moderno y lleno de estilo, con un toque de distinción que no pasa desapercibido.', 50000.00, '2026-12-11 20:05:08');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `contenido_imagenes`
--

CREATE TABLE `contenido_imagenes` (
  `id` int(11) NOT NULL,
  `contenido_id` int(11) NOT NULL,
  `imagen` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `contenido_imagenes`
--

INSERT INTO `contenido_imagenes` (`id`, `contenido_id`, `imagen`) VALUES
(2, 2, 'ec445ad425f91237fea7e57735b1057a.jpg'),
(3, 2, '513746e0d738b59dd964f592c2b17674.jpg'),
(4, 2, '62a0a587237d6fb56ac0c12b74e061bf.jpg'),
(5, 2, 'c0f55a0d89f807fe267982e8772424ec.jpg'),
(6, 3, '735a722fcb1eb76a2939485d7b793e95.png'),
(7, 4, '0589050fb70e1dcd2767e8b5cd818bd5.png'),
(9, 3, '445e4c8a54b08896b56bd854ff530bf7.jpg'),
(10, 4, 'b7046a3a2e37adb50c526494f7f02dd8.jpg');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `intereses`
--

CREATE TABLE `intereses` (
  `id` int(10) UNSIGNED NOT NULL,
  `producto_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `vendedor_id` int(11) NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mensajes`
--

CREATE TABLE `mensajes` (
  `id` int(11) NOT NULL,
  `remitente_id` int(11) NOT NULL,
  `destinatario_id` int(11) NOT NULL,
  `mensaje` text NOT NULL,
  `fecha_envio` timestamp NOT NULL DEFAULT current_timestamp(),
  `leido` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `mensajes`
--

INSERT INTO `mensajes` (`id`, `remitente_id`, `destinatario_id`, `mensaje`, `fecha_envio`, `leido`) VALUES
(6, 6, 1, 'Hola', '2026-12-21 18:32:50', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mensajes_visitantes`
--

CREATE TABLE `mensajes_visitantes` (
  `id` int(10) UNSIGNED NOT NULL,
  `producto_id` int(11) NOT NULL,
  `vendedor_id` int(11) NOT NULL,
  `nombre` varchar(80) NOT NULL DEFAULT 'Anónimo',
  `contacto` varchar(190) DEFAULT NULL,
  `mensaje` text NOT NULL,
  `fecha_envio` timestamp NOT NULL DEFAULT current_timestamp(),
  `leido` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol` enum('admin','miembro') NOT NULL DEFAULT 'miembro',
  `telefono` varchar(30) DEFAULT NULL,
  `nombre_completo` varchar(150) DEFAULT NULL,
  `foto_perfil` varchar(255) DEFAULT NULL,
  `correo` varchar(190) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `usuario`, `password`, `rol`, `telefono`, `nombre_completo`, `foto_perfil`, `correo`, `direccion`) VALUES
(1, 'admin', '$2a$12$kzF.aePV9vNcmd2pFWiLX.B.QiFI.usxd7DTtHwMQuUwh0./lJWSG', 'admin', '+5363634443', 'Radel Lázaro Sarmiento Hernández', 'a5cd2040208009a7f71d42ccc6379226.jpg', 'radellazarosarmientohernandez@gmail.com', 'Calle 3 No 8, Comunidad el Paraízo, Rpto Alcides Pino, Holguín, Cuba'),
(5, 'rafa', '$2y$12$NtNzF.sDQmTghWrCIOuMQOaqFi.ms2gdNQ/APNdLfQ2mfPhr0MEsS', 'miembro', '53185224', NULL, NULL, NULL, NULL),
(6, 'xxx', '$2y$12$gNfGUmNAE1pxPxdm0uswKeX3b9ftnkmzE.2fzXqTWR0xcJHBo0g2G', 'miembro', '53535353', NULL, NULL, NULL, NULL);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `comentarios`
--
ALTER TABLE `comentarios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_comentarios_producto_fecha` (`producto_id`,`fecha`),
  ADD KEY `idx_comentarios_usuario` (`usuario_id`);

--
-- Indices de la tabla `contenido`
--
ALTER TABLE `contenido`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_contenido_usuario` (`usuario_id`);

--
-- Indices de la tabla `contenido_imagenes`
--
ALTER TABLE `contenido_imagenes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_contenido_imagenes_contenido` (`contenido_id`);

--
-- Indices de la tabla `intereses`
--
ALTER TABLE `intereses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_interes_producto_usuario` (`producto_id`,`usuario_id`),
  ADD KEY `idx_intereses_vendedor_fecha` (`vendedor_id`,`fecha`),
  ADD KEY `fk_intereses_usuario` (`usuario_id`);

--
-- Indices de la tabla `mensajes`
--
ALTER TABLE `mensajes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_mensajes_remitente` (`remitente_id`),
  ADD KEY `idx_mensajes_destinatario` (`destinatario_id`),
  ADD KEY `idx_mensajes_fecha` (`fecha_envio`);

--
-- Indices de la tabla `mensajes_visitantes`
--
ALTER TABLE `mensajes_visitantes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_mensajes_visitantes_vendedor` (`vendedor_id`,`leido`,`fecha_envio`),
  ADD KEY `idx_mensajes_visitantes_producto` (`producto_id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `comentarios`
--
ALTER TABLE `comentarios`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `contenido`
--
ALTER TABLE `contenido`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `contenido_imagenes`
--
ALTER TABLE `contenido_imagenes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `intereses`
--
ALTER TABLE `intereses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `mensajes`
--
ALTER TABLE `mensajes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `mensajes_visitantes`
--
ALTER TABLE `mensajes_visitantes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `comentarios`
--
ALTER TABLE `comentarios`
  ADD CONSTRAINT `fk_comentarios_producto` FOREIGN KEY (`producto_id`) REFERENCES `contenido` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_comentarios_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `contenido_imagenes`
--
ALTER TABLE `contenido_imagenes`
  ADD CONSTRAINT `fk_contenido_imagenes_contenido` FOREIGN KEY (`contenido_id`) REFERENCES `contenido` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `intereses`
--
ALTER TABLE `intereses`
  ADD CONSTRAINT `fk_intereses_producto` FOREIGN KEY (`producto_id`) REFERENCES `contenido` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_intereses_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_intereses_vendedor` FOREIGN KEY (`vendedor_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `mensajes`
--
ALTER TABLE `mensajes`
  ADD CONSTRAINT `fk_mensajes_destinatario` FOREIGN KEY (`destinatario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_mensajes_remitente` FOREIGN KEY (`remitente_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `mensajes_visitantes`
--
ALTER TABLE `mensajes_visitantes`
  ADD CONSTRAINT `fk_mensajes_visitantes_producto` FOREIGN KEY (`producto_id`) REFERENCES `contenido` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_mensajes_visitantes_vendedor` FOREIGN KEY (`vendedor_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
