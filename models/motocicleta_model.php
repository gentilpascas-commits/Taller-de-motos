<?php
/**
 * Modelo de Motocicleta (U.H.05, U.H.06)
 * ELECTROCHEPE MOTOS
 */

require_once __DIR__ . '/../configuration/database.php';

class MotocicletaModel {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function existePlaca($placa, $excludeId = null) {
        $placa = strtoupper(trim($placa));
        if ($excludeId) {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM motocicletas WHERE UPPER(placa) = ? AND id != ?");
            $stmt->execute([$placa, $excludeId]);
        } else {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM motocicletas WHERE UPPER(placa) = ?");
            $stmt->execute([$placa]);
        }
        return $stmt->fetchColumn() > 0;
    }

    public function registrar($datos) {
        $placa = strtoupper(trim($datos['placa']));
        if ($this->existePlaca($placa)) {
            return ['success' => false, 'message' => 'La placa especificada ya se encuentra registrada en el sistema.'];
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO motocicletas (id_cliente, marca, modelo, anio, placa) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $success = $stmt->execute([
            $datos['id_cliente'],
            $datos['marca'],
            $datos['modelo'],
            $datos['anio'],
            $placa
        ]);

        if ($success) {
            return ['success' => true, 'id' => $this->pdo->lastInsertId()];
        }
        return ['success' => false, 'message' => 'Error al guardar la motocicleta en la base de datos.'];
    }

    public function obtenerPorCliente($id_cliente) {
        $stmt = $this->pdo->prepare("
            SELECT m.*, u.nombre as cliente_nombre 
            FROM motocicletas m
            JOIN usuarios u ON m.id_cliente = u.id
            WHERE m.id_cliente = ? 
            ORDER BY m.created_at DESC
        ");
        $stmt->execute([$id_cliente]);
        return $stmt->fetchAll();
    }

    public function listarTodas() {
        $stmt = $this->pdo->prepare("
            SELECT m.*, u.nombre as cliente_nombre, u.email as cliente_email, u.telefono as cliente_telefono
            FROM motocicletas m
            JOIN usuarios u ON m.id_cliente = u.id
            ORDER BY m.created_at DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function obtenerPorId($id) {
        $stmt = $this->pdo->prepare("
            SELECT m.*, u.nombre as cliente_nombre, u.email as cliente_email, u.nit_cc, u.telefono
            FROM motocicletas m
            JOIN usuarios u ON m.id_cliente = u.id
            WHERE m.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}
