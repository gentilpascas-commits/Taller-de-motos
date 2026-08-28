<?php
/**
 * Punto de entrada principal y enrutador base
 * ELECTROCHEPE MOTOS
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../configuration/load_config.php';
require_once __DIR__ . '/../configuration/jwt_helper.php';

// Si ya hay una sesión activa con JWT válido, redirigir a su panel correspondiente
if (isset($_SESSION['id_usuario']) && isset($_SESSION['user']['rol'])) {
    $rol = $_SESSION['user']['rol'];
    if ($rol === 'admin') {
        header("Location: ../views/administrador/dashboar_admi.php");
        exit();
    } elseif ($rol === 'mecanico') {
        header("Location: ../views/mecanico/dashboard_mecanico.php");
        exit();
    } elseif ($rol === 'cliente') {
        header("Location: ../views/cliente/dashboard_cliente.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ELECTROCHEPE MOTOS | Sistema de Gestión de Taller</title>
    <link rel="stylesheet" href="../Styles/temas.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <style>
        .hero {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 80vh;
            text-align: center;
            padding: 40px 20px;
        }
        .hero h1 {
            font-size: 3.2rem;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #00f3ff 0%, #0077ff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero p {
            font-size: 1.2rem;
            max-width: 650px;
            color: var(--text-muted, #8b949e);
            margin-bottom: 30px;
        }
        .btn-group {
            display: flex;
            gap: 20px;
        }
        .btn {
            padding: 14px 28px;
            border-radius: 8px;
            font-weight: bold;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .btn-primary {
            background: linear-gradient(135deg, #6f2dbd 0%, #b5179e 100%);
            color: #fff;
        }
        .btn-secondary {
            background: transparent;
            border: 2px solid #00f3ff;
            color: #00f3ff;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,243,255,0.2);
        }
    </style>
</head>
<body class="theme-oscuro">
    <div class="hero">
        <i class="fa-solid fa-motorcycle" style="font-size: 72px; color: #00f3ff; margin-bottom: 20px;"></i>
        <h1>ELECTROCHEPE MOTOS</h1>
        <p>Sistema de gestión integral para taller mecánico de motocicletas. Control de órdenes de trabajo, inventario, citas, facturación y asistencia con IA.</p>
        <div class="btn-group">
            <a href="../views/login.php" class="btn btn-primary"><i class="fa-solid fa-right-to-bracket"></i> Iniciar Sesión</a>
            <a href="../views/register.php" class="btn btn-secondary"><i class="fa-solid fa-user-plus"></i> Registrarse</a>
        </div>
    </div>
</body>
</html>