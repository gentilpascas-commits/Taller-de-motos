<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || ($_SESSION['user']['rol'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/factura_model.php';
require_once __DIR__ . '/../../models/orden_trabajo_model.php';

$facturaModel = new FacturaModel();
$ordenModel = new OrdenTrabajoModel();

$mensaje = '';
$tipoAlerta = '';

// Generar nueva factura
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generar_factura') {
    $idOrden = (int)($_POST['id_orden'] ?? 0);
    $manoObra = (float)($_POST['mano_obra'] ?? 50000);

    if ($idOrden > 0) {
        $res = $facturaModel->generarFactura($idOrden, $manoObra);
        if ($res['success']) {
            $mensaje = 'Factura FAC-' . sprintf('%05d', $res['id_factura']) . ' generada exitosamente. Total: $' . number_format($res['total'], 0, ',', '.');
            $tipoAlerta = 'success';
        } else {
            $mensaje = $res['message'] ?? 'Error al generar la factura.';
            $tipoAlerta = 'danger';
        }
    } else {
        $mensaje = 'Por favor selecciona una orden de trabajo válida.';
        $tipoAlerta = 'warning';
    }
}

// Editar factura existente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'editar_factura') {
    $idFactura = (int)($_POST['id_factura'] ?? 0);
    $manoObra = (float)($_POST['mano_obra'] ?? 0);
    $repuestosCost = (float)($_POST['repuestos_cost'] ?? 0);
    $estado = $_POST['estado'] ?? 'pendiente';

    if ($idFactura > 0) {
        $res = $facturaModel->editarFactura($idFactura, $manoObra, $repuestosCost, $estado);
        if ($res['success']) {
            $mensaje = 'Factura FAC-' . sprintf('%05d', $idFactura) . ' actualizada correctamente. Nuevo Total: $' . number_format($res['total'], 0, ',', '.');
            $tipoAlerta = 'success';
        } else {
            $mensaje = 'Error al actualizar la factura.';
            $tipoAlerta = 'danger';
        }
    }
}

// Marcar como pagada
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'marcar_pagada') {
    $idFactura = (int)($_POST['id_factura'] ?? 0);
    if ($idFactura > 0) {
        $res = $facturaModel->marcarComoPagada($idFactura);
        if ($res['success']) {
            $mensaje = 'Factura FAC-' . sprintf('%05d', $idFactura) . ' marcada como PAGADA.';
            $tipoAlerta = 'success';
        }
    }
}

$facturas = $facturaModel->listarHistorial();
$balance = $facturaModel->obtenerBalanceDiario();
$ordenesTodas = $ordenModel->listarTodas();

// Filtrar órdenes que aún no tienen factura generada
$pdo = Database::getConnection();
$stmtFacturados = $pdo->query("SELECT id_orden FROM facturas");
$idsFacturados = $stmtFacturados->fetchAll(PDO::FETCH_COLUMN);

