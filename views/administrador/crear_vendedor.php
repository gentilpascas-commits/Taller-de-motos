<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../configuration/load_config.php';

// Protección de acceso
$userRol = strtolower($_SESSION['user']['rol'] ?? ($_SESSION['rol'] ?? ''));
if ((!isset($_SESSION['id_usuario']) && !isset($_SESSION['usuario'])) || !in_array($userRol, ['admin', 'administrador'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/usuario_model.php';

$mensaje = '';
$tipoAlerta = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? '');
    $email = trim($_POST["email"] ?? '');
    $password = $_POST["password"] ?? '';
    $nit_cc = trim($_POST["nit_cc"] ?? '');
    $telefono = trim($_POST["telefono"] ?? '');
    $direccion = trim($_POST["direccion"] ?? '');
    $ciudad = trim($_POST["ciudad"] ?? '');
    $rol = trim($_POST["rol"] ?? 'mecanico');

    if (!empty($nombre) && !empty($email) && !empty($password)) {
        $usuarioModel = new UsuarioModel();
        if ($usuarioModel->emailExiste($email)) {
            $mensaje = "El correo electrónico ya se encuentra registrado.";
            $tipoAlerta = "danger";
        } else {
            $res = $usuarioModel->crearUsuarioStaff([
                'nombre' => $nombre,
                'email' => $email,
                'password' => $password,
                'rol' => $rol,
                'nit_cc' => $nit_cc,
                'telefono' => $telefono,
                'direccion' => $direccion,
                'ciudad' => $ciudad
            ]);
            if ($res) {
                $mensaje = "Personal (" . strtoupper($rol) . ") registrado exitosamente.";
                $tipoAlerta = "success";
            } else {
                $mensaje = "Error al registrar el usuario en la base de datos.";
                $tipoAlerta = "danger";
            }
        }
    } else {
        $mensaje = "Por favor completa los campos obligatorios (*).";
        $tipoAlerta = "warning";
    }
}

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="margin-bottom: 25px;">
            <h1 style="margin: 0; font-size: 28px; color: var(--accent);"><i class="fa-solid fa-user-plus"></i> Registrar Personal del Taller</h1>
            <p style="color: var(--text-muted); font-size: 14px;">Crear una nueva cuenta de Mecánico o Personal con acceso al sistema</p>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alert-auto-dismiss" style="padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: bold; background: <?= $tipoAlerta === 'success' ? 'rgba(16,185,129,0.15)' : 'rgba(255,51,102,0.15)' ?>; color: <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>; border: 1px solid <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 35px; max-width: 650px;">
            <form method="POST" action="crear_vendedor.php">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Nombre Completo *</label>
                    <input type="text" name="nombre" required style="width: 100%; padding: 12px;" placeholder="Ej: Carlos Pérez">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Correo Electrónico *</label>
                        <input type="email" name="email" required style="width: 100%; padding: 12px;" placeholder="mecanico@electrochepe.com">
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Rol Asignado *</label>
                        <select name="rol" required style="width: 100%; padding: 12px;">
                            <option value="mecanico">Mecánico de Taller</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Cédula / Documento</label>
                        <input type="text" name="nit_cc" style="width: 100%; padding: 12px;" placeholder="1098765432">
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Teléfono de Contacto</label>
                        <input type="text" name="telefono" style="width: 100%; padding: 12px;" placeholder="3109876543">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Dirección</label>
                        <input type="text" name="direccion" style="width: 100%; padding: 12px;" placeholder="Carrera 15 # 40-10">
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Ciudad</label>
                        <input type="text" name="ciudad" value="Bogotá" style="width: 100%; padding: 12px;">
                    </div>
                </div>

                <div style="margin-bottom: 25px;">
                    <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Contraseña de Acceso *</label>
                    <input type="password" name="password" required style="width: 100%; padding: 12px;" placeholder="Mecanico123!">
                </div>

                <div style="display: flex; gap: 15px;">
                    <button type="submit" class="btn-electric" style="flex: 2; padding: 14px;">
                        <i class="fa-solid fa-check"></i> Registrar Personal
                    </button>
                    <a href="usuarios.php" class="btn-secondary-outline" style="flex: 1; text-align: center; text-decoration: none; padding: 14px; border-radius: 12px; border: 1px solid var(--border-color); color: var(--text-muted); font-weight: bold;">
                        Cancelar
                    </a>
                </div>
            </form>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
