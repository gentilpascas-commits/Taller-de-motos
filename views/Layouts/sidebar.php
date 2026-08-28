<?php
$currentRole = $_SESSION['user']['rol'] ?? 'cliente';
?>
<aside class="sidebar" style="width: 240px; min-height: calc(100vh - 67px); float: left; padding: 20px 0;">
    <ul style="list-style: none; padding: 0; margin: 0;">
        <?php if ($currentRole === 'admin'): ?>
            <li><a href="../administrador/dashboar_admi.php" class="nav-link"><i class="fa-solid fa-gauge"></i> Panel Principal</a></li>
            <li><a href="../administrador/ordenes.php" class="nav-link"><i class="fa-solid fa-wrench"></i> Órdenes de Trabajo</a></li>
            <li><a href="../administrador/inventario.php" class="nav-link"><i class="fa-solid fa-boxes-stacked"></i> Inventario</a></li>
            <li><a href="../administrador/citas.php" class="nav-link"><i class="fa-solid fa-calendar-check"></i> Gestión de Citas</a></li>
            <li><a href="../administrador/facturas.php" class="nav-link"><i class="fa-solid fa-file-invoice-dollar"></i> Facturación</a></li>
            <li><a href="../administrador/reportes.php" class="nav-link"><i class="fa-solid fa-chart-line"></i> Reportes y KPIs</a></li>
            <li><a href="../administrador/usuarios.php" class="nav-link"><i class="fa-solid fa-users"></i> Clientes y Staff</a></li>
            <li><a href="../administrador/chat_ia.php" class="nav-link"><i class="fa-solid fa-robot"></i> Asistente IA</a></li>
        <?php elseif ($currentRole === 'mecanico'): ?>
            <li><a href="../mecanico/dashboard_mecanico.php" class="nav-link"><i class="fa-solid fa-gauge"></i> Panel Mecánico</a></li>
            <li><a href="../mecanico/mis_ordenes.php" class="nav-link"><i class="fa-solid fa-wrench"></i> Mis Órdenes</a></li>
            <li><a href="../mecanico/inventario.php" class="nav-link"><i class="fa-solid fa-boxes-stacked"></i> Consultar Inventario</a></li>
            <li><a href="../mecanico/citas.php" class="nav-link"><i class="fa-solid fa-calendar-days"></i> Citas del Taller</a></li>
            <li><a href="../mecanico/chat_ia.php" class="nav-link"><i class="fa-solid fa-robot"></i> Chat Técnico IA</a></li>
        <?php else: ?>
            <li><a href="../cliente/dashboard_cliente.php" class="nav-link"><i class="fa-solid fa-gauge"></i> Mi Panel</a></li>
            <li><a href="../cliente/mis_motos.php" class="nav-link"><i class="fa-solid fa-motorcycle"></i> Mis Motocicletas</a></li>
            <li><a href="../cliente/agendar_cita.php" class="nav-link"><i class="fa-solid fa-calendar-plus"></i> Agendar Cita</a></li>
            <li><a href="../cliente/mis_facturas.php" class="nav-link"><i class="fa-solid fa-receipt"></i> Mis Facturas</a></li>
            <li><a href="../cliente/perfil.php" class="nav-link"><i class="fa-solid fa-user-gear"></i> Mi Perfil</a></li>
        <?php endif; ?>
    </ul>
</aside>
<style>
    .nav-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 24px;
        color: var(--text-main, #e6edf3);
        text-decoration: none;
        font-size: 14px;
        transition: all 0.2s ease;
    }
    .nav-link:hover {
        background: rgba(0, 243, 255, 0.1);
        color: var(--accent, #00f3ff);
    }
</style>
