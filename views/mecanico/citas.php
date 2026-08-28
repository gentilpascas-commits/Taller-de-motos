<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || !in_array($_SESSION['user']['rol'] ?? '', ['admin', 'mecanico'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/cita_model.php';

$citaModel = new CitaModel();
$citas = $citaModel->listarTodas();

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="margin-bottom: 25px;">
            <h1 style="margin: 0; font-size: 28px; color: var(--text-main);"><i class="fa-solid fa-calendar-days" style="color: var(--accent);"></i> Citas de Servicio del Taller</h1>
            <p style="color: var(--text-muted); font-size: 14px;">Programación de revisiones y mantenimiento preventivo</p>
        </div>

        <div class="table-card" style="background: var(--bg-card); padding: 20px; border-radius: 16px; border: 1px solid var(--border-color);">
            <table class="moto-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 12px;">
                        <th style="padding: 12px;">FECHA Y HORA</th>
                        <th style="padding: 12px;">CLIENTE</th>
                        <th style="padding: 12px;">MOTOCICLETA</th>
                        <th style="padding: 12px;">NOTAS TÉCNICAS</th>
                        <th style="padding: 12px;">ESTADO</th>
                    </tr>
                </thead>
                <tbody>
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
                                <span class="badge <?= $c['estado'] === 'confirmada' ? 'badge-listo' : 'badge-diagnostico' ?>"><?= ucfirst($c['estado']) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
