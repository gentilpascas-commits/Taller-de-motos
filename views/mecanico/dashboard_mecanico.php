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
            <h1 style="margin: 0; font-size: 28px; color: var(--accent, #00f3ff);"><i class="fa-solid fa-wrench"></i> Panel de Mecánico | ELECTROCHEPE MOTOS</h1>
            <p style="color: var(--text-muted); font-size: 14px;">Gestión de servicios asignados, checklist técnico y diagnóstico asistido por IA</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div class="card" style="padding: 20px; border-radius: 12px; border-left: 4px solid #00f3ff; background: var(--bg-card);">
                <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase; font-weight: bold;">Mis Órdenes Asignadas Activas</div>
                <div style="font-size: 36px; font-weight: bold; font-family: 'Orbitron', sans-serif; margin-top: 5px; color: #00f3ff;"><?= $cantMisOrdenes ?></div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
            <div class="card" style="padding: 24px; border-radius: 16px; background: var(--bg-card); border: 1px solid var(--border-color);">
                <h3><i class="fa-solid fa-clipboard-check" style="color: #00f3ff;"></i> Mis Órdenes y Checklist</h3>
                <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 20px;">Actualiza el progreso %, marca tareas finalizadas y asigna repuestos a las motos en reparación.</p>
                <a href="mis_ordenes.php" class="btn-electric" style="text-decoration: none; display: inline-block;">Ver Mis Órdenes</a>
            </div>

            <div class="card" style="padding: 24px; border-radius: 16px; background: var(--bg-card); border: 1px solid var(--border-color);">
                <h3><i class="fa-solid fa-robot" style="color: #7964ff;"></i> Asistente de Diagnóstico IA</h3>
                <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 20px;">Consulta torques de apriete, tablas de holgura de válvulas y solución de fallas mecánicas.</p>
                <a href="chat_ia.php" class="btn-electric" style="background: #7964ff; text-decoration: none; display: inline-block;">Consultar Chat IA</a>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
