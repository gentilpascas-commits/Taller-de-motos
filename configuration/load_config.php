<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Sincronización automática transparente de sesión (compatibilidad legada + moderna)
if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
    if (!isset($_SESSION['id_usuario'])) $_SESSION['id_usuario'] = $_SESSION['user']['id'] ?? 0;
    if (!isset($_SESSION['id_Usuario'])) $_SESSION['id_Usuario'] = $_SESSION['user']['id'] ?? 0;
    if (!isset($_SESSION['usuario'])) $_SESSION['usuario'] = $_SESSION['user']['nombre'] ?? 'Usuario';
    if (!isset($_SESSION['rol'])) {
        $r = $_SESSION['user']['rol'] ?? 'admin';
        $_SESSION['rol'] = ($r === 'admin') ? 'Administrador' : (($r === 'mecanico') ? 'Mecanico' : 'Cliente');
    }
} elseif (isset($_SESSION['usuario']) || isset($_SESSION['id_usuario'])) {
    if (!isset($_SESSION['id_usuario'])) $_SESSION['id_usuario'] = $_SESSION['id_Usuario'] ?? ($_SESSION['id'] ?? 1);
    if (!isset($_SESSION['id_Usuario'])) $_SESSION['id_Usuario'] = $_SESSION['id_usuario'];
    if (!isset($_SESSION['user'])) {
        $rolActual = $_SESSION['rol'] ?? 'Administrador';
        $rLow = (strtolower($rolActual) === 'administrador' || strtolower($rolActual) === 'admin') ? 'admin' : strtolower($rolActual);
        $_SESSION['user'] = [
            'id' => $_SESSION['id_usuario'],
            'nombre' => $_SESSION['usuario'] ?? 'Usuario',
            'email' => $_SESSION['email'] ?? '',
            'rol' => $rLow
        ];
    }
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/setup_db.php';

function obtenerConfiguracionUsuario() {
    $id_usuario = $_SESSION['id_usuario'] ?? ($_SESSION['user']['id'] ?? 0);
    
    // Configuración por defecto (U.H.04: Oscuro Noche)
    $default_config = [
        'tema' => 'oscuro'
    ];

    if ($id_usuario <= 0) {
        return $default_config;
    }

    try {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT tema_preferido FROM usuarios WHERE id = ?");
        $stmt->execute([$id_usuario]);
        $row = $stmt->fetch();
        if ($row && !empty($row['tema_preferido'])) {
            return ['tema' => $row['tema_preferido']];
        }
    } catch (\Exception $e) {
        // En caso de error, retorna default
    }

    return $default_config;
}

function aplicarConfiguracionEstilos() {
    $config = obtenerConfiguracionUsuario();
    $tema = strtolower($config['tema']);

    echo "<!-- ELECTROCHEPE MOTOS THEME CONFIG -->\n";
    echo "<body class=\"theme-{$tema}\">\n";
}
