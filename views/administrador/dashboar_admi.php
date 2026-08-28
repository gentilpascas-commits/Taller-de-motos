<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || ($_SESSION['user']['rol'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../configuration/database.php';
$pdo = Database::getConnection();

// Cargar métricas del taller
$cantOrdenes = $pdo->query("SELECT COUNT(*) FROM ordenes_trabajo WHERE estado != 'completado'")->fetchColumn();
$cantCitas = $pdo->query("SELECT COUNT(*) FROM citas WHERE estado = 'programada'")->fetchColumn();
$cantStockCritico = $pdo->query("SELECT COUNT(*) FROM repuestos WHERE stock < 5")->fetchColumn();
$ingresosHoy = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM facturas WHERE estado = 'pagada' AND DATE(fecha_pago) = CURRENT_DATE")->fetchColumn();

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 30px;">
        <div style="margin-bottom: 25px;">
            <h1 style="margin: 0; font-size: 28px; color: var(--accent, #00f3ff);">Panel de Administración | Taller ELECTROCHEPE MOTOS</h1>
            <p style="color: var(--text-muted); font-size: 14px;">Resumen operativo en tiempo real del taller de motocicletas</p>
        </div>

        <!-- Metric Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 35px;">
            <div class="card" style="padding: 20px; border-radius: 12px; border-left: 4px solid #00f3ff;">
                <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Órdenes de Trabajo Activas</div>
                <div style="font-size: 32px; font-weight: bold; margin-top: 5px; color: #00f3ff;"><?= $cantOrdenes ?></div>
            </div>

            <div class="card" style="padding: 20px; border-radius: 12px; border-left: 4px solid #7964ff;">
                <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Citas Programadas</div>
                <div style="font-size: 32px; font-weight: bold; margin-top: 5px; color: #7964ff;"><?= $cantCitas ?></div>
            </div>

            <div class="card" style="padding: 20px; border-radius: 12px; border-left: 4px solid #ff9800;">
                <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Repuestos Stock Crítico (< 5)</div>
                <div style="font-size: 32px; font-weight: bold; margin-top: 5px; color: #ff9800;"><?= $cantStockCritico ?></div>
            </div>

            <div class="card" style="padding: 20px; border-radius: 12px; border-left: 4px solid #4caf50;">
                <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Facturación de Hoy</div>
                <div style="font-size: 28px; font-weight: bold; margin-top: 5px; color: #4caf50;">$<?= number_format((float)$ingresosHoy, 0, ',', '.') ?></div>
            </div>
        </div>

        <!-- Módulos principales de gestión -->
        <h2 style="font-size: 20px; margin-bottom: 15px;">Gestión de Módulos del Taller</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
            <div class="card" style="padding: 20px; border-radius: 12px;">
                <h3><i class="fa-solid fa-wrench" style="color: #00f3ff;"></i> Órdenes de Trabajo</h3>
                <p style="color: var(--text-muted); font-size: 13px;">Apertura de órdenes, asignación de mecánicos, checklist dinámico y repuestos.</p>
                <a href="../../controllers/orden_trabajo_controller.php?action=listar" style="display: inline-block; padding: 10px 18px; background: var(--accent-gradient); color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 13px;">Ver Órdenes</a>
            </div>

            <div class="card" style="padding: 20px; border-radius: 12px;">
                <h3><i class="fa-solid fa-boxes-stacked" style="color: #ff9800;"></i> Catálogo de Inventario</h3>
                <p style="color: var(--text-muted); font-size: 13px;">Control de repuestos, alertas de stock bajo y actualización de precios.</p>
                <a href="../../controllers/inventario_controller.php?action=listar" style="display: inline-block; padding: 10px 18px; background: #ff9800; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 13px;">Gestionar Inventario</a>
            </div>

            <div class="card" style="padding: 20px; border-radius: 12px;">
                <h3><i class="fa-solid fa-file-invoice-dollar" style="color: #4caf50;"></i> Facturación y Pagos</h3>
                <p style="color: var(--text-muted); font-size: 13px;">Generación de facturas con IVA 19%, registro de pagos y balance diario.</p>
                <a href="../../controllers/factura_controller.php?action=historial" style="display: inline-block; padding: 10px 18px; background: #4caf50; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 13px;">Ver Facturación</a>
            </div>

            <div class="card" style="padding: 20px; border-radius: 12px;">
                <h3><i class="fa-solid fa-robot" style="color: #7964ff;"></i> Chat Técnico IA</h3>
                <p style="color: var(--text-muted); font-size: 13px;">Asistencia técnica instantánea impulsada por la API de Google Gemini.</p>
                <a href="../../controllers/ai_chat_controller.php?action=historial" style="display: inline-block; padding: 10px 18px; background: #7964ff; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 13px;">Abrir Chat IA</a>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>