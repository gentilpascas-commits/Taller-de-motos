<?php
/**
 * Controlador de Motocicletas (U.H.05, U.H.06)
 * ELECTROCHEPE MOTOS
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../models/motocicleta_model.php';
require_once __DIR__ . '/../models/usuario_model.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$action = $_GET['action'] ?? ($_POST['action'] ?? 'listar');
$motoModel = new MotocicletaModel();
$usuarioModel = new UsuarioModel();
$userRole = $_SESSION['user']['rol'] ?? 'cliente';
$userId = $_SESSION['id_usuario'];

if ($action === 'registrar') {
    $marca = trim($_POST['marca'] ?? '');
    $modelo = trim($_POST['modelo'] ?? '');
    $anio = (int)($_POST['anio'] ?? 0);
    $placa = strtoupper(trim($_POST['placa'] ?? ''));

    // U.H.05: Asignación de cliente según rol
    if ($userRole === 'cliente') {
        $idCliente = $userId;
    } else {
        $idCliente = (int)($_POST['id_cliente'] ?? 0);
    }

    if (empty($marca) || empty($modelo) || $anio < 1900 || empty($placa) || $idCliente <= 0) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Todos los campos (marca, modelo, año, placa y cliente) son obligatorios.']);
        exit();
    }

    $resultado = $motoModel->registrar([
        'id_cliente' => $idCliente,
        'marca' => $marca,
        'modelo' => $modelo,
        'anio' => $anio,
        'placa' => $placa
    ]);

    header('Content-Type: application/json');
    echo json_encode($resultado);
    exit();
}

if ($action === 'listar') {
    header('Content-Type: application/json');
    if ($userRole === 'cliente') {
        $motos = $motoModel->obtenerPorCliente($userId);
    } else {
        $motos = $motoModel->listarTodas();
    }
    echo json_encode(['success' => true, 'motos' => $motos]);
    exit();
}
