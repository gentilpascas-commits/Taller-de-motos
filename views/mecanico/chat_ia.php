<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || !in_array($_SESSION['user']['rol'] ?? '', ['admin', 'mecanico'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../administrador/chat_ia.php';
