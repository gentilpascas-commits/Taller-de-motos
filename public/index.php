<?php
/**
 * Punto de entrada principal y enrutador base
 * ELECTROCHEPE MOTOS — Taller de Motocicletas y Electromovilidad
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
    <title>ELECTROCHEPE MOTOS | Taller de Motocicletas y Electromovilidad</title>
    <link rel="stylesheet" href="../Styles/temas.css">
    <link rel="stylesheet" href="./css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>
<body class="theme-oscuro">
    <header>
        <div class="logo">
            <div class="logo-badge">
                <i class="fa-solid fa-motorcycle"></i>
            </div>
            <div>
                <h1>ELECTROCHEPE MOTOS</h1>
                <p>GESTIÓN INTEGRAL DE TALLER Y ELECTROMOVILIDAD</p>
            </div>
        </div>
        <nav>
            <ul>
                <li><a href="../views/login.php"><i class="fa-solid fa-right-to-bracket"></i> Iniciar Sesión</a></li>
                <li><a href="../views/register.php"><i class="fa-solid fa-user-plus"></i> Registro de Cliente</a></li>
            </ul>
        </nav>
    </header>

    <main class="hero">
        <div class="hero-content">
            <div class="hero-icon-ring">
                <i class="fa-solid fa-motorcycle"></i>
            </div>
            <h2>POTENCIA Y CONTROL PARA TU TALLER DE MOTOCICLETAS</h2>
            <p>Plataforma avanzada de gestión para talleres de motocicletas. Control en tiempo real de órdenes de trabajo, inventario de repuestos, agenda de citas, facturación y diagnóstico técnico con Inteligencia Artificial.</p>
            <div class="buttons">
                <a href="../views/login.php" class="btn-primary"><i class="fa-solid fa-right-to-bracket"></i> Acceso al Sistema</a>
                <a href="../views/register.php" class="btn-secondary"><i class="fa-solid fa-user-plus"></i> Registrar mi Moto</a>
            </div>
        </div>
    </main>

    <section class="modules">
        <div class="card">
            <div class="card-icon"><i class="fa-solid fa-wrench"></i></div>
            <h3>Órdenes de Trabajo</h3>
            <p>Mantenimientos preventivos, correctivos y reparación de motocicletas con actualización de estado en tiempo real.</p>
        </div>
        <div class="card">
            <div class="card-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
            <h3>Repuestos e Inventario</h3>
            <p>Control exacto de catálogo de repuestos, insumos, lubricantes, baterías y accesorios para motocicletas.</p>
        </div>
        <div class="card">
            <div class="card-icon"><i class="fa-solid fa-robot"></i></div>
            <h3>Asistente Técnico IA</h3>
            <p>Diagnóstico asistido por Inteligencia Artificial para la resolución rápida de fallas mecánicas y eléctricas.</p>
        </div>
        <div class="card">
            <div class="card-icon"><i class="fa-solid fa-calendar-check"></i></div>
            <h3>Citas y Servicios</h3>
            <p>Agendamiento ágil para clientes y optimización del flujo de bahías de servicio en el taller.</p>
        </div>
    </section>

    <footer>
        <p>&copy; <?= date('Y') ?> <strong>ELECTROCHEPE MOTOS</strong> — Todos los derechos reservados. Sistema de Gestión de Taller Mecánico.</p>
    </footer>
</body>
</html>