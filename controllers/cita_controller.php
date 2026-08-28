<?php
/**
 * Controlador de Citas de Mantenimiento (U.H.10, U.H.11)
 * ELECTROCHEPE MOTOS
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../models/cita_model.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$action = $_GET['action'] ?? ($_POST['action'] ?? 'listar');
$citaModel = new CitaModel();
$userRole = $_SESSION['user']['rol'] ?? 'cliente';
$userId = $_SESSION['id_usuario'];

header('Content-Type: application/json');

// U.H.10: Agendar Cita
if ($action === 'agendar') {
    $idMoto = (int)($_POST['id_moto'] ?? 0);
    $fecha = trim($_POST['fecha'] ?? '');
    $hora = trim($_POST['hora'] ?? '');
    $notas = trim($_POST['notas'] ?? '');

    if ($userRole === 'cliente') {
        $idCliente = $userId;
    } else {
        $idCliente = (int)($_POST['id_cliente'] ?? $userId);
    }

    if ($idMoto <= 0 || empty($fecha) || empty($hora)) {
        echo json_encode(['success' => false, 'message' => 'La motocicleta, fecha y hora son obligatorias.']);
        exit();
    }

    $resultado = $citaModel->crearCita([
        'id_moto' => $idMoto,
        'id_cliente' => $idCliente,
        'fecha' => $fecha,
        'hora' => $hora,
        'notas' => $notas
    ]);

    echo json_encode($resultado);
    exit();
}

// U.H.11: Gestión de Citas (Confirmar / Cancelar)
if ($action === 'cambiar_estado') {
    if (!in_array($userRole, ['admin', 'mecanico'])) {
        echo json_encode(['success' => false, 'message' => 'Solo el staff puede gestionar citas.']);
        exit();
    }

    $idCita = (int)($_POST['id_cita'] ?? 0);
    $nuevoEstado = trim($_POST['estado'] ?? '');

    if ($idCita <= 0 || empty($nuevoEstado)) {
        echo json_encode(['success' => false, 'message' => 'Parámetros inválidos.']);
        exit();
    }

    $res = $citaModel->cambiarEstado($idCita, $nuevoEstado);
    echo json_encode($res);
    exit();
}

// Listar Citas
if ($action === 'listar') {
    if ($userRole === 'cliente') {
        $citas = $citaModel->obtenerPorCliente($userId);
    } else {
        $citas = $citaModel->listarTodas();
    }
    echo json_encode(['success' => true, 'citas' => $citas]);
    exit();
}
