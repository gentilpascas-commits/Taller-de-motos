<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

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
