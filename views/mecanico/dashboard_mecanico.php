<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || !in_array($_SESSION['user']['rol'] ?? '', ['admin', 'mecanico'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../configuration/database.php';
$pdo = Database::getConnection();

$mecanicoId = $_SESSION['id_usuario'];
$misOrdenes = $pdo->prepare("SELECT COUNT(*) FROM ordenes_trabajo WHERE id_mecanico = ? AND estado != 'completado'");
$misOrdenes->execute([$mecanicoId]);
$cantMisOrdenes = $misOrdenes->fetchColumn();

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 30px;">
        <div style="margin-bottom: 25px;">
            <h1 style="margin: 0; font-size: 28px; color: var(--accent, #00f3ff);">Panel de Mecánico | ELECTROCHEPE MOTOS</h1>
            <p style="color: var(--text-muted); font-size: 14px;">Gestión de servicios asignados, checklist técnico y consulta de repuestos</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div class="card" style="padding: 20px; border-radius: 12px; border-left: 4px solid #00f3ff;">
                <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Mis Órdenes Asignadas</div>
                <div style="font-size: 36px; font-weight: bold; margin-top: 5px; color: #00f3ff;"><?= $cantMisOrdenes ?></div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
            <div class="card" style="padding: 20px; border-radius: 12px;">
                <h3><i class="fa-solid fa-clipboard-check" style="color: #00f3ff;"></i> Mis Órdenes y Checklist</h3>
                <p style="color: var(--text-muted); font-size: 13px;">Actualiza el progreso %, marca tareas finalizadas y añade repuestos usados a las motos en reparación.</p>
                <a href="../../controllers/orden_trabajo_controller.php?action=listar" style="display: inline-block; padding: 10px 18px; background: var(--accent-gradient); color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 13px;">Ver Mis Órdenes</a>
            </div>

            <div class="card" style="padding: 20px; border-radius: 12px;">
                <h3><i class="fa-solid fa-robot" style="color: #7964ff;"></i> Asistente de Diagnóstico IA</h3>
                <p style="color: var(--text-muted); font-size: 13px;">Consulta torques de apriete, tablas de holgura de válvulas y solución de fallas mecánicas.</p>
                <a href="../../controllers/ai_chat_controller.php?action=historial" style="display: inline-block; padding: 10px 18px; background: #7964ff; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 13px;">Consultar Chat IA</a>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
