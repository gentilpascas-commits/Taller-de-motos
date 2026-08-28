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
    <title>ELECTROCHEPE MOTOS | Taller y Electromovilidad</title>
    <link rel="stylesheet" href="../../Styles/temas.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <style>
        .top-navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 30px;
            background: var(--bg-header, #0e1320);
            border-bottom: 1px solid var(--border-color, #1e293b);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            position: sticky;
            top: 0;
            z-index: 90;
        }
        .top-navbar .brand {
            font-family: 'Orbitron', 'Montserrat', sans-serif;
            font-size: 20px;
            font-weight: 900;
            color: var(--accent, #00f3ff);
            display: flex;
            align-items: center;
            gap: 12px;
            letter-spacing: 0.05em;
            text-shadow: 0 0 12px rgba(0, 243, 255, 0.4);
            text-decoration: none;
        }
        .top-navbar .brand i {
            font-size: 24px;
        }
        .top-navbar .user-menu {
            display: flex;
            align-items: center;
            gap: 22px;
        }
        .theme-select-box {
            background: var(--input-bg, #161e31);
            color: var(--text-main, #fff);
            border: 1px solid var(--border-color, #1e293b);
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            outline: none;
            transition: all 0.2s ease;
        }
        .theme-select-box:hover {
            border-color: var(--accent, #00f3ff);
        }
        .user-badge {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(255, 255, 255, 0.03);
            padding: 6px 14px 6px 6px;
            border-radius: 30px;
            border: 1px solid var(--border-color, #1e293b);
        }
        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--accent-gradient, linear-gradient(135deg, #00f3ff 0%, #0077ff 100%));
            color: #000;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 15px;
            box-shadow: 0 0 10px rgba(0, 243, 255, 0.3);
        }
        .logout-link {
            color: var(--danger, #ff3366);
            font-size: 18px;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(255, 51, 102, 0.1);
            border: 1px solid rgba(255, 51, 102, 0.2);
            transition: all 0.2s ease;
        }
        .logout-link:hover {
            background: var(--danger, #ff3366);
            color: #ffffff;
            box-shadow: 0 0 15px rgba(255, 51, 102, 0.4);
        }
    </style>
</head>
<?php aplicarConfiguracionEstilos(); ?>
<div class="top-navbar">
    <a href="#" class="brand">
        <i class="fa-solid fa-motorcycle"></i> ELECTROCHEPE MOTOS
    </a>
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
                <div style="font-weight:700; font-size:13px;"><?= htmlspecialchars($usuarioSesion['nombre'] ?? '') ?></div>
                <div style="font-size:10px; color:var(--text-muted); text-transform:uppercase; font-weight:700;"><?= htmlspecialchars($usuarioSesion['rol'] ?? '') ?></div>
            </div>
        </div>

        <a href="../../controllers/auth/logout.php" title="Cerrar Sesión" class="logout-link">
            <i class="fa-solid fa-power-off"></i>
        </a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const themeSelector = document.getElementById('themeSelector');
    if (themeSelector) {
        // Sincronizar el valor inicial del select con la clase activa del body
        if (document.body.classList.contains('theme-twilight')) themeSelector.value = 'twilight';
        else if (document.body.classList.contains('theme-claro')) themeSelector.value = 'claro';
        else if (document.body.classList.contains('theme-sistema')) themeSelector.value = 'sistema';
        else themeSelector.value = 'oscuro';

        // Cambiar dinámicamente el tema visual en tiempo real
        themeSelector.addEventListener('change', function() {
            const selectedTheme = this.value;
            document.body.className = 'theme-' + selectedTheme;

            // Guardar preferencia de tema en la base de datos de forma transparente
            const formData = new FormData();
            formData.append('action', 'guardar_tema');
            formData.append('tema_preferido', selectedTheme);
            fetch('../administrador/configuracion.php', { method: 'POST', body: formData }).catch(() => {});
        });
    }
});
</script>
