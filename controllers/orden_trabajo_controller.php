<?php
/**
 * Controlador de Órdenes de Trabajo (U.H.07, U.H.08, U.H.09)
 * ELECTROCHEPE MOTOS
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../models/orden_trabajo_model.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$action = $_GET['action'] ?? ($_POST['action'] ?? 'listar');
$ordenModel = new OrdenTrabajoModel();
$userRole = $_SESSION['user']['rol'] ?? 'cliente';
$userId = $_SESSION['id_usuario'];

header('Content-Type: application/json');

// U.H.07: Apertura de Orden de Trabajo
if ($action === 'crear') {
    if (!in_array($userRole, ['admin', 'mecanico'])) {
        echo json_encode(['success' => false, 'message' => 'Solo el staff puede abrir órdenes de trabajo.']);
        exit();
    }

    $idMoto = (int)($_POST['id_moto'] ?? 0);
    $diagnostico = trim($_POST['diagnostico'] ?? '');
    $idMecanico = (int)($_POST['id_mecanico'] ?? 0);

    if ($idMecanico <= 0) {
        $idMecanico = $userId; // Asignar al usuario actual si no especifica otro
    }

    if ($idMoto <= 0 || empty($diagnostico)) {
        echo json_encode(['success' => false, 'message' => 'La motocicleta y el diagnóstico son obligatorios.']);
        exit();
    }

    $resultado = $ordenModel->crearOrden([
        'id_moto' => $idMoto,
        'id_mecanico' => $idMecanico,
        'diagnostico' => $diagnostico
    ]);

    echo json_encode($resultado);
    exit();
}

// U.H.08: Actualizar Checklist técnico y estado de la orden
if ($action === 'actualizar_checklist') {
    $idOrden = (int)($_POST['id_orden'] ?? 0);
    $checklistRaw = $_POST['checklist'] ?? '[]';
    $nuevoEstado = $_POST['estado'] ?? null;

    if (is_string($checklistRaw)) {
        $checklist = json_decode($checklistRaw, true) ?? [];
    } else {
        $checklist = $checklistRaw;
    }

    if ($idOrden <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID de orden inválido.']);
        exit();
    }

    $res = $ordenModel->actualizarChecklistYEstado($idOrden, $checklist, $nuevoEstado);
    echo json_encode($res);
    exit();
}

// U.H.09: Agregar Repuestos a la Orden
if ($action === 'agregar_repuesto') {
    if (!in_array($userRole, ['admin', 'mecanico'])) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        exit();
    }

    $idOrden = (int)($_POST['id_orden'] ?? 0);
    $idRepuesto = (int)($_POST['id_repuesto'] ?? 0);
    $cantidad = (int)($_POST['cantidad'] ?? 1);

    if ($idOrden <= 0 || $idRepuesto <= 0 || $cantidad <= 0) {
        echo json_encode(['success' => false, 'message' => 'Datos de repuesto inválidos.']);
        exit();
    }

    $resultado = $ordenModel->agregarRepuestoAOrden($idOrden, $idRepuesto, $cantidad);
    echo json_encode($resultado);
    exit();
}

// Obtener detalle de orden
if ($action === 'detalle') {
    $idOrden = (int)($_GET['id_orden'] ?? 0);
    $orden = $ordenModel->obtenerPorId($idOrden);
    if ($orden) {
        $repuestos = $ordenModel->obtenerRepuestosOrden($idOrden);
        echo json_encode(['success' => true, 'orden' => $orden, 'repuestos' => $repuestos]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Orden no encontrada']);
    }
    exit();
}

// Listar órdenes
if ($action === 'listar') {
    $filtros = [];
    if ($userRole === 'mecanico') {
        $filtros['id_mecanico'] = $userId;
    } elseif ($userRole === 'cliente') {
        $filtros['id_cliente'] = $userId;
    }
    if (isset($_GET['estado'])) {
        $filtros['estado'] = $_GET['estado'];
    }

    $ordenes = $ordenModel->listarTodas($filtros);
    echo json_encode(['success' => true, 'ordenes' => $ordenes]);
    exit();
}
