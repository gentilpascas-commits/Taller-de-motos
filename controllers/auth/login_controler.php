<?php
/**
 * Controlador de Iniciar Sesión (U.H.01)
 * ELECTROCHEPE MOTOS
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../models/usuario_model.php';
require_once __DIR__ . '/../../configuration/jwt_helper.php';

// Aceptar peticiones POST o redireccionar si GET
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../views/login.php');
    exit();
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$isJson = isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;

// 1. Validar campos vacíos
if (empty($email) || empty($password)) {
    if ($isJson) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios']);
        exit();
    }
    header('Location: ../../views/login.php?error=campos');
    exit();
}

$modelo = new UsuarioModel();
$usuario = $modelo->buscarPorEmail($email);

// 2. Credenciales incorrectas -> Alerta roja genérica
if (!$usuario || !password_verify($password, $usuario['password_hash'])) {
    if ($isJson) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Correo o contraseña incorrectos']);
        exit();
    }
    header('Location: ../../views/login.php?error=credenciales');
    exit();
}

// 3. Emisión de Token JWT
$tokenPayload = [
    'id' => $usuario['id'],
    'nombre' => $usuario['nombre'],
    'email' => $usuario['email'],
    'rol' => $usuario['rol']
];

$jwtToken = JWTHelper::generateToken($tokenPayload);

// Configurar Sesión PHP
$_SESSION['id_usuario'] = $usuario['id'];
$_SESSION['user'] = $tokenPayload;
$_SESSION['jwt_token'] = $jwtToken;

// Determinación de redirección por rol
$redirectUrl = '../../views/cliente/dashboard_cliente.php';
if ($usuario['rol'] === 'admin') {
    $redirectUrl = '../../views/administrador/dashboar_admi.php';
} elseif ($usuario['rol'] === 'mecanico') {
    $redirectUrl = '../../views/mecanico/dashboard_mecanico.php';
}

if ($isJson) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Login exitoso',
        'token' => $jwtToken,
        'redirect' => $redirectUrl,
        'user' => $tokenPayload
    ]);
    exit();
}

header("Location: {$redirectUrl}");
exit();