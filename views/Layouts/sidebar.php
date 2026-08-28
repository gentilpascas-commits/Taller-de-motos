<?php
$currentRole = $_SESSION['user']['rol'] ?? 'cliente';
?>
<aside class="sidebar">
    <ul style="list-style: none; padding: 0; margin: 0;">
        <?php if ($currentRole === 'admin'): ?>
            <li><a href="dashboar_admi.php" class="nav-link"><i class="fa-solid fa-gauge-high"></i> Panel Principal</a></li>
            <li><a href="ordenes.php" class="nav-link"><i class="fa-solid fa-wrench"></i> Órdenes de Trabajo</a></li>
            <li><a href="inventario.php" class="nav-link"><i class="fa-solid fa-boxes-stacked"></i> Inventario Repuestos</a></li>
            <li><a href="citas.php" class="nav-link"><i class="fa-solid fa-calendar-check"></i> Gestión de Citas</a></li>
            <li><a href="facturas.php" class="nav-link"><i class="fa-solid fa-file-invoice-dollar"></i> Facturación</a></li>
            <li><a href="reportes.php" class="nav-link"><i class="fa-solid fa-chart-line"></i> Reportes y KPIs</a></li>
            <li><a href="usuarios.php" class="nav-link"><i class="fa-solid fa-users"></i> Clientes y Staff</a></li>
            <li><a href="chat_ia.php" class="nav-link"><i class="fa-solid fa-robot"></i> Asistente IA Taller</a></li>
        <?php elseif ($currentRole === 'mecanico'): ?>
            <li><a href="dashboard_mecanico.php" class="nav-link"><i class="fa-solid fa-gauge-high"></i> Panel Mecánico</a></li>
            <li><a href="mis_ordenes.php" class="nav-link"><i class="fa-solid fa-wrench"></i> Órdenes Mantenimiento</a></li>
            <li><a href="citas.php" class="nav-link"><i class="fa-solid fa-calendar-days"></i> Citas del Taller</a></li>
            <li><a href="chat_ia.php" class="nav-link"><i class="fa-solid fa-robot"></i> Diagnosticador IA</a></li>
        <?php else: ?>
            <li><a href="dashboard_cliente.php" class="nav-link"><i class="fa-solid fa-gauge-high"></i> Mi Panel</a></li>
            <li><a href="mis_motos.php" class="nav-link"><i class="fa-solid fa-motorcycle"></i> Mis Motocicletas</a></li>
            <li><a href="agendar_cita.php" class="nav-link"><i class="fa-solid fa-calendar-plus"></i> Agendar Servicio</a></li>
            <li><a href="mis_facturas.php" class="nav-link"><i class="fa-solid fa-receipt"></i> Mis Facturas</a></li>
            <li><a href="perfil.php" class="nav-link"><i class="fa-solid fa-user-gear"></i> Mi Perfil</a></li>
        <?php endif; ?>
    </ul>
</aside>

<style>
    .sidebar {
        width: 250px;
        min-height: calc(100vh - 67px);
        float: left;
        padding: 20px 0;
        box-sizing: border-box;
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }
    .nav-link {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 24px;
        text-decoration: none;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.25s ease;
        border-left: 3px solid transparent;
    }
    .nav-link i {
        font-size: 16px;
        width: 20px;
        text-align: center;
    }
</style>
