<?php
/**
 * Modelo de Citas de Mantenimiento (U.H.10, U.H.11)
 * ELECTROCHEPE MOTOS
 */

require_once __DIR__ . '/../configuration/database.php';

class CitaModel {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function crearCita($datos) {
        $fecha = $datos['fecha'];
        $hora = $datos['hora'];
        
        // 1. Validar fecha no pasada
        $today = date('Y-m-d');
        if ($fecha < $today) {
            return ['success' => false, 'message' => 'No puedes agendar una cita en una fecha pasada.'];
        }

        // 2. Validar que no sea Domingo (N = 7)
        $dayOfWeek = date('N', strtotime($fecha));
        if ($dayOfWeek == 7) {
            return ['success' => false, 'message' => 'El taller no atiende los domingos. Por favor selecciona de lunes a sábado.'];
        }

        // 3. Validar horario comercial (08:00 a 18:00)
        $horaInt = (int)date('H', strtotime($hora));
        if ($horaInt < 8 || $horaInt >= 18) {
            return ['success' => false, 'message' => 'El horario de atención es de 08:00 AM a 06:00 PM.'];
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO citas (id_moto, id_cliente, fecha, hora, notas, estado) 
            VALUES (?, ?, ?, ?, ?, 'programada')
        ");
        $success = $stmt->execute([
            $datos['id_moto'],
            $datos['id_cliente'],
            $fecha,
            $hora,
            $datos['notas'] ?? ''
        ]);

        if ($success) {
            return ['success' => true, 'id_cita' => $this->pdo->lastInsertId()];
        }

        return ['success' => false, 'message' => 'Error al registrar la cita en la base de datos.'];
    }

    public function cambiarEstado($id_cita, $nuevoEstado) {
        $validos = ['programada', 'confirmada', 'cancelada'];
        if (!in_array($nuevoEstado, $validos)) {
            return ['success' => false, 'message' => 'Estado inválido.'];
        }

        $stmt = $this->pdo->prepare("UPDATE citas SET estado = ? WHERE id = ?");
        $success = $stmt->execute([$nuevoEstado, $id_cita]);

        return ['success' => $success];
    }

    public function obtenerPorCliente($id_cliente) {
        $stmt = $this->pdo->prepare("
            SELECT c.*, m.marca, m.modelo, m.placa 
            FROM citas c
            JOIN motocicletas m ON c.id_moto = m.id
            WHERE c.id_cliente = ? 
            ORDER BY c.fecha DESC, c.hora DESC
        ");
        $stmt->execute([$id_cliente]);
        return $stmt->fetchAll();
    }

    public function listarTodas() {
        $stmt = $this->pdo->prepare("
            SELECT c.*, 
                   m.marca, m.modelo, m.placa,
                   u.nombre as cliente_nombre, u.telefono as cliente_telefono, u.email as cliente_email
            FROM citas c
            JOIN motocicletas m ON c.id_moto = m.id
            JOIN usuarios u ON c.id_cliente = u.id
            ORDER BY c.fecha DESC, c.hora DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
