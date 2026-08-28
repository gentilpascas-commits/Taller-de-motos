<?php
/**
 * Controlador de Edición de Perfil (U.H.19)
 * ELECTROCHEPE MOTOS
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../models/usuario_model.php';

if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$userRole = $_SESSION['user']['rol'] ?? 'cliente';
$userId = $_SESSION['id_usuario'];
$usuarioModel = new UsuarioModel();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $perfil = $usuarioModel->buscarPorId($userId);
    echo json_encode(['success' => true, 'perfil' => $perfil]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $nit_cc = trim($_POST['nit_cc'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $ciudad = trim($_POST['ciudad'] ?? '');

    $perfilActual = $usuarioModel->buscarPorId($userId);

    // U.H.19: Usuario no-admin intenta cambiar su correo -> HTTP 403
    if ($userRole !== 'admin' && !empty($email) && $email !== $perfilActual['email']) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Acceso denegado: Solo administradores pueden modificar la dirección de correo electrónico.']);
        exit();
    }

    $datosActualizar = [
        'nombre' => $nombre,
        'nit_cc' => $nit_cc,
        'telefono' => $telefono,
        'direccion' => $direccion,
        'ciudad' => $ciudad
    ];

    if ($userRole === 'admin' && !empty($email)) {
        if ($usuarioModel->emailExiste($email, $userId)) {
            echo json_encode(['success' => false, 'message' => 'El correo electrónico ya pertenece a otro usuario.']);
            exit();
        }
        $datosActualizar['email'] = $email;
    }

    // Manejo de avatar si se adjunta archivo
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['avatar']['tmp_name'];
        $fileName = basename($_FILES['avatar']['name']);
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($ext, $allowed)) {
            $newFileName = 'avatar_' . $userId . '_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/../public/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            if (move_uploaded_file($fileTmp, $uploadDir . $newFileName)) {
                $datosActualizar['avatar'] = $newFileName;
            }
        }
    }

    $res = $usuarioModel->actualizarPerfil($userId, $datosActualizar);

    if ($res) {
        $_SESSION['user']['nombre'] = $nombre;
        echo json_encode(['success' => true, 'message' => 'Perfil actualizado exitosamente.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar perfil.']);
    }
    exit();
}
