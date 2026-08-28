<?php
/**
 * Controlador de Cierre de Sesión (U.H.03)
 * ELECTROCHEPE MOTOS
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$_SESSION = array();

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

$reason = $_GET['reason'] ?? '';
$redirect = "../../views/login.php";
if ($reason === 'inactividad') {
    $redirect .= "?error=inactividad";
}

header("Location: {$redirect}");
exit();
