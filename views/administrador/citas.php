<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || ($_SESSION['user']['rol'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/cita_model.php';
require_once __DIR__ . '/../../models/motocicleta_model.php';

$citaModel = new CitaModel();
$motoModel = new MotocicletaModel();

$mensaje = '';
$tipoAlerta = '';

// Cambiar estado de cita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cambiar_estado') {
    $idCita = (int)($_POST['id_cita'] ?? 0);
    $nuevoEstado = $_POST['nuevo_estado'] ?? '';
    if ($idCita > 0 && !empty($nuevoEstado)) {
        $res = $citaModel->cambiarEstado($idCita, $nuevoEstado);
        if ($res['success']) {
            if ($nuevoEstado === 'confirmada') {
                $mensaje = 'Cita confirmada exitosamente. Se ha creado automáticamente la orden de trabajo para la motocicleta en el panel de órdenes.';
            } else {
                $mensaje = 'Estado de la cita actualizado a "' . ucfirst($nuevoEstado) . '".';
            }
            $tipoAlerta = 'success';
        }
    }
}

$citas = $citaModel->listarTodas();

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <div>
                <h1 style="margin: 0; font-size: 28px; color: var(--text-main);">Gestión de Citas del Taller</h1>
                <p style="color: var(--text-muted); font-size: 14px;">Agenda de mantenimientos y revisiones técnicas programadas</p>
            </div>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alert-auto-dismiss" style="padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: bold; background: <?= $tipoAlerta === 'success' ? 'rgba(16,185,129,0.15)' : 'rgba(255,51,102,0.15)' ?>; color: <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>; border: 1px solid <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <!-- Tabla de Citas -->
        <div class="table-card" style="background: var(--bg-card); padding: 20px; border-radius: 16px; border: 1px solid var(--border-color);">
            <table class="moto-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 12px;">
                        <th style="padding: 12px;">FECHA Y HORA</th>
                        <th style="padding: 12px;">CLIENTE</th>
                        <th style="padding: 12px;">MOTOCICLETA</th>
                        <th style="padding: 12px;">NOTAS / SERVICIO</th>
                        <th style="padding: 12px;">ESTADO</th>
                        <th style="padding: 12px;">ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($citas)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                <i class="fa-solid fa-calendar-xmark" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                                No hay citas programadas actualmente.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($citas as $c): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 14px;">
                                    <strong style="color: var(--accent); font-family: 'Orbitron', sans-serif;"><?= date('d/m/Y', strtotime($c['fecha'])) ?></strong><br>
                                    <span style="font-size: 12px; color: var(--text-muted);"><i class="fa-regular fa-clock"></i> <?= date('h:i A', strtotime($c['hora'])) ?></span>
                                </td>
                                <td style="padding: 14px;">
                                    <strong><?= htmlspecialchars($c['cliente_nombre']) ?></strong><br>
                                    <span style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($c['cliente_telefono']) ?></span>
                                </td>
                                <td style="padding: 14px;">
                                    <strong><?= htmlspecialchars($c['marca'] . ' ' . $c['modelo']) ?></strong><br>
                                    <span style="font-size: 11px; color: var(--accent);"><?= htmlspecialchars($c['placa']) ?></span>
                                </td>
                                <td style="padding: 14px; font-size: 13px; color: var(--text-muted);"><?= htmlspecialchars($c['notas'] ?: 'Revision general') ?></td>
                                <td style="padding: 14px;">
                                    <?php
                                    $badge = 'badge-diagnostico';
                                    if ($c['estado'] === 'confirmada') $badge = 'badge-listo';
                                    if ($c['estado'] === 'cancelada') $badge = 'badge-cancelado';
                                    ?>
                                    <span class="badge <?= $badge ?>"><?= ucfirst($c['estado']) ?></span>
                                </td>
                                <td style="padding: 14px;">
                                    <form method="POST" action="citas.php" style="display: flex; gap: 6px;">
                                        <input type="hidden" name="action" value="cambiar_estado">
                                        <input type="hidden" name="id_cita" value="<?= $c['id'] ?>">
                                        <?php if ($c['estado'] === 'programada'): ?>
                                            <button type="submit" name="nuevo_estado" value="confirmada" class="btn-icon btn-edit" title="Confirmar Cita"><i class="fa-solid fa-check"></i></button>
                                            <button type="submit" name="nuevo_estado" value="cancelada" class="btn-icon btn-delete" title="Cancelar Cita"><i class="fa-solid fa-xmark"></i></button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
