<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/motocicleta_model.php';

$userId = $_SESSION['id_usuario'];
$motoModel = new MotocicletaModel();

$mensaje = '';
$tipoAlerta = '';

// Registrar nueva moto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'registrar_moto') {
    $marca = trim($_POST['marca'] ?? '');
    $modelo = trim($_POST['modelo'] ?? '');
    $anio = (int)($_POST['anio'] ?? date('Y'));
    $placa = trim(strtoupper($_POST['placa'] ?? ''));

    if (!empty($marca) && !empty($modelo) && !empty($placa)) {
        $res = $motoModel->registrarMotocicleta([
            'id_cliente' => $userId,
            'marca' => $marca,
            'modelo' => $modelo,
            'anio' => $anio,
            'placa' => $placa
        ]);
        if ($res['success']) {
            $mensaje = 'Motocicleta ' . $marca . ' ' . $modelo . ' (' . $placa . ') registrada exitosamente.';
            $tipoAlerta = 'success';
        } else {
            $mensaje = $res['message'] ?? 'Error al registrar la motocicleta.';
            $tipoAlerta = 'danger';
        }
    }
}

$motos = $motoModel->obtenerPorCliente($userId);

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <div>
                <h1 style="margin: 0; font-size: 28px; color: var(--text-main);"><i class="fa-solid fa-motorcycle" style="color: var(--accent);"></i> Mi Garaje de Motocicletas</h1>
                <p style="color: var(--text-muted); font-size: 14px;">Gestiona tus motocicletas registradas en el taller ELECTROCHEPE MOTOS</p>
            </div>
            <button onclick="document.getElementById('modalNuevaMoto').style.display='flex'" class="btn-electric">
                <i class="fa-solid fa-plus"></i> Registrar Nueva Moto
            </button>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div style="padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: bold; background: <?= $tipoAlerta === 'success' ? 'rgba(16,185,129,0.15)' : 'rgba(255,51,102,0.15)' ?>; color: <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>; border: 1px solid <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px;">
            <?php if (empty($motos)): ?>
                <div style="grid-column: 1 / -1; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 18px; padding: 50px; text-align: center; color: var(--text-muted);">
                    <i class="fa-solid fa-motorcycle" style="font-size: 54px; color: var(--accent); margin-bottom: 15px;"></i>
                    <h3>No tienes motocicletas registradas.</h3>
                    <p>Haz clic en "Registrar Nueva Moto" para agregar tu vehículo al taller.</p>
                </div>
            <?php else: ?>
                <?php foreach ($motos as $m): ?>
                    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 18px; padding: 24px; text-align: center; position: relative;">
                        <div style="width: 70px; height: 70px; border-radius: 50%; background: rgba(0,243,255,0.1); border: 1px solid rgba(0,243,255,0.3); display: flex; align-items: center; justify-content: center; margin: 0 auto 15px auto; color: var(--accent); font-size: 32px;">
                            <i class="fa-solid fa-motorcycle"></i>
                        </div>
                        <h3 style="margin: 0 0 5px 0; color: var(--text-main); font-size: 20px;"><?= htmlspecialchars($m['marca'] . ' ' . $m['modelo']) ?></h3>
                        <span style="font-family: 'Orbitron', sans-serif; background: rgba(0,243,255,0.15); color: var(--accent); padding: 4px 12px; border-radius: 6px; font-weight: bold; font-size: 13px; display: inline-block; margin-bottom: 15px;">
                            PLACA: <?= htmlspecialchars($m['placa']) ?>
                        </span>
                        <div style="color: var(--text-muted); font-size: 13px;">
                            Año: <strong><?= (int)$m['anio'] ?></strong> | Registrada: <?= date('d/m/Y', strtotime($m['created_at'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Modal Registrar Moto -->
<div id="modalNuevaMoto" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); z-index: 1000; justify-content: center; align-items: center;">
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 30px; width: 450px; max-width: 90%;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; color: var(--accent);"><i class="fa-solid fa-motorcycle"></i> Registrar Mi Moto</h3>
            <button onclick="document.getElementById('modalNuevaMoto').style.display='none'" style="background: transparent; border: none; color: var(--text-muted); font-size: 20px; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="mis_motos.php">
            <input type="hidden" name="action" value="registrar_moto">

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Marca (ej: Yamaha, Honda, Kawasaki)</label>
                <input type="text" name="marca" required style="width: 100%;" placeholder="Yamaha">
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Modelo (ej: MT-09, CB650R, Ninja 400)</label>
                <input type="text" name="modelo" required style="width: 100%;" placeholder="MT-09 SP">
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Año</label>
                <input type="number" name="anio" value="<?= date('Y') ?>" required style="width: 100%;">
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Placa (ej: XYZ12F)</label>
                <input type="text" name="placa" required style="width: 100%; text-transform: uppercase;" placeholder="XYZ12F">
            </div>

            <button type="submit" class="btn-electric" style="width: 100%;">
                <i class="fa-solid fa-check"></i> Guardar Motocicleta
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if (!empty($mensaje) && $tipoAlerta === 'success'): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Cerrar automáticamente la ventana modal flotante de registro de moto
    const modal = document.getElementById('modalNuevaMoto');
    if (modal) modal.style.display = 'none';

    Swal.fire({
        title: '¡Moto Registrada!',
        text: 'La motocicleta se registró correctamente.',
        icon: 'success',
        confirmButtonColor: '#00f3ff',
        confirmButtonText: 'OK'
    });
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
