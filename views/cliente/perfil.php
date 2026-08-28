<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/usuario_model.php';

$userId = $_SESSION['id_usuario'];
$userModel = new UsuarioModel();
$usuario = $userModel->obtenerPorId($userId);

$mensaje = '';
$tipoAlerta = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'actualizar_perfil') {
    $nombre = trim($_POST['nombre'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $ciudad = trim($_POST['ciudad'] ?? '');

    if (!empty($nombre)) {
        $res = $userModel->actualizarPerfil($userId, [
            'nombre' => $nombre,
            'nit_cc' => $usuario['nit_cc'] ?? '',
            'telefono' => $telefono,
            'direccion' => $direccion,
            'ciudad' => $ciudad
        ]);
        if ($res) {
            $_SESSION['user']['nombre'] = $nombre;
            $usuario = $userModel->obtenerPorId($userId);
            $mensaje = 'Datos de perfil actualizados exitosamente.';
            $tipoAlerta = 'success';
        }
    }
}

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="margin-bottom: 25px;">
            <h1 style="margin: 0; font-size: 28px; color: var(--text-main);"><i class="fa-solid fa-user-gear" style="color: var(--accent);"></i> Configuración de Mi Perfil</h1>
            <p style="color: var(--text-muted); font-size: 14px;">Administra tus datos personales y de facturación</p>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alert-auto-dismiss" style="padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: bold; background: <?= $tipoAlerta === 'success' ? 'rgba(16,185,129,0.15)' : 'rgba(255,51,102,0.15)' ?>; color: <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>; border: 1px solid <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 35px; max-width: 650px;">
            <form method="POST" action="perfil.php">
                <input type="hidden" name="action" value="actualizar_perfil">

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Nombre Completo</label>
                    <input type="text" name="nombre" value="<?= htmlspecialchars($usuario['nombre'] ?? '') ?>" required style="width: 100%; padding: 12px;">
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Correo Electrónico (No editable)</label>
                    <input type="email" value="<?= htmlspecialchars($usuario['email'] ?? '') ?>" disabled style="width: 100%; padding: 12px; opacity: 0.6; cursor: not-allowed;">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">NIT / C.C. (No editable)</label>
                        <input type="text" value="<?= htmlspecialchars($usuario['nit_cc'] ?? '') ?>" disabled style="width: 100%; padding: 12px; opacity: 0.6; cursor: not-allowed;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Teléfono de Contacto</label>
                        <input type="text" name="telefono" value="<?= htmlspecialchars($usuario['telefono'] ?? '') ?>" required style="width: 100%; padding: 12px;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 25px;">
                    <div>
                        <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Dirección de Residencia</label>
                        <input type="text" name="direccion" value="<?= htmlspecialchars($usuario['direccion'] ?? '') ?>" required style="width: 100%; padding: 12px;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Ciudad</label>
                        <input type="text" name="ciudad" value="<?= htmlspecialchars($usuario['ciudad'] ?? '') ?>" required style="width: 100%; padding: 12px;">
                    </div>
                </div>

                <button type="submit" class="btn-electric" style="width: 100%; padding: 16px;">
                    <i class="fa-solid fa-floppy-disk"></i> Guardar Cambios en Mi Perfil
                </button>
            </form>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
