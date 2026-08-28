<?php
/**
 * Controlador de Reportes y KPIs (U.H.18)
 * ELECTROCHEPE MOTOS
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../configuration/database.php';

if (!isset($_SESSION['id_usuario']) || ($_SESSION['user']['rol'] ?? '') !== 'admin') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Acceso restringido a Administradores.']);
    exit();
}

header('Content-Type: application/json');
$pdo = Database::getConnection();

// 1. Ingresos Mensuales del Año Actual
$stmtIngresos = $pdo->query("
    SELECT MONTH(fecha_pago) as mes_num, MONTHNAME(fecha_pago) as mes, SUM(total) as total_mes 
    FROM facturas 
    WHERE estado = 'pagada' AND YEAR(fecha_pago) = YEAR(CURRENT_DATE)
    GROUP BY MONTH(fecha_pago)
    ORDER BY mes_num ASC
");
$ingresosMensuales = $stmtIngresos->fetchAll();

// 2. Repuestos de Mayor Rotación (Top 5 más usados en órdenes)
$stmtRepuestos = $pdo->query("
    SELECT r.nombre, SUM(o_r.cantidad) as total_vendido, SUM(o_r.subtotal) as ingresos_repuesto
    FROM orden_repuestos o_r
    JOIN repuestos r ON o_r.id_repuesto = r.id
    GROUP BY o_r.id_repuesto
    ORDER BY total_vendido DESC
    LIMIT 5
");
$topRepuestos = $stmtRepuestos->fetchAll();

// 3. Resumen de KPIs Generales
$stmtKPIs = $pdo->query("
    SELECT 
        (SELECT COUNT(*) FROM ordenes_trabajo WHERE estado = 'completado') as ordenes_completadas,
        (SELECT COUNT(*) FROM motocicletas) as total_motos,
        (SELECT COUNT(*) FROM usuarios WHERE rol = 'cliente') as total_clientes,
        (SELECT COALESCE(SUM(total),0) FROM facturas WHERE estado = 'pagada') as ingresos_totales
");
$kpis = $stmtKPIs->fetch();

echo json_encode([
    'success' => true,
    'ingresos_mensuales' => $ingresosMensuales,
    'top_repuestos' => $topRepuestos,
    'kpis' => $kpis
]);
