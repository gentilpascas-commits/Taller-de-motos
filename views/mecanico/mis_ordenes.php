<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || !in_array($_SESSION['user']['rol'] ?? '', ['admin', 'mecanico'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/orden_trabajo_model.php';
require_once __DIR__ . '/../../models/repuesto_model.php';

$ordenModel = new OrdenTrabajoModel();
$repuestoModel = new RepuestoModel();
$mecanicoId = $_SESSION['id_usuario'];

$mensaje = '';
$tipoAlerta = '';

// Manejo POST: Aceptar Orden de Trabajo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'aceptar_orden') {
    $idOrden = (int)($_POST['id_orden'] ?? 0);
    if ($idOrden > 0) {
        $res = $ordenModel->aceptarOrdenMecanico($idOrden, $mecanicoId);
        if ($res['success']) {
            $mensaje = $res['message'];
            $tipoAlerta = 'success';
        } else {
            $mensaje = $res['message'];
            $tipoAlerta = 'danger';
        }
    }
}

// Actualizar checklist y estado de orden
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'actualizar_checklist') {
    $idOrden = (int)($_POST['id_orden'] ?? 0);
    $nuevoEstado = $_POST['nuevo_estado'] ?? null;
    
    $ordenActual = $ordenModel->obtenerPorId($idOrden);
    if ($ordenActual) {
        $checklist = $ordenActual['checklist'] ?? [];
        foreach ($checklist as &$item) {
            $itemId = $item['id'];
            $item['completado'] = isset($_POST['item_' . $itemId]);
        }
        
        $res = $ordenModel->actualizarChecklistYEstado($idOrden, $checklist, $nuevoEstado);
        if ($res['success']) {
            $mensaje = 'Checklist y progreso (' . $res['progreso'] . '%) actualizados.';
            $tipoAlerta = 'success';
        }
    }
}

// Agregar repuesto a orden
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'agregar_repuesto') {
    $idOrden = (int)($_POST['id_orden'] ?? 0);
    $idRepuesto = (int)($_POST['id_repuesto'] ?? 0);
    $cantidad = (int)($_POST['cantidad'] ?? 1);

    if ($idOrden > 0 && $idRepuesto > 0 && $cantidad > 0) {
        $res = $ordenModel->agregarRepuestoAOrden($idOrden, $idRepuesto, $cantidad);
        if ($res['success']) {
            $mensaje = 'Repuesto agregado a la orden. Nuevo total: $' . number_format($res['total_orden'], 0, ',', '.');
            $tipoAlerta = 'success';
        } else {
            $mensaje = $res['message'] ?? 'Error al agregar repuesto.';
            $tipoAlerta = 'danger';
        }
    }
}

$misOrdenes = $ordenModel->listarTodas(['id_mecanico' => $mecanicoId]);
$ordenesDisponibles = $ordenModel->listarTodas(['estado' => 'pendiente']);
// Filtrar órdenes pendientes que aún no tienen mecánico asignado
$ordenesPendientesDisponibles = array_filter($ordenesDisponibles, function($o) {
    return empty($o['id_mecanico']);
});

