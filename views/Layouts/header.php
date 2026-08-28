<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../configuration/load_config.php';

$usuarioSesion = $_SESSION['user'] ?? null;
if (!$usuarioSesion) {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ELECTROCHEPE MOTOS</title>
    <link rel="stylesheet" href="../../Styles/temas.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <style>
        .top-navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 30px;
            background: var(--bg-card, #12161f);
            border-bottom: 1px solid var(--border-color, #1e2638);
        }
        .top-navbar .brand {
            font-size: 20px;
            font-weight: 800;
            color: var(--accent, #00f3ff);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .top-navbar .user-menu {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .theme-select-box {
            background: var(--bg-main, #0a0c10);
            color: var(--text-main, #fff);
            border: 1px solid var(--border-color, #1e2638);
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
        }
        .user-badge {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--accent, #00f3ff);
            color: #000;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
    </style>
</head>
<?php aplicarConfiguracionEstilos(); ?>
<div class="top-navbar">
    <div class="brand">
        <i class="fa-solid fa-motorcycle"></i> ELECTROCHEPE MOTOS
    </div>
    <div class="user-menu">
        <!-- U.H.04: Selector de Tema Visual -->
        <select id="themeSelector" class="theme-select-box">
            <option value="oscuro">🌙 Oscuro Noche</option>
            <option value="twilight">🌌 Twilight</option>
            <option value="claro">☀️ Día Claro</option>
            <option value="sistema">💻 Sistema (Auto)</option>
        </select>

        <div class="user-badge">
            <div class="user-avatar">
                <?= strtoupper(substr($usuarioSesion['nombre'] ?? 'U', 0, 1)) ?>
            </div>
            <div>
                <div style="font-weight:600; font-size:14px;"><?= htmlspecialchars($usuarioSesion['nombre'] ?? '') ?></div>
                <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase;"><?= htmlspecialchars($usuarioSesion['rol'] ?? '') ?></div>
            </div>
        </div>

        <a href="../../controllers/auth/logout.php" title="Cerrar Sesión" style="color:#ff4d4d; font-size:18px; text-decoration:none;">
            <i class="fa-solid fa-power-off"></i>
        </a>
    </div>
</div>
