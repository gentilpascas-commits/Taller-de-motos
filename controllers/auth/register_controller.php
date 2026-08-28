<?php
/**
 * Controlador de Registro de Cliente (U.H.02)
 * ELECTROCHEPE MOTOS
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../models/usuario_model.php';
require_once __DIR__ . '/../../configuration/jwt_helper.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../views/register.php");
    exit();
}

$nombre = trim($_POST["nombre"] ?? '');
$email = trim($_POST["email"] ?? '');
$password = $_POST["password"] ?? '';
$confirmar = $_POST["confirmar"] ?? '';
$nit_cc = trim($_POST["nit_cc"] ?? '');
$telefono = trim($_POST["telefono"] ?? '');
$direccion = trim($_POST["direccion"] ?? '');
$ciudad = trim($_POST["ciudad"] ?? '');

$isJson = isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;

// 1. Validar campos de facturación y contacto obligatorios (U.H.02)
if (empty($nombre) || empty($email) || empty($password) || empty($nit_cc) || empty($telefono) || empty($direccion) || empty($ciudad)) {
    $msg = 'Todos los datos de facturación (NIT/C.C., teléfono, dirección, ciudad) son obligatorios.';
    if ($isJson) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $msg]);
        exit();
    }
    header('Location: ../../views/register.php?error=facturacion');
    exit();
}

// 2. Validar contraseñas coincidentes
if ($password !== $confirmar) {
    $msg = 'Las contraseñas no coinciden.';
    if ($isJson) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $msg]);
        exit();
    }
    header('Location: ../../views/register.php?error=password');
    exit();
}

$usuarioModel = new UsuarioModel();

// 3. Validar email único
if ($usuarioModel->emailExiste($email)) {
    $msg = 'El correo electrónico ya se encuentra registrado.';
    if ($isJson) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $msg]);
        exit();
    }
    header('Location: ../../views/register.php?error=correo');
    exit();
}

// 4. Registrar Cliente (encriptación bcrypt interna)
$datosCliente = [
    'nombre' => $nombre,
    'email' => $email,
    'password' => $password,
    'nit_cc' => $nit_cc,
    'telefono' => $telefono,
    'direccion' => $direccion,
    'ciudad' => $ciudad
];

$nuevoId = $usuarioModel->registrarCliente($datosCliente);

if ($nuevoId) {
    // U.H.02: Inicia sesión automáticamente tras registro y emite JWT token
    $tokenPayload = [
        'id' => $nuevoId,
        'nombre' => $nombre,
        'email' => $email,
        'rol' => 'cliente'
    ];
    $jwtToken = JWTHelper::generateToken($tokenPayload);

    $_SESSION['id_usuario'] = $nuevoId;
    $_SESSION['user'] = $tokenPayload;
    $_SESSION['jwt_token'] = $jwtToken;

    $redirectHeader = '../../views/cliente/dashboard_cliente.php';
    $redirectJs = 'cliente/dashboard_cliente.php';

    if ($isJson) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Registro e inicio de sesión exitosos',
            'token' => $jwtToken,
            'redirect' => $redirectJs
        ]);
        exit();
    }

    header("Location: {$redirectHeader}");
    exit();
} else {
    $msg = 'Error de base de datos al crear la cuenta.';
    if ($isJson) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $msg]);
        exit();
    }
    header('Location: ../../views/register.php?error=db');
    exit();
}