$ordenesDisponibles = array_filter($ordenesTodas, function($ord) use ($idsFacturados) {
    return !in_array($ord['id'], $idsFacturados);
});

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <div>
                <h1 style="margin: 0; font-size: 28px; color: var(--text-main);"><i class="fa-solid fa-file-invoice-dollar" style="color: var(--accent);"></i> Facturación y Cobros del Taller</h1>
                <p style="color: var(--text-muted); font-size: 14px;">Generación y edición de facturas, desglose de repuestos, mano de obra e IVA (19%)</p>
            </div>
            <button onclick="document.getElementById('modalGenerarFactura').style.display='flex'" class="btn-electric">
                <i class="fa-solid fa-plus"></i> Generar Nueva Factura
            </button>
        </div>

        <!-- Balance rápido -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div class="card" style="padding: 20px; border-radius: 14px; border-left: 4px solid #10b981; background: var(--bg-card);">
                <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: bold;">Ingresos de Hoy</div>
                <div style="font-size: 28px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: #10b981; margin-top: 4px;">$<?= number_format($balance['ingresos_hoy'], 0, ',', '.') ?></div>
            </div>
            <div class="card" style="padding: 20px; border-radius: 14px; border-left: 4px solid #00f3ff; background: var(--bg-card);">
                <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: bold;">Facturas Pagadas Hoy</div>
                <div style="font-size: 28px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: #00f3ff; margin-top: 4px;"><?= $balance['cantidad_pagadas'] ?></div>
            </div>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alert-auto-dismiss" style="padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: bold; background: <?= $tipoAlerta === 'success' ? 'rgba(16,185,129,0.15)' : ($tipoAlerta === 'warning' ? 'rgba(245,158,11,0.15)' : 'rgba(255,51,102,0.15)') ?>; color: <?= $tipoAlerta === 'success' ? '#10b981' : ($tipoAlerta === 'warning' ? '#f59e0b' : '#ff3366') ?>; border: 1px solid <?= $tipoAlerta === 'success' ? '#10b981' : ($tipoAlerta === 'warning' ? '#f59e0b' : '#ff3366') ?>;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <!-- Tabla de Facturas -->
        <div class="table-card" style="background: var(--bg-card); padding: 20px; border-radius: 16px; border: 1px solid var(--border-color);">
            <table class="moto-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 12px;">
                        <th style="padding: 12px;">Nº FACTURA</th>
                        <th style="padding: 12px;">CLIENTE</th>
                        <th style="padding: 12px;">MOTOCICLETA</th>
                        <th style="padding: 12px;">SUBTOTAL</th>
                        <th style="padding: 12px;">IVA 19%</th>
                        <th style="padding: 12px;">TOTAL</th>
                        <th style="padding: 12px;">ESTADO</th>
                        <th style="padding: 12px;">ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($facturas)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                <i class="fa-solid fa-file-invoice-dollar" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                                No se han emitido facturas aún. Haz clic en "Generar Nueva Factura" para facturar un servicio.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($facturas as $f): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 14px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: var(--accent);">FAC-<?= sprintf('%05d', $f['id']) ?></td>
                                <td style="padding: 14px;">
                                    <strong><?= htmlspecialchars($f['cliente_nombre']) ?></strong><br>
                                    <span style="font-size: 11px; color: var(--text-muted);">NIT/CC: <?= htmlspecialchars($f['nit_cc'] ?? 'N/A') ?></span>
                                </td>
                                <td style="padding: 14px;">
                                    <strong><?= htmlspecialchars($f['marca'] . ' ' . $f['modelo']) ?></strong><br>
                                    <span style="font-size: 11px; color: var(--accent);"><?= htmlspecialchars($f['placa']) ?></span>
                                </td>
                                <td style="padding: 14px; font-size: 13px;">$<?= number_format((float)($f['desglose_mano_obra'] + $f['desglose_repuestos']), 0, ',', '.') ?></td>
                                <td style="padding: 14px; font-size: 13px; color: var(--text-muted);">$<?= number_format((float)$f['impuestos'], 0, ',', '.') ?></td>
                                <td style="padding: 14px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: #10b981;">$<?= number_format((float)$f['total'], 0, ',', '.') ?></td>
                                <td style="padding: 14px;">
                                    <span class="badge <?= $f['estado'] === 'pagada' ? 'badge-listo' : 'badge-diagnostico' ?>">
                                        <?= strtoupper($f['estado']) ?>
                                    </span>
                                </td>
                                <td style="padding: 14px;">
                                    <div style="display: flex; gap: 8px;">
                                        <button onclick="abrirModalEditarFactura(<?= htmlspecialchars(json_encode($f)) ?>)" class="btn-icon btn-edit" title="Editar Factura"><i class="fa-solid fa-pen"></i></button>
                                        
                                        <?php if ($f['estado'] !== 'pagada'): ?>
                                            <form method="POST" action="facturas.php" style="display: inline;">
                                                <input type="hidden" name="action" value="marcar_pagada">
                                                <input type="hidden" name="id_factura" value="<?= $f['id'] ?>">
                                                <button type="submit" class="btn-icon btn-edit" style="background: rgba(16,185,129,0.15); color: #10b981;" title="Marcar como Pagada"><i class="fa-solid fa-dollar-sign"></i></button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="comprobante.php?id=<?= $f['id'] ?>" target="_blank" class="btn-icon btn-secondary-outline" title="Ver Comprobante"><i class="fa-solid fa-print"></i></a>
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

