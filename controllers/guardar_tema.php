<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../models/usuario_model.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['id_usuario'])) {
    $tema = trim($_POST['tema'] ?? 'oscuro');
    $validos = ['oscuro', 'twilight', 'claro', 'sistema'];
    if (in_array($tema, $validos)) {
        $usuarioModel = new UsuarioModel();
        $usuarioModel->actualizarPerfil($_SESSION['id_usuario'], [
            'nombre' => $_SESSION['user']['nombre'] ?? '',
            'nit_cc' => null,
            'telefono' => null,
            'direccion' => null,
            'ciudad' => null,
            'tema_preferido' => $tema
        ]);
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit();
    }
}

header('Content-Type: application/json');
echo json_encode(['success' => false]);
exit();
