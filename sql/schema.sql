-- =========================================================
-- ESQUEMA DE BASE DE DATOS - ELECTROCHEPE MOTOS
-- Sistema de gestión integral para taller de motocicletas
-- =========================================================

CREATE DATABASE IF NOT EXISTS `electrochepe_motos` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `electrochepe_motos`;

-- 1. Tabla: usuarios
DROP TABLE IF EXISTS `sesiones_chat_ia`;
DROP TABLE IF EXISTS `facturas`;
DROP TABLE IF EXISTS `orden_repuestos`;
DROP TABLE IF EXISTS `ordenes_trabajo`;
DROP TABLE IF EXISTS `citas`;
DROP TABLE IF EXISTS `motocicletas`;
DROP TABLE IF EXISTS `repuestos`;
DROP TABLE IF EXISTS `usuarios`;

CREATE TABLE `usuarios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `rol` ENUM('admin', 'mecanico', 'cliente') NOT NULL DEFAULT 'cliente',
  `nit_cc` VARCHAR(30) NULL,
  `telefono` VARCHAR(30) NULL,
  `direccion` VARCHAR(200) NULL,
  `ciudad` VARCHAR(100) NULL,
  `avatar` VARCHAR(255) DEFAULT 'default_avatar.png',
  `tema_preferido` ENUM('oscuro', 'twilight', 'claro', 'sistema') DEFAULT 'oscuro',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabla: motocicletas
CREATE TABLE `motocicletas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_cliente` INT NOT NULL,
  `marca` VARCHAR(80) NOT NULL,
  `modelo` VARCHAR(80) NOT NULL,
  `anio` INT NOT NULL,
  `placa` VARCHAR(20) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`id_cliente`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabla: repuestos
CREATE TABLE `repuestos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(120) NOT NULL,
  `descripcion` TEXT NULL,
  `categoria` VARCHAR(80) NOT NULL,
  `precio` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `stock` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabla: ordenes_trabajo
CREATE TABLE `ordenes_trabajo` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_moto` INT NOT NULL,
  `id_mecanico` INT NULL,
  `diagnostico` TEXT NOT NULL,
  `estado` ENUM('pendiente', 'en_progreso', 'completado') DEFAULT 'pendiente',
  `checklist` JSON NULL,
  `progreso` INT DEFAULT 0,
  `fecha_inicio` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `completed_at` DATETIME NULL,
  `total` DECIMAL(12,2) DEFAULT 0.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`id_moto`) REFERENCES `motocicletas`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`id_mecanico`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabla: orden_repuestos
CREATE TABLE `orden_repuestos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_orden` INT NOT NULL,
  `id_repuesto` INT NOT NULL,
  `cantidad` INT NOT NULL DEFAULT 1,
  `precio_unitario` DECIMAL(12,2) NOT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (`id_orden`) REFERENCES `ordenes_trabajo`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`id_repuesto`) REFERENCES `repuestos`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabla: citas
CREATE TABLE `citas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_moto` INT NOT NULL,
  `id_cliente` INT NOT NULL,
  `fecha` DATE NOT NULL,
  `hora` TIME NOT NULL,
  `notas` TEXT NULL,
  `estado` ENUM('programada', 'confirmada', 'cancelada') DEFAULT 'programada',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`id_moto`) REFERENCES `motocicletas`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`id_cliente`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabla: facturas
CREATE TABLE `facturas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_orden` INT NOT NULL UNIQUE,
  `id_cliente` INT NOT NULL,
  `desglose_mano_obra` DECIMAL(12,2) DEFAULT 0.00,
  `desglose_repuestos` DECIMAL(12,2) DEFAULT 0.00,
  `impuestos` DECIMAL(12,2) DEFAULT 0.00,
  `total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `estado` ENUM('pendiente', 'pagada') DEFAULT 'pendiente',
  `fecha_pago` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`id_orden`) REFERENCES `ordenes_trabajo`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`id_cliente`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabla: sesiones_chat_ia
CREATE TABLE `sesiones_chat_ia` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_usuario` INT NOT NULL,
  `mensaje_usuario` TEXT NOT NULL,
  `respuesta_ia` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`id_usuario`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- DATOS SEMILLA (SEED DATA)
-- =========================================================

-- Usuarios por defecto (Contraseña predeterminada: admin123, mecanico123, cliente123)
INSERT INTO `usuarios` (`nombre`, `email`, `password_hash`, `rol`, `nit_cc`, `telefono`, `direccion`, `ciudad`) VALUES
('Administrador General', 'admin@electrochepe.com', '$2y$10$iCmkBnEPqdXSry1RtZLz4ecuaDjp5x63lv1UQUlAoMcpXwAyqJVky', 'admin', '1098765432', '3001234567', 'Calle 10 # 5-20', 'Bogotá'),
('Mecánico Carlos Pérez', 'mecanico@electrochepe.com', '$2y$10$Xm.neU/pfuQmC7ddFhv7ReZ/bYMEzpUdHFr.IgFyv3iKt1p0D8ODe', 'mecanico', '80123456', '3109876543', 'Carrera 15 # 40-10', 'Bogotá'),
('Cliente Juan Rodríguez', 'cliente@electrochepe.com', '$2y$10$BGZxEM5YxHodwWlO8V/Vfuu9oGDp5NTpa.KFc0Gya7cJhkcKFYwL6', 'cliente', '1015432109', '3204567890', 'Av. Siempre Viva 123', 'Bogotá');

-- Motocicletas de muestra
INSERT INTO `motocicletas` (`id_cliente`, `marca`, `modelo`, `anio`, `placa`) VALUES
(3, 'Yamaha', 'MT-09', 2023, 'XYZ-89F'),
(3, 'Honda', 'CB190R', 2022, 'ABC-12E');

-- Repuestos de muestra
INSERT INTO `repuestos` (`nombre`, `descripcion`, `categoria`, `precio`, `stock`) VALUES
('Aceite Sintético 10W-40 1L', 'Aceite de alto rendimiento para motores 4T', 'Lubricantes', 45000.00, 15),
('Filtro de Aceite High Performance', 'Filtro estándar compatible con serie MT/CB', 'Filtros', 25000.00, 4),
('Pastillas de Freno Delanteras', 'Cerámica de alta durabilidad', 'Frenos', 68000.00, 8),
('Cadena Transmisión 520H', 'Reforzada O-Ring paso 520', 'Transmisión', 135000.00, 3),
('Bujía Iridium CR9EIX', 'Encendido rápido y encendido eficiente', 'Motor', 38000.00, 12);