<!-- Modal Generar Nueva Factura -->
<div id="modalGenerarFactura" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); z-index: 1000; justify-content: center; align-items: center;">
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 30px; width: 520px; max-width: 90%;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; color: var(--accent);"><i class="fa-solid fa-file-invoice-dollar"></i> Generar Nueva Factura</h3>
            <button onclick="document.getElementById('modalGenerarFactura').style.display='none'" style="background: transparent; border: none; color: var(--text-muted); font-size: 20px; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="facturas.php">
            <input type="hidden" name="action" value="generar_factura">

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Seleccionar Orden de Trabajo</label>
                <select name="id_orden" required style="width: 100%; padding: 12px;">
                    <option value="">-- Elige una orden para facturar --</option>
                    <?php foreach ($ordenesDisponibles as $ord): ?>
                        <option value="<?= $ord['id'] ?>">#<?= sprintf('%04d', $ord['id']) ?> - <?= htmlspecialchars($ord['placa'] . ' (' . $ord['cliente_nombre'] . ')') ?> - Repuestos: $<?= number_format((float)$ord['total'], 0, ',', '.') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Costo de Mano de Obra ($ COP)</label>
                <input type="number" step="1000" name="mano_obra" value="50000" min="0" required style="width: 100%; padding: 12px;" placeholder="50000">
                <span style="font-size: 11px; color: var(--text-muted); display: block; margin-top: 4px;">El IVA (19%) se calculará automáticamente sobre el subtotal.</span>
            </div>

            <button type="submit" class="btn-electric" style="width: 100%; padding: 14px;">
                <i class="fa-solid fa-check"></i> Emitir Factura
            </button>
        </form>
    </div>
</div>

<!-- Modal Editar Factura -->
<div id="modalEditarFactura" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); z-index: 1000; justify-content: center; align-items: center;">
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 30px; width: 500px; max-width: 90%;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; color: var(--accent);"><i class="fa-solid fa-pen-to-square"></i> Editar Factura</h3>
            <button onclick="document.getElementById('modalEditarFactura').style.display='none'" style="background: transparent; border: none; color: var(--text-muted); font-size: 20px; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="facturas.php">
            <input type="hidden" name="action" value="editar_factura">
            <input type="hidden" name="id_factura" id="edit_factura_id">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div>
                    <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Mano de Obra ($)</label>
                    <input type="number" step="1000" name="mano_obra" id="edit_mano_obra" min="0" required style="width: 100%;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Costos Repuestos ($)</label>
                    <input type="number" step="1000" name="repuestos_cost" id="edit_repuestos_cost" min="0" required style="width: 100%;">
                </div>
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Estado de la Factura</label>
                <select name="estado" id="edit_estado" required style="width: 100%;">
                    <option value="pendiente">PENDIENTE</option>
                    <option value="pagada">PAGADA</option>
                </select>
            </div>

            <button type="submit" class="btn-electric" style="width: 100%; padding: 14px;">
                <i class="fa-solid fa-floppy-disk"></i> Guardar Cambios
            </button>
        </form>
    </div>
</div>

<script>
function abrirModalEditarFactura(factura) {
    document.getElementById('edit_factura_id').value = factura.id;
    document.getElementById('edit_mano_obra').value = factura.desglose_mano_obra;
    document.getElementById('edit_repuestos_cost').value = factura.desglose_repuestos;
    document.getElementById('edit_estado').value = factura.estado;
    document.getElementById('modalEditarFactura').style.display = 'flex';
}
</script>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
