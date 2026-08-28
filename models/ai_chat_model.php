<?php
/**
 * Modelo de Chat Técnico IA (U.H.17)
 * ELECTROCHEPE MOTOS
 */

require_once __DIR__ . '/../configuration/database.php';

class AIChatModel {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function guardarMensaje($id_usuario, $mensajeUsuario, $respuestaIA) {
        $stmt = $this->pdo->prepare("
            INSERT INTO sesiones_chat_ia (id_usuario, mensaje_usuario, respuesta_ia) 
            VALUES (?, ?, ?)
        ");
        return $stmt->execute([$id_usuario, $mensajeUsuario, $respuestaIA]);
    }

    public function obtenerHistorial($id_usuario, $limite = 20) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM sesiones_chat_ia 
            WHERE id_usuario = ? 
            ORDER BY created_at ASC 
            LIMIT ?
        ");
        $stmt->bindValue(1, $id_usuario, PDO::PARAM_INT);
        $stmt->bindValue(2, $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function limpiarHistorial($id_usuario) {
        $stmt = $this->pdo->prepare("DELETE FROM sesiones_chat_ia WHERE id_usuario = ?");
        return $stmt->execute([$id_usuario]);
    }
}
