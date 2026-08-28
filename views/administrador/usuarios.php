<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || ($_SESSION['user']['rol'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/usuario_model.php';

$userModel = new UsuarioModel();
$idAdminActual = $_SESSION['id_usuario'];
$mensaje = '';
$tipoAlerta = '';

// Procesar edición de usuario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'editar_usuario') {
    $idUser = (int)($_POST['id_usuario'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $rol = trim($_POST['rol'] ?? 'cliente');
    $nit_cc = trim($_POST['nit_cc'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $ciudad = trim($_POST['ciudad'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($idUser > 0 && !empty($nombre) && !empty($email)) {
        // Verificar si el email ya pertenece a otro usuario
        if ($userModel->emailExiste($email, $idUser)) {
            $mensaje = 'El correo electrónico ya pertenece a otro usuario registrado.';
            $tipoAlerta = 'danger';
        } else {
            $res = $userModel->editarUsuarioAdmin($idUser, [
                'nombre' => $nombre,
                'email' => $email,
                'rol' => $rol,
                'nit_cc' => $nit_cc,
                'telefono' => $telefono,
                'direccion' => $direccion,
                'ciudad' => $ciudad,
                'password' => $password
            ]);
            if ($res) {
                $mensaje = 'Usuario "' . htmlspecialchars($nombre) . '" actualizado exitosamente.';
                $tipoAlerta = 'success';
            } else {
                $mensaje = 'Error al actualizar la información del usuario.';
                $tipoAlerta = 'danger';
            }
        }
    }
}

// Procesar eliminación de usuario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'eliminar_usuario') {
    $idUser = (int)($_POST['id_usuario'] ?? 0);
    if ($idUser > 0) {
        if ($idUser == $idAdminActual) {
            $mensaje = 'No puedes eliminar tu propia cuenta de administrador en sesión.';
            $tipoAlerta = 'warning';
        } else {
            $res = $userModel->eliminarUsuario($idUser);
            if ($res) {
                $mensaje = 'Usuario eliminado de la base de datos correctamente.';
                $tipoAlerta = 'success';
            } else {
                $mensaje = 'Error al intentar eliminar el usuario.';
                $tipoAlerta = 'danger';
            }
        }
    }
}

$todosUsuarios = $userModel->listarTodos();

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <div>
                <h1 style="margin: 0; font-size: 28px; color: var(--text-main);"><i class="fa-solid fa-users" style="color: var(--accent);"></i> Gestión de Usuarios y Personal</h1>
                <p style="color: var(--text-muted); font-size: 14px;">Edita datos, roles y administra las cuentas de Administradores, Mecánicos y Clientes</p>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="crear_vendedor.php" class="btn-electric" style="text-decoration: none;"><i class="fa-solid fa-user-plus"></i> Crear Mecánico/Vendedor</a>
                <a href="crear_admin.php" class="btn-secondary-outline" style="text-decoration: none; padding: 10px 18px; border-radius: 8px; border: 1px solid var(--border-color); color: #fff; font-weight: bold; font-size: 13px;"><i class="fa-solid fa-user-shield"></i> Crear Admin</a>
            </div>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alert-auto-dismiss" style="padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: bold; background: <?= $tipoAlerta === 'success' ? 'rgba(16,185,129,0.15)' : ($tipoAlerta === 'warning' ? 'rgba(245,158,11,0.15)' : 'rgba(255,51,102,0.15)') ?>; color: <?= $tipoAlerta === 'success' ? '#10b981' : ($tipoAlerta === 'warning' ? '#f59e0b' : '#ff3366') ?>; border: 1px solid <?= $tipoAlerta === 'success' ? '#10b981' : ($tipoAlerta === 'warning' ? '#f59e0b' : '#ff3366') ?>;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <!-- Tabla de Usuarios con Editar y Eliminar -->
        <div class="table-card" style="background: var(--bg-card); padding: 20px; border-radius: 16px; border: 1px solid var(--border-color);">
            <table class="moto-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 12px;">
                        <th style="padding: 12px;">NOMBRE</th>
                        <th style="padding: 12px;">CORREO ELECTRÓNICO</th>
                        <th style="padding: 12px;">NIT / C.C.</th>
                        <th style="padding: 12px;">TELÉFONO</th>
                        <th style="padding: 12px;">ROL EN SISTEMA</th>
                        <th style="padding: 12px;">CIUDAD</th>
                        <th style="padding: 12px;">ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($todosUsuarios)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                No hay usuarios registrados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($todosUsuarios as $u): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 14px;">
                                    <strong><?= htmlspecialchars($u['nombre']) ?></strong>
                                </td>
                                <td style="padding: 14px; color: var(--accent);"><?= htmlspecialchars($u['email']) ?></td>
                                <td style="padding: 14px; font-size: 13px; color: var(--text-muted);"><?= htmlspecialchars($u['nit_cc'] ?? 'N/A') ?></td>
                                <td style="padding: 14px; font-size: 13px;"><?= htmlspecialchars($u['telefono'] ?? 'N/A') ?></td>
                                <td style="padding: 14px;">
                                    <?php
                                    $rol = $u['rol'];
                                    $badgeStyle = 'background: rgba(0,243,255,0.15); color: #00f3ff;';
                                    if ($rol === 'admin') $badgeStyle = 'background: rgba(239,68,68,0.15); color: #ef4444;';
                                    if ($rol === 'mecanico') $badgeStyle = 'background: rgba(245,158,11,0.15); color: #f59e0b;';
                                    if ($rol === 'cliente') $badgeStyle = 'background: rgba(16,185,129,0.15); color: #10b981;';
                                    ?>
                                    <span style="padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: bold; text-transform: uppercase; <?= $badgeStyle ?>">
                                        <?= strtoupper($rol) ?>
                                    </span>
                                </td>
                                <td style="padding: 14px; font-size: 13px; color: var(--text-muted);"><?= htmlspecialchars($u['ciudad'] ?? 'N/A') ?></td>
                                <td style="padding: 14px;">
                                    <div style="display: flex; gap: 8px;">
                                        <button onclick="abrirModalEditar(<?= htmlspecialchars(json_encode($u)) ?>)" class="btn-icon btn-edit" title="Editar Usuario"><i class="fa-solid fa-pen"></i></button>
                                        
                                        <?php if ($u['id'] != $idAdminActual): ?>
                                            <form method="POST" action="usuarios.php" onsubmit="return confirm('¿Estás seguro de que deseas eliminar permanentemente a <?= htmlspecialchars($u['nombre']) ?>?')" style="display: inline;">
                                                <input type="hidden" name="action" value="eliminar_usuario">
                                                <input type="hidden" name="id_usuario" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn-icon btn-delete" title="Eliminar Usuario"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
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

<!-- Modal Editar Usuario -->
<div id="modalEditarUsuario" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); z-index: 1000; justify-content: center; align-items: center;">
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 30px; width: 520px; max-width: 90%;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; color: var(--accent);"><i class="fa-solid fa-user-pen"></i> Editar Información de Usuario</h3>
            <button onclick="document.getElementById('modalEditarUsuario').style.display='none'" style="background: transparent; border: none; color: var(--text-muted); font-size: 20px; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="usuarios.php">
            <input type="hidden" name="action" value="editar_usuario">
            <input type="hidden" name="id_usuario" id="edit_user_id">

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Nombre Completo</label>
                <input type="text" name="nombre" id="edit_user_nombre" required style="width: 100%;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div>
                    <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Correo Electrónico</label>
                    <input type="email" name="email" id="edit_user_email" required style="width: 100%;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Rol en Sistema</label>
                    <select name="rol" id="edit_user_rol" required style="width: 100%;">
                        <option value="admin">Administrador</option>
                        <option value="mecanico">Mecánico</option>
                        <option value="cliente">Cliente</option>
                    </select>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div>
                    <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">NIT / C.C.</label>
                    <input type="text" name="nit_cc" id="edit_user_nit_cc" style="width: 100%;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Teléfono</label>
                    <input type="text" name="telefono" id="edit_user_telefono" style="width: 100%;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div>
                    <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Dirección</label>
                    <input type="text" name="direccion" id="edit_user_direccion" style="width: 100%;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Ciudad</label>
                    <input type="text" name="ciudad" id="edit_user_ciudad" style="width: 100%;">
                </div>
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Cambiar Contraseña (Dejar en blanco para mantener la actual)</label>
                <input type="password" name="password" placeholder="Nueva contraseña opcional..." style="width: 100%;">
            </div>

            <button type="submit" class="btn-electric" style="width: 100%;">
                <i class="fa-solid fa-floppy-disk"></i> Guardar Cambios de Usuario
            </button>
        </form>
    </div>
</div>

<script>
function abrirModalEditar(usuario) {
    document.getElementById('edit_user_id').value = usuario.id;
    document.getElementById('edit_user_nombre').value = usuario.nombre;
    document.getElementById('edit_user_email').value = usuario.email;
    document.getElementById('edit_user_rol').value = usuario.rol;
    document.getElementById('edit_user_nit_cc').value = usuario.nit_cc || '';
    document.getElementById('edit_user_telefono').value = usuario.telefono || '';
    document.getElementById('edit_user_direccion').value = usuario.direccion || '';
    document.getElementById('edit_user_ciudad').value = usuario.ciudad || '';
    document.getElementById('modalEditarUsuario').style.display = 'flex';
}
</script>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
