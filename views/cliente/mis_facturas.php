<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/factura_model.php';

$userId = $_SESSION['id_usuario'];
$facturaModel = new FacturaModel();
$misFacturas = $facturaModel->listarHistorial($userId);

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="margin-bottom: 25px;">
            <h1 style="margin: 0; font-size: 28px; color: var(--text-main);"><i class="fa-solid fa-receipt" style="color: var(--accent);"></i> Historial de Facturas y Pagos</h1>
            <p style="color: var(--text-muted); font-size: 14px;">Visualiza y descarga en PDF los comprobantes oficiales de mantenimiento, repuestos e IVA (19%) emitidos por el taller</p>
        </div>

        <div class="table-card" style="background: var(--bg-card); padding: 20px; border-radius: 16px; border: 1px solid var(--border-color);">
            <table class="moto-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 12px;">
                        <th style="padding: 12px;">Nº FACTURA</th>
                        <th style="padding: 12px;">MOTOCICLETA</th>
                        <th style="padding: 12px;">FECHA DE EMISIÓN</th>
                        <th style="padding: 12px;">MANO DE OBRA</th>
                        <th style="padding: 12px;">REPUESTOS</th>
                        <th style="padding: 12px;">IVA (19%)</th>
                        <th style="padding: 12px;">TOTAL FACTURADO</th>
                        <th style="padding: 12px;">ESTADO</th>
                        <th style="padding: 12px;">ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($misFacturas)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                <i class="fa-solid fa-file-invoice-dollar" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                                Aún no tienes facturas registradas en el taller.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($misFacturas as $f): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 14px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: var(--accent);">FAC-<?= sprintf('%05d', $f['id']) ?></td>
                                <td style="padding: 14px;">
                                    <strong><?= htmlspecialchars($f['marca'] . ' ' . $f['modelo']) ?></strong><br>
                                    <span style="font-size: 11px; color: var(--accent);"><?= htmlspecialchars($f['placa']) ?></span>
                                </td>
                                <td style="padding: 14px; font-size: 13px; color: var(--text-muted);"><?= date('d/m/Y H:i', strtotime($f['created_at'])) ?></td>
                                <td style="padding: 14px; font-size: 13px;">$<?= number_format((float)$f['desglose_mano_obra'], 0, ',', '.') ?></td>
                                <td style="padding: 14px; font-size: 13px;">$<?= number_format((float)$f['desglose_repuestos'], 0, ',', '.') ?></td>
                                <td style="padding: 14px; font-size: 13px; color: var(--text-muted);">$<?= number_format((float)$f['impuestos'], 0, ',', '.') ?></td>
                                <td style="padding: 14px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: #10b981;">$<?= number_format((float)$f['total'], 0, ',', '.') ?></td>
                                <td style="padding: 14px;">
                                    <span class="badge <?= $f['estado'] === 'pagada' ? 'badge-listo' : 'badge-diagnostico' ?>">
                                        <?= strtoupper($f['estado']) ?>
                                    </span>
                                </td>
                                <td style="padding: 14px;">
                                    <div style="display: flex; gap: 8px;">
                                        <a href="comprobante.php?id=<?= $f['id'] ?>" target="_blank" class="btn-icon btn-secondary-outline" title="Ver Factura en Pantalla"><i class="fa-solid fa-eye"></i></a>
                                        <a href="comprobante.php?id=<?= $f['id'] ?>" target="_blank" class="btn-electric" style="padding: 6px 12px; font-size: 12px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); text-decoration: none;" title="Descargar Factura PDF"><i class="fa-solid fa-file-pdf"></i> PDF</a>
                                    </div>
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
