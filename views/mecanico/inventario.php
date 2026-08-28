<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// El apartado de consultar repuestos para mecánicos ha sido retirado según requerimiento
header("Location: dashboard_mecanico.php");
exit();
