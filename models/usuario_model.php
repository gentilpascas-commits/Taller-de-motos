<?php
/**
 * Modelo de Usuario
 * ELECTROCHEPE MOTOS
 */

require_once __DIR__ . '/../configuration/database.php';

class UsuarioModel {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function buscarPorEmail($email) {
        $stmt = $this->pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function buscarPorId($id) {
        $stmt = $this->pdo->prepare("SELECT id, nombre, email, rol, nit_cc, telefono, direccion, ciudad, avatar, tema_preferido, created_at FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function obtenerPorId($id) {
        return $this->buscarPorId($id);
    }

    public function emailExiste($email, $excludeId = null) {
        if ($excludeId) {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE email = ? AND id != ?");
            $stmt->execute([$email, $excludeId]);
        } else {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
        }
        return $stmt->fetchColumn() > 0;
    }

    public function registrarCliente($datos) {
        $hash = password_hash($datos['password'], PASSWORD_BCRYPT);
        $stmt = $this->pdo->prepare("
            INSERT INTO usuarios (nombre, email, password_hash, rol, nit_cc, telefono, direccion, ciudad) 
            VALUES (?, ?, ?, 'cliente', ?, ?, ?, ?)
        ");
        $success = $stmt->execute([
            $datos['nombre'],
            $datos['email'],
            $hash,
            $datos['nit_cc'],
            $datos['telefono'],
            $datos['direccion'],
            $datos['ciudad']
        ]);

        if ($success) {
            return $this->pdo->lastInsertId();
        }
        return false;
    }

    public function crearUsuarioStaff($datos) {
        $hash = password_hash($datos['password'], PASSWORD_BCRYPT);
        $stmt = $this->pdo->prepare("
            INSERT INTO usuarios (nombre, email, password_hash, rol, nit_cc, telefono, direccion, ciudad) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $datos['nombre'],
            $datos['email'],
            $hash,
            $datos['rol'], // 'admin' o 'mecanico'
            $datos['nit_cc'] ?? null,
            $datos['telefono'] ?? null,
            $datos['direccion'] ?? null,
            $datos['ciudad'] ?? null
        ]);
    }

    public function actualizarPerfil($id, $datos) {
        $fields = ["nombre = ?", "nit_cc = ?", "telefono = ?", "direccion = ?", "ciudad = ?"];
        $params = [
            $datos['nombre'],
            $datos['nit_cc'],
            $datos['telefono'],
            $datos['direccion'],
            $datos['ciudad']
        ];

        if (isset($datos['email'])) {
            $fields[] = "email = ?";
            $params[] = $datos['email'];
        }

        if (isset($datos['avatar'])) {
            $fields[] = "avatar = ?";
            $params[] = $datos['avatar'];
        }

        if (isset($datos['tema_preferido'])) {
            $fields[] = "tema_preferido = ?";
            $params[] = $datos['tema_preferido'];
        }

        $params[] = $id;
        $sql = "UPDATE usuarios SET " . implode(", ", $fields) . " WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public function listarPorRol($rol, $busqueda = '') {
        if ($rol === 'staff') {
            $sql = "SELECT id, nombre, email, rol, nit_cc, telefono, ciudad, avatar, created_at FROM usuarios WHERE rol IN ('admin', 'mecanico')";
            $params = [];
            if (!empty($busqueda)) {
                $sql .= " AND (nombre LIKE ? OR email LIKE ? OR nit_cc LIKE ?)";
                $paramSearch = "%{$busqueda}%";
                $params = [$paramSearch, $paramSearch, $paramSearch];
            }
        } else {
            $sql = "SELECT id, nombre, email, rol, nit_cc, telefono, ciudad, avatar, created_at FROM usuarios WHERE rol = ?";
            $params = [$rol];
            if (!empty($busqueda)) {
                $sql .= " AND (nombre LIKE ? OR email LIKE ? OR nit_cc LIKE ?)";
                $paramSearch = "%{$busqueda}%";
                $params[] = $paramSearch;
                $params[] = $paramSearch;
                $params[] = $paramSearch;
            }
        }
        $sql .= " ORDER BY nombre ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function listarClientes() {
        $stmt = $this->pdo->prepare("SELECT id, nombre, email, nit_cc, telefono, direccion, ciudad FROM usuarios WHERE rol = 'cliente' ORDER BY nombre ASC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listarTodos() {
        $stmt = $this->pdo->prepare("SELECT id, nombre, email, rol, nit_cc, telefono, direccion, ciudad, avatar, created_at FROM usuarios ORDER BY nombre ASC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function editarUsuarioAdmin($id, $datos) {
        $fields = ["nombre = ?", "email = ?", "rol = ?", "nit_cc = ?", "telefono = ?", "direccion = ?", "ciudad = ?"];
        $params = [
            $datos['nombre'],
            $datos['email'],
            $datos['rol'],
            $datos['nit_cc'],
            $datos['telefono'],
            $datos['direccion'],
            $datos['ciudad']
        ];

        if (!empty($datos['password'])) {
            $fields[] = "password_hash = ?";
            $params[] = password_hash($datos['password'], PASSWORD_BCRYPT);
        }

        $params[] = $id;
        $sql = "UPDATE usuarios SET " . implode(", ", $fields) . " WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public function eliminarUsuario($id) {
        $stmt = $this->pdo->prepare("DELETE FROM usuarios WHERE id = ?");
        return $stmt->execute([$id]);
    }
}