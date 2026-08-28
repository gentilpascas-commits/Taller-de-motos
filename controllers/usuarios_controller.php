<?php
/**
 * Controlador de Listado de Usuarios (U.H.20)
 * ELECTROCHEPE MOTOS
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../models/usuario_model.php';

if (!isset($_SESSION['id_usuario']) || !in_array($_SESSION['user']['rol'] ?? '', ['admin', 'mecanico'])) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

header('Content-Type: application/json');
$usuarioModel = new UsuarioModel();

$tab = $_GET['tab'] ?? 'clientes'; // 'clientes' o 'staff'
$busqueda = trim($_GET['busqueda'] ?? '');

if ($tab === 'staff') {
    $usuarios = $usuarioModel->listarPorRol('staff', $busqueda);
} else {
    $usuarios = $usuarioModel->listarPorRol('cliente', $busqueda);
}

echo json_encode([
    'success' => true,
    'tab' => $tab,
    'busqueda' => $busqueda,
    'usuarios' => $usuarios
]);
