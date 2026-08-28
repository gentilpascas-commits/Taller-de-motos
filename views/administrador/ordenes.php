<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || ($_SESSION['user']['rol'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/orden_trabajo_model.php';
require_once __DIR__ . '/../../models/motocicleta_model.php';
require_once __DIR__ . '/../../models/usuario_model.php';

$ordenModel = new OrdenTrabajoModel();
$motoModel = new MotocicletaModel();
$userModel = new UsuarioModel();

$mensaje = '';
$tipoAlerta = '';

// Manejo de formulario para crear nueva orden
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'crear_orden') {
    $idMoto = (int)($_POST['id_moto'] ?? 0);
    $idMecanico = (int)($_POST['id_mecanico'] ?? 0);
    $diagnostico = trim($_POST['diagnostico'] ?? '');

    if ($idMoto > 0 && !empty($diagnostico)) {
        $res = $ordenModel->crearOrden([
            'id_moto' => $idMoto,
            'id_mecanico' => $idMecanico > 0 ? $idMecanico : null,
            'diagnostico' => $diagnostico
        ]);
        if ($res['success']) {
            $mensaje = 'Orden de trabajo #' . $res['id_orden'] . ' creada exitosamente.';
            $tipoAlerta = 'success';
        } else {
            $mensaje = $res['message'] ?? 'Error al crear la orden de trabajo.';
            $tipoAlerta = 'danger';
        }
    } else {
        $mensaje = 'Por favor selecciona la motocicleta e ingresa el diagnóstico inicial.';
        $tipoAlerta = 'warning';
    }
}

$ordenes = $ordenModel->listarTodas();
$motos = $motoModel->listarTodas();
$mecanicos = $userModel->listarPorRol('mecanico');

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <div>
                <h1 style="margin: 0; font-size: 28px; color: var(--text-main);">Órdenes de Trabajo de Motocicletas</h1>
                <p style="color: var(--text-muted); font-size: 14px;">Gestión de mantenimientos, reparaciones y asignación de técnicos</p>
            </div>
            <button onclick="document.getElementById('modalNuevaOrden').style.display='flex'" class="btn-electric">
                <i class="fa-solid fa-plus"></i> Nueva Orden de Trabajo
            </button>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div style="padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: bold; background: <?= $tipoAlerta === 'success' ? 'rgba(16,185,129,0.15)' : 'rgba(255,51,102,0.15)' ?>; color: <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>; border: 1px solid <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <!-- Tabla de Ordenes -->
        <div class="table-card" style="background: var(--bg-card); padding: 20px; border-radius: 16px; border: 1px solid var(--border-color);">
            <table class="moto-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 12px;">
                        <th style="padding: 12px;">Nº ORDEN</th>
                        <th style="padding: 12px;">MOTOCICLETA</th>
                        <th style="padding: 12px;">CLIENTE</th>
                        <th style="padding: 12px;">MECÁNICO</th>
                        <th style="padding: 12px;">ESTADO</th>
                        <th style="padding: 12px;">PROGRESO</th>
                        <th style="padding: 12px;">TOTAL</th>
                        <th style="padding: 12px;">FECHA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ordenes)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                <i class="fa-solid fa-clipboard-list" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                                No hay órdenes de trabajo registradas actualmente.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ordenes as $ord): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 14px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: var(--accent);">#<?= sprintf('%04d', $ord['id']) ?></td>
                                <td style="padding: 14px;">
                                    <strong><?= htmlspecialchars($ord['marca'] . ' ' . $ord['modelo']) ?></strong><br>
                                    <span style="font-size: 11px; color: var(--accent);"><?= htmlspecialchars($ord['placa']) ?></span>
                                </td>
                                <td style="padding: 14px;"><?= htmlspecialchars($ord['cliente_nombre']) ?></td>
                                <td style="padding: 14px;"><?= htmlspecialchars($ord['mecanico_nombre'] ?? 'Sin asignar') ?></td>
                                <td style="padding: 14px;">
                                    <?php
                                    $badgeClass = 'badge-diagnostico';
                                    $estadoLabel = 'Pendiente';
                                    if ($ord['estado'] === 'en_progreso') {
                                        $badgeClass = 'badge-reparacion';
                                        $estadoLabel = 'En Proceso';
                                    } elseif ($ord['estado'] === 'completado') {
                                        $badgeClass = 'badge-listo';
                                        $estadoLabel = 'Completado';
                                    }
                                    ?>
                                    <span class="badge <?= $badgeClass ?>"><?= $estadoLabel ?></span>
                                </td>
                                <td style="padding: 14px;">
                                    <div style="width: 100px; background: var(--input-bg); height: 8px; border-radius: 4px; overflow: hidden;">
                                        <div style="width: <?= (int)$ord['progreso'] ?>%; background: var(--accent); height: 100%;"></div>
                                    </div>
                                    <span style="font-size: 11px; color: var(--text-muted);"><?= (int)$ord['progreso'] ?>%</span>
                                </td>
                                <td style="padding: 14px; font-weight: bold; font-family: 'Orbitron', sans-serif;">$<?= number_format((float)$ord['total'], 0, ',', '.') ?></td>
                                <td style="padding: 14px; font-size: 12px; color: var(--text-muted);"><?= date('d/m/Y H:i', strtotime($ord['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- Modal Nueva Orden -->
<div id="modalNuevaOrden" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); z-index: 1000; justify-content: center; align-items: center;">
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 30px; width: 500px; max-width: 90%;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; color: var(--accent);"><i class="fa-solid fa-wrench"></i> Nueva Orden de Trabajo</h3>
            <button onclick="document.getElementById('modalNuevaOrden').style.display='none'" style="background: transparent; border: none; color: var(--text-muted); font-size: 20px; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="ordenes.php">
            <input type="hidden" name="action" value="crear_orden">

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Seleccionar Motocicleta</label>
                <select name="id_moto" required style="width: 100%;">
                    <option value="">-- Elige una moto --</option>
                    <?php foreach ($motos as $m): ?>
                        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['placa'] . ' - ' . $m['marca'] . ' ' . $m['modelo'] . ' (' . $m['cliente_nombre'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Asignar Mecánico</label>
                <select name="id_mecanico" style="width: 100%;">
                    <option value="">-- Sin asignar por ahora --</option>
                    <?php foreach ($mecanicos as $mec): ?>
                        <option value="<?= $mec['id'] ?>"><?= htmlspecialchars($mec['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Diagnóstico Inicial y Motivo de Ingreso</label>
                <textarea name="diagnostico" rows="4" required style="width: 100%;" placeholder="Describe la falla reportada o mantenimiento requerido..."></textarea>
            </div>

            <button type="submit" class="btn-electric" style="width: 100%;">
                <i class="fa-solid fa-check"></i> Crear Orden de Trabajo
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
