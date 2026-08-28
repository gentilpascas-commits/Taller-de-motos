<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/motocicleta_model.php';
require_once __DIR__ . '/../../models/cita_model.php';

$userId = $_SESSION['id_usuario'];
$userName = $_SESSION['user']['nombre'] ?? 'Cliente';

$motoModel = new MotocicletaModel();
$motos = $motoModel->obtenerPorCliente($userId);

$citaModel = new CitaModel();
$citas = $citaModel->obtenerPorCliente($userId);

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 30px;">
        <div style="margin-bottom: 25px;">
            <h1 style="margin: 0; font-size: 28px; color: var(--accent, #00f3ff);">Bienvenido, <?= htmlspecialchars($userName) ?> | ELECTROCHEPE MOTOS</h1>
            <p style="color: var(--text-muted); font-size: 14px;">Portal de cliente para seguimiento de motocicletas, citas y facturación</p>
        </div>

        <!-- U.H.06: Consulta de Motos del Cliente -->
        <div style="margin-bottom: 35px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h2 style="font-size: 20px; margin: 0;"><i class="fa-solid fa-motorcycle" style="color: #00f3ff;"></i> Mis Motocicletas</h2>
                <button onclick="document.getElementById('modalRegisterMoto').style.display='flex'" style="background: var(--accent-gradient); color: #fff; border: none; padding: 10px 18px; border-radius: 8px; font-weight: bold; cursor: pointer;">
                    <i class="fa-solid fa-plus"></i> Registrar Nueva Moto
                </button>
            </div>

            <?php if (empty($motos)): ?>
                <!-- U.H.06: Banner amigable sin motos registradas -->
                <div class="card" style="padding: 30px; text-align: center; border-radius: 12px; border: 2px dashed #00f3ff;">
                    <i class="fa-solid fa-motorcycle" style="font-size: 48px; color: #00f3ff; margin-bottom: 15px;"></i>
                    <h3 style="margin: 0 0 10px 0;">Aún no tienes motocicletas registradas</h3>
                    <p style="color: var(--text-muted); max-width: 500px; margin: 0 auto 20px auto;">Registra tu primera moto para agendar citas de mantenimiento y consultar el historial de reparaciones en tiempo real.</p>
                    <button onclick="document.getElementById('modalRegisterMoto').style.display='flex'" style="background: var(--accent-gradient); color: #fff; border: none; padding: 12px 24px; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 15px;">
                        <i class="fa-solid fa-plus"></i> Registrar Mi Primera Moto
                    </button>
                </div>
            <?php else: ?>
                <!-- Tarjetas responsivas con info técnica -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
                    <?php foreach ($motos as $m): ?>
                        <div class="card" style="padding: 20px; border-radius: 12px; position: relative;">
                            <div style="font-size: 12px; background: rgba(0,243,255,0.1); color: #00f3ff; padding: 4px 10px; border-radius: 20px; width: fit-content; font-weight: bold; margin-bottom: 10px;">
                                PLACA: <?= htmlspecialchars($m['placa']) ?>
                            </div>
                            <h3 style="margin: 0 0 5px 0; font-size: 20px;"><?= htmlspecialchars($m['marca'] . ' ' . $m['modelo']) ?></h3>
                            <p style="color: var(--text-muted); font-size: 14px; margin: 0 0 15px 0;">Año: <?= htmlspecialchars($m['anio']) ?></p>
                            <a href="agendar_cita.php" style="display: block; text-align: center; padding: 8px 12px; background: rgba(255,255,255,0.05); color: var(--text-main); text-decoration: none; border-radius: 6px; font-size: 13px; font-weight: 600;">
                                Agendar Mantenimiento
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Citas Recientes -->
        <div class="card" style="padding: 25px; border-radius: 12px; margin-bottom: 30px;">
            <h2 style="font-size: 18px; margin-top: 0;"><i class="fa-solid fa-calendar-check" style="color: #7964ff;"></i> Mis Citas de Mantenimiento</h2>
            <?php if (empty($citas)): ?>
                <p style="color: var(--text-muted); font-size: 14px;">No tienes citas programadas actualmente.</p>
            <?php else: ?>
                <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 1px solid var(--border-color);">
                            <th style="padding: 10px;">Moto</th>
                            <th style="padding: 10px;">Fecha</th>
                            <th style="padding: 10px;">Hora</th>
                            <th style="padding: 10px;">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($citas as $c): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 10px;"><?= htmlspecialchars($c['marca'] . ' ' . $c['modelo'] . ' (' . $c['placa'] . ')') ?></td>
                                <td style="padding: 10px;"><?= htmlspecialchars($c['fecha']) ?></td>
                                <td style="padding: 10px;"><?= htmlspecialchars($c['hora']) ?></td>
                                <td style="padding: 10px;">
                                    <span style="padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: bold; background: <?= $c['estado'] === 'confirmada' ? '#4caf50' : ($c['estado'] === 'cancelada' ? '#ff4d4d' : '#ff9800') ?>; color: #fff;">
                                        <?= strtoupper($c['estado']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Modal para Registrar Moto (U.H.05) -->
<div id="modalRegisterMoto" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.7); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:var(--bg-card, #12161f); color:var(--text-main, #fff); padding:30px; border-radius:12px; width:90%; max-width:450px; border:1px solid var(--border-color);">
        <h3 style="margin-top:0;">Registrar Nueva Motocicleta</h3>
        <form id="formAddMoto">
            <div style="margin-bottom:15px;">
                <label style="font-size:13px;">Marca *</label>
                <input type="text" id="motoMarca" required style="width:100%; padding:10px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-main); color:#fff; box-sizing:border-box;">
            </div>
            <div style="margin-bottom:15px;">
                <label style="font-size:13px;">Modelo *</label>
                <input type="text" id="motoModelo" required style="width:100%; padding:10px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-main); color:#fff; box-sizing:border-box;">
            </div>
            <div style="margin-bottom:15px;">
                <label style="font-size:13px;">Año *</label>
                <input type="number" id="motoAnio" value="2023" required style="width:100%; padding:10px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-main); color:#fff; box-sizing:border-box;">
            </div>
            <div style="margin-bottom:20px;">
                <label style="font-size:13px;">Placa Única *</label>
                <input type="text" id="motoPlaca" placeholder="Ej: XYZ-89F" required style="width:100%; padding:10px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-main); color:#fff; box-sizing:border-box; text-transform:uppercase;">
            </div>
            <div style="display:flex; gap:10px; justify-content:flex-end;">
                <button type="button" onclick="document.getElementById('modalRegisterMoto').style.display='none'" style="padding:10px 16px; border:none; border-radius:6px; background:#444; color:#fff; cursor:pointer;">Cancelar</button>
                <button type="submit" style="padding:10px 16px; border:none; border-radius:6px; background:var(--accent-gradient); color:#fff; font-weight:bold; cursor:pointer;">Guardar Moto</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('formAddMoto').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData();
        formData.append('action', 'registrar');
        formData.append('marca', document.getElementById('motoMarca').value);
        formData.append('modelo', document.getElementById('motoModelo').value);
        formData.append('anio', document.getElementById('motoAnio').value);
        formData.append('placa', document.getElementById('motoPlaca').value);

        fetch('../../controllers/motocicleta_controller.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Cerrar automáticamente la ventana flotante de registro de moto
                document.getElementById('modalRegisterMoto').style.display = 'none';
                
                Swal.fire({
                    title: '¡Moto Registrada!',
                    text: 'La motocicleta se registró correctamente.',
                    icon: 'success',
                    confirmButtonColor: '#00f3ff',
                    confirmButtonText: 'OK'
                }).then(() => location.reload());
            } else {
                Swal.fire('Error al Registrar', data.message || 'No se pudo guardar la moto.', 'error');
            }
        });
    });
</script>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
