<?php
/**
 * Controlador de Inventario y Repuestos (U.H.12, U.H.13, U.H.14)
 * ELECTROCHEPE MOTOS
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../models/repuesto_model.php';

if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$action = $_GET['action'] ?? ($_POST['action'] ?? 'listar');
$repuestoModel = new RepuestoModel();
$userRole = $_SESSION['user']['rol'] ?? 'cliente';

header('Content-Type: application/json');

// U.H.12: Consulta de Inventario con Búsqueda y Alerta de Stock Crítico
if ($action === 'listar') {
    $busqueda = trim($_GET['busqueda'] ?? '');
    $categoria = trim($_GET['categoria'] ?? '');

    $inventario = $repuestoModel->listarInventario($busqueda, $categoria);

    // Añadir flag de stock crítico (< 5 unidades)
    foreach ($inventario as &$item) {
        $item['stock_critico'] = ($item['stock'] < 5);
    }

    echo json_encode(['success' => true, 'inventario' => $inventario]);
    exit();
}

// U.H.13: Registrar Repuestos Nuevos (Solo Admin -> 403 para otros)
if ($action === 'crear') {
    if ($userRole !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Acceso denegado. Solo administradores pueden dar de alta repuestos.']);
        exit();
    }

    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $categoria = trim($_POST['categoria'] ?? '');
    $precio = (float)($_POST['precio'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);

    if (empty($nombre) || empty($categoria) || $precio < 0 || $stock < 0) {
        echo json_encode(['success' => false, 'message' => 'Nombre, categoría, precio y stock válidos son obligatorios.']);
        exit();
    }

    $resultado = $repuestoModel->crear([
        'nombre' => $nombre,
        'descripcion' => $descripcion,
        'categoria' => $categoria,
        'precio' => $precio,
        'stock' => $stock
    ]);

    echo json_encode($resultado);
    exit();
}

// U.H.14: Editar Repuestos (Solo Admin -> 403 para otros)
if ($action === 'editar') {
    if ($userRole !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Acceso denegado. Solo administradores pueden editar repuestos.']);
        exit();
    }

    $id = (int)($_POST['id'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $categoria = trim($_POST['categoria'] ?? '');
    $precio = (float)($_POST['precio'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);

    if ($id <= 0 || empty($nombre) || empty($categoria) || $precio < 0 || $stock < 0) {
        echo json_encode(['success' => false, 'message' => 'Parámetros de edición inválidos.']);
        exit();
    }

    $resultado = $repuestoModel->editar($id, [
        'nombre' => $nombre,
        'descripcion' => $descripcion,
        'categoria' => $categoria,
        'precio' => $precio,
        'stock' => $stock
    ]);

    echo json_encode($resultado);
    exit();
}
