<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/cita_model.php';
require_once __DIR__ . '/../../models/motocicleta_model.php';

$userId = $_SESSION['id_usuario'];
$citaModel = new CitaModel();
$motoModel = new MotocicletaModel();

$mensaje = '';
$tipoAlerta = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'agendar') {
    $idMoto = (int)($_POST['id_moto'] ?? 0);
    $fecha = $_POST['fecha'] ?? '';
    $hora = $_POST['hora'] ?? '';
    $notas = trim($_POST['notas'] ?? '');

    if ($idMoto > 0 && !empty($fecha) && !empty($hora)) {
        $res = $citaModel->crearCita([
            'id_cliente' => $userId,
            'id_moto' => $idMoto,
            'fecha' => $fecha,
            'hora' => $hora,
            'notas' => $notas
        ]);
        if ($res['success']) {
            $mensaje = 'Cita agendada exitosamente para el día ' . date('d/m/Y', strtotime($fecha)) . ' a las ' . date('h:i A', strtotime($hora)) . '.';
            $tipoAlerta = 'success';
        } else {
            $mensaje = $res['message'] ?? 'Error al agendar la cita.';
            $tipoAlerta = 'danger';
        }
    } else {
        $mensaje = 'Por favor completa todos los campos requeridos.';
        $tipoAlerta = 'warning';
    }
}

$motos = $motoModel->obtenerPorCliente($userId);

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="margin-bottom: 25px;">
            <h1 style="margin: 0; font-size: 28px; color: var(--text-main);"><i class="fa-solid fa-calendar-plus" style="color: var(--accent);"></i> Agendar Cita de Servicio</h1>
            <p style="color: var(--text-muted); font-size: 14px;">Reserva tu turno de mantenimiento en el taller de Lunes a Sábado (08:00 AM a 06:00 PM)</p>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div style="padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: bold; background: <?= $tipoAlerta === 'success' ? 'rgba(16,185,129,0.15)' : 'rgba(255,51,102,0.15)' ?>; color: <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>; border: 1px solid <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 35px; max-width: 600px;">
            <form method="POST" action="agendar_cita.php">
                <input type="hidden" name="action" value="agendar">

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Selecciona tu Motocicleta</label>
                    <select name="id_moto" required style="width: 100%; padding: 12px;">
                        <option value="">-- Elige una moto de tu garaje --</option>
                        <?php foreach ($motos as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['placa'] . ' - ' . $m['marca'] . ' ' . $m['modelo']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Fecha de Cita</label>
                        <input type="date" name="fecha" min="<?= date('Y-m-d') ?>" required style="width: 100%; padding: 12px;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Hora Estimada</label>
                        <input type="time" name="hora" min="08:00" max="17:00" required style="width: 100%; padding: 12px;">
                    </div>
                </div>

                <div style="margin-bottom: 25px;">
                    <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Servicio Requerido / Observaciones</label>
                    <textarea name="notas" rows="4" style="width: 100%; padding: 12px;" placeholder="Ejemplo: Cambio de aceite, sonido en la cadena, revisión del freno delantero..."></textarea>
                </div>

                <button type="submit" class="btn-electric" style="width: 100%; padding: 16px;">
                    <i class="fa-solid fa-calendar-check"></i> Confirmar Reserva de Cita
                </button>
            </form>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
