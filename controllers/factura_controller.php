<?php
/**
 * Controlador de Facturación y Pagos (U.H.15, U.H.16)
 * ELECTROCHEPE MOTOS
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../models/factura_model.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$action = $_GET['action'] ?? ($_POST['action'] ?? 'listar');
$facturaModel = new FacturaModel();
$userRole = $_SESSION['user']['rol'] ?? 'cliente';
$userId = $_SESSION['id_usuario'];

header('Content-Type: application/json');

// U.H.15: Generar Factura desde orden completada (Solo Admin)
if ($action === 'generar') {
    if ($userRole !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Acceso denegado. Solo administradores pueden generar facturas.']);
        exit();
    }

    $idOrden = (int)($_POST['id_orden'] ?? 0);
    $manoObra = (float)($_POST['mano_obra'] ?? 50000.00);

    if ($idOrden <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID de orden inválido.']);
        exit();
    }

    $resultado = $facturaModel->generarFactura($idOrden, $manoObra);
    echo json_encode($resultado);
    exit();
}

// U.H.16: Marcar Factura como Pagada (Solo Admin)
if ($action === 'marcar_pagada') {
    if ($userRole !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Acceso denegado.']);
        exit();
    }

    $idFactura = (int)($_POST['id_factura'] ?? 0);
    if ($idFactura <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID de factura inválido.']);
        exit();
    }

    $resultado = $facturaModel->marcarComoPagada($idFactura);
    echo json_encode($resultado);
    exit();
}

// U.H.16: Historial de Facturas y Balance Diario
if ($action === 'historial' || $action === 'listar') {
    if ($userRole === 'cliente') {
        $facturas = $facturaModel->listarHistorial($userId);
        echo json_encode(['success' => true, 'facturas' => $facturas]);
    } else {
        $facturas = $facturaModel->listarHistorial();
        $balance = $facturaModel->obtenerBalanceDiario();
        echo json_encode(['success' => true, 'facturas' => $facturas, 'balance_diario' => $balance]);
    }
    exit();
}

if ($action === 'detalle') {
    $idFactura = (int)($_GET['id_factura'] ?? 0);
    $factura = $facturaModel->obtenerPorId($idFactura);
    if ($factura) {
        echo json_encode(['success' => true, 'factura' => $factura]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Factura no encontrada']);
    }
    exit();
}