$repuestos = $repuestoModel->listarTodos();

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="margin-bottom: 25px;">
            <h1 style="margin: 0; font-size: 28px; color: var(--text-main);"><i class="fa-solid fa-wrench" style="color: var(--accent);"></i> Panel Técnico de Mantenimiento</h1>
            <p style="color: var(--text-muted); font-size: 14px;">Aceptación de órdenes pendientes de citas, checklist de reparación e insumos del taller</p>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alert-auto-dismiss" style="padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: bold; background: <?= $tipoAlerta === 'success' ? 'rgba(16,185,129,0.15)' : 'rgba(255,51,102,0.15)' ?>; color: <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>; border: 1px solid <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <!-- Sección de Órdenes Pendientes Disponibles en Taller (Citas Confirmadas / Sin Asignar) -->
        <div style="margin-bottom: 40px;">
            <h2 style="font-size: 20px; color: #10b981; margin-bottom: 15px;">
                <i class="fa-solid fa-hand-holding-hand"></i> Órdenes de Trabajo Disponibles para Aceptar (<?= count($ordenesPendientesDisponibles) ?>)
            </h2>

            <?php if (empty($ordenesPendientesDisponibles)): ?>
                <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; padding: 20px; text-align: center; color: var(--text-muted); font-size: 13px;">
                    No hay nuevas órdenes de trabajo sin asignar pendientes en el taller.
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px;">
                    <?php foreach ($ordenesPendientesDisponibles as $ordDisp): ?>
                        <div style="background: var(--bg-card); border: 2px dashed #10b981; border-radius: 16px; padding: 20px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                <span style="font-family: 'Orbitron', sans-serif; font-size: 16px; font-weight: bold; color: #10b981;">#<?= sprintf('%04d', $ordDisp['id']) ?></span>
                                <span class="badge badge-diagnostico">DISPONIBLE</span>
                            </div>
                            <h4 style="margin: 0 0 5px 0; font-size: 15px; color: var(--text-main);"><?= htmlspecialchars($ordDisp['marca'] . ' ' . $ordDisp['modelo']) ?></h4>
                            <p style="color: var(--accent); font-size: 12px; font-weight: bold; margin-bottom: 10px;">PLACA: <?= htmlspecialchars($ordDisp['placa']) ?> | Cliente: <?= htmlspecialchars($ordDisp['cliente_nombre']) ?></p>
                            <div style="background: var(--input-bg); border-radius: 8px; padding: 10px; font-size: 12px; color: var(--text-muted); margin-bottom: 15px;">
                                <?= htmlspecialchars($ordDisp['diagnostico']) ?>
                            </div>
                            <form method="POST" action="mis_ordenes.php">
                                <input type="hidden" name="action" value="aceptar_orden">
                                <input type="hidden" name="id_orden" value="<?= $ordDisp['id'] ?>">
                                <button type="submit" class="btn-electric" style="width: 100%; background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 10px; font-size: 13px;">
                                    <i class="fa-solid fa-check-double"></i> Aceptar Orden de Trabajo
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sección de Mis Órdenes en Mantenimiento -->
        <h2 style="font-size: 20px; color: var(--text-main); margin-bottom: 15px;">
            <i class="fa-solid fa-clipboard-check" style="color: var(--accent);"></i> Mis Órdenes de Mantenimiento Asignadas (<?= count($misOrdenes) ?>)
        </h2>

        <?php if (empty($misOrdenes)): ?>
            <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 40px; text-align: center; color: var(--text-muted);">
                <i class="fa-solid fa-wrench" style="font-size: 48px; color: var(--accent); margin-bottom: 15px;"></i>
                <h3>No tienes órdenes de trabajo actualmente en mantenimiento.</h3>
                <p style="font-size: 13px;">Acepta alguna de las órdenes disponibles arriba para iniciar el trabajo técnico.</p>
            </div>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 25px;">
                <?php foreach ($misOrdenes as $ord): ?>
                    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 18px; padding: 24px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <span style="font-family: 'Orbitron', sans-serif; font-size: 18px; font-weight: bold; color: var(--accent);">#<?= sprintf('%04d', $ord['id']) ?></span>
                            <span class="badge <?= $ord['estado'] === 'completado' ? 'badge-listo' : 'badge-reparacion' ?>">
                                <?= strtoupper($ord['estado']) ?>
                            </span>
                        </div>

                        <h4 style="margin: 0 0 5px 0; color: var(--text-main); font-size: 16px;"><?= htmlspecialchars($ord['marca'] . ' ' . $ord['modelo']) ?></h4>
                        <p style="color: var(--accent); font-size: 12px; font-weight: bold; margin-bottom: 15px;">PLACA: <?= htmlspecialchars($ord['placa']) ?> | Cliente: <?= htmlspecialchars($ord['cliente_nombre']) ?></p>

                        <div style="background: var(--input-bg); border-radius: 10px; padding: 12px; font-size: 13px; color: var(--text-muted); margin-bottom: 20px;">
                            <strong>Diagnóstico Inicial:</strong><br>
                            <?= htmlspecialchars($ord['diagnostico']) ?>
                        </div>

                        <!-- Checklist Form -->
                        <form method="POST" action="mis_ordenes.php" style="margin-bottom: 20px;">
                            <input type="hidden" name="action" value="actualizar_checklist">
                            <input type="hidden" name="id_orden" value="<?= $ord['id'] ?>">

                            <h5 style="margin: 0 0 10px 0; font-size: 13px; color: var(--text-muted); text-transform: uppercase;">Checklist de Tareas:</h5>
                            <?php if (!empty($ord['checklist'])): ?>
                                <?php foreach ($ord['checklist'] as $item): ?>
                                    <label style="display: flex; align-items: center; gap: 10px; font-size: 13px; margin-bottom: 8px; cursor: pointer; color: var(--text-main);">
                                        <input type="checkbox" name="item_<?= $item['id'] ?>" <?= !empty($item['completado']) ? 'checked' : '' ?> style="accent-color: var(--accent);">
                                        <span style="<?= !empty($item['completado']) ? 'text-decoration: line-through; color: var(--text-muted);' : '' ?>"><?= htmlspecialchars($item['tarea']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <div style="display: flex; gap: 10px; margin-top: 15px;">
                                <button type="submit" name="nuevo_estado" value="en_progreso" class="btn-electric" style="flex: 1; padding: 8px 12px; font-size: 12px;">Guardar Avance</button>
                                <button type="submit" name="nuevo_estado" value="completado" class="btn-secondary-outline" style="flex: 1; padding: 8px 12px; font-size: 12px; border: 1px solid #10b981; color: #10b981;">Completar Orden</button>
                            </div>
                        </form>

                        <!-- Repuestos agregados -->
                        <div style="border-top: 1px solid var(--border-color); margin-top: 15px; padding-top: 15px;">
                            <form method="POST" action="mis_ordenes.php" style="display: flex; gap: 8px;">
                                <input type="hidden" name="action" value="agregar_repuesto">
                                <input type="hidden" name="id_orden" value="<?= $ord['id'] ?>">

                                <select name="id_repuesto" required style="flex: 2; font-size: 12px; padding: 6px;">
                                    <option value="">+ Agregar Repuesto</option>
                                    <?php foreach ($repuestos as $rep): ?>
                                        <option value="<?= $rep['id'] ?>"><?= htmlspecialchars($rep['nombre']) ?> ($<?= number_format($rep['precio'], 0, ',', '.') ?>) - Stock: <?= $rep['stock'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="number" name="cantidad" value="1" min="1" style="width: 60px; font-size: 12px; padding: 6px;">
                                <button type="submit" class="btn-electric" style="padding: 6px 12px; font-size: 12px;">+</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
