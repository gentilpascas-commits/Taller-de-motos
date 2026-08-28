<?php
/**
 * Script de Inicialización y Semillero de Base de Datos
 * ELECTROCHEPE MOTOS (motos_bd)
 */

require_once __DIR__ . '/database.php';

function inicializarBaseDeDatos() {
    try {
        $pdo = Database::getConnection();
        
        // Hashes seguros para los usuarios predeterminados
        $hashAdmin = password_hash('Admin123!', PASSWORD_BCRYPT);
        $hashMecanico = password_hash('Mecanico123!', PASSWORD_BCRYPT);
        $hashCliente = password_hash('Cliente123!', PASSWORD_BCRYPT);

        // 1. Crear Tablas si no existen
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `usuarios` (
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
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `motocicletas` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `id_cliente` INT NOT NULL,
              `marca` VARCHAR(80) NOT NULL,
              `modelo` VARCHAR(80) NOT NULL,
              `anio` INT NOT NULL,
              `placa` VARCHAR(20) NOT NULL UNIQUE,
              `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (`id_cliente`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `repuestos` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `nombre` VARCHAR(120) NOT NULL,
              `descripcion` TEXT NULL,
              `categoria` VARCHAR(80) NOT NULL,
              `precio` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
              `stock` INT NOT NULL DEFAULT 0,
              `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `ordenes_trabajo` (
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
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `orden_repuestos` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `id_orden` INT NOT NULL,
              `id_repuesto` INT NOT NULL,
              `cantidad` INT NOT NULL DEFAULT 1,
              `precio_unitario` DECIMAL(12,2) NOT NULL,
              `subtotal` DECIMAL(12,2) NOT NULL,
              FOREIGN KEY (`id_orden`) REFERENCES `ordenes_trabajo`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
              FOREIGN KEY (`id_repuesto`) REFERENCES `repuestos`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `citas` (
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
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `facturas` (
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
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sesiones_chat_ia` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `id_usuario` INT NOT NULL,
              `mensaje_usuario` TEXT NOT NULL,
              `respuesta_ia` TEXT NOT NULL,
              `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (`id_usuario`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 2. Insertar o actualizar usuarios semilla con contraseñas verificadas
        $usuariosSeed = [
            [
                'nombre' => 'Administrador General',
                'email' => 'admin@electrochepe.com',
                'password_hash' => $hashAdmin,
                'rol' => 'admin',
                'nit_cc' => '1098765432',
                'telefono' => '3001234567',
                'direccion' => 'Calle 10 # 5-20',
                'ciudad' => 'Bogotá'
            ],
            [
                'nombre' => 'Mecánico Carlos Pérez',
                'email' => 'mecanico@electrochepe.com',
                'password_hash' => $hashMecanico,
                'rol' => 'mecanico',
                'nit_cc' => '80123456',
                'telefono' => '3109876543',
                'direccion' => 'Carrera 15 # 40-10',
                'ciudad' => 'Bogotá'
            ],
            [
                'nombre' => 'Cliente Juan Rodríguez',
                'email' => 'cliente@electrochepe.com',
                'password_hash' => $hashCliente,
                'rol' => 'cliente',
                'nit_cc' => '1015432109',
                'telefono' => '3204567890',
                'direccion' => 'Av. Siempre Viva 123',
                'ciudad' => 'Bogotá'
            ]
        ];

        $stmtUpsert = $pdo->prepare("
            INSERT INTO usuarios (nombre, email, password_hash, rol, nit_cc, telefono, direccion, ciudad)
            VALUES (:nombre, :email, :password_hash, :rol, :nit_cc, :telefono, :direccion, :ciudad)
            ON DUPLICATE KEY UPDATE 
                password_hash = VALUES(password_hash),
                nombre = VALUES(nombre),
                rol = VALUES(rol);
        ");

        foreach ($usuariosSeed as $u) {
            $stmtUpsert->execute($u);
        }

        return true;
    } catch (Exception $e) {
        error_log("Error en setup_db.php: " . $e->getMessage());
        return false;
    }
}

// Auto-ejecutar inicialización
inicializarBaseDeDatos();
