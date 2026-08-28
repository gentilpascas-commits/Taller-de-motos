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

$id_usuario = $_SESSION['id_usuario'];
$pdo = Database::getConnection();

$mensaje = '';
$tipoAlerta = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'guardar_tema') {
    $nuevoTema = $_POST['tema_preferido'] ?? 'oscuro';
    $stmt = $pdo->prepare("UPDATE usuarios SET tema_preferido = ? WHERE id = ?");
    if ($stmt->execute([$nuevoTema, $id_usuario])) {
        $mensaje = 'Preferencia de tema gráfico actualizada correctamente.';
        $tipoAlerta = 'success';
    }
}

$stmtUser = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmtUser->execute([$id_usuario]);
$userObj = $stmtUser->fetch();

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="margin-bottom: 25px;">
            <h1 style="margin: 0; font-size: 28px; color: var(--accent);"><i class="fa-solid fa-gears"></i> Configuración del Sistema</h1>
            <p style="color: var(--text-muted); font-size: 14px;">Ajustes generales del taller ELECTROCHEPE MOTOS y preferencias visuales</p>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alert-auto-dismiss" style="padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: bold; background: rgba(16,185,129,0.15); color: #10b981; border: 1px solid #10b981;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 25px;">
            <!-- Apariencia y Tema -->
            <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 30px;">
                <h3 style="margin: 0 0 15px 0; color: var(--text-main); font-size: 18px;"><i class="fa-solid fa-palette" style="color: var(--accent);"></i> Apariencia y Tema Visual</h3>
                <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 20px;">Selecciona el modo de color preferido para tu sesión</p>

                <form method="POST" action="configuracion.php">
                    <input type="hidden" name="action" value="guardar_tema">
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; font-size: 12px; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase;">Modo de Tema</label>
                        <select name="tema_preferido" style="width: 100%; padding: 12px;">
                            <option value="oscuro" <?= ($userObj['tema_preferido'] ?? '') === 'oscuro' ? 'selected' : '' ?>>Oscuro Noche (Predeterminado)</option>
                            <option value="twilight" <?= ($userObj['tema_preferido'] ?? '') === 'twilight' ? 'selected' : '' ?>>Twilight Cyberpunk</option>
                            <option value="claro" <?= ($userObj['tema_preferido'] ?? '') === 'claro' ? 'selected' : '' ?>>Día Claro</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-electric" style="width: 100%;">
                        <i class="fa-solid fa-floppy-disk"></i> Aplicar Tema
                    </button>
                </form>
            </div>

            <!-- Información Institucional del Taller -->
            <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 30px;">
                <h3 style="margin: 0 0 15px 0; color: var(--text-main); font-size: 18px;"><i class="fa-solid fa-building" style="color: #ff9800;"></i> Datos de ELECTROCHEPE MOTOS</h3>
                <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 20px;">Información impresa en facturas y comprobantes</p>

                <div style="font-size: 14px; line-height: 1.8; color: var(--text-muted);">
                    <strong style="color: var(--text-main);">Nombre del Taller:</strong> ELECTROCHEPE MOTOS<br>
                    <strong style="color: var(--text-main);">NIT / Registro:</strong> 900.123.456-7<br>
                    <strong style="color: var(--text-main);">Teléfono de Soporte:</strong> (601) 300-123-4567<br>
                    <strong style="color: var(--text-main);">Ubicación:</strong> Bogotá, Colombia<br>
                    <strong style="color: var(--text-main);">IVA por Defecto:</strong> 19% Estándar
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
