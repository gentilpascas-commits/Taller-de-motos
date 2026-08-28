<?php
/**
 * Modelo de Facturación y Pagos (U.H.15, U.H.16)
 * ELECTROCHEPE MOTOS
 */

require_once __DIR__ . '/../configuration/database.php';
require_once __DIR__ . '/orden_trabajo_model.php';

class FacturaModel {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function generarFactura($id_orden, $manoObra = 50000.00) {
        $ordenModel = new OrdenTrabajoModel();
        $orden = $ordenModel->obtenerPorId($id_orden);

        if (!$orden) {
            return ['success' => false, 'message' => 'Orden de trabajo no encontrada.'];
        }

        // Verificar si ya existe factura para esta orden
        $stmtChk = $this->pdo->prepare("SELECT id FROM facturas WHERE id_orden = ?");
        $stmtChk->execute([$id_orden]);
        if ($stmtChk->fetch()) {
            return ['success' => false, 'message' => 'Ya existe una factura generada para esta orden de trabajo.'];
        }

        // Marcar la orden como completada automáticamente al facturar
        if ($orden['estado'] !== 'completado') {
            $stmtComplete = $this->pdo->prepare("UPDATE ordenes_trabajo SET estado = 'completado', completed_at = NOW() WHERE id = ?");
            $stmtComplete->execute([$id_orden]);
        }

        $desgloseRepuestos = (float)$orden['total']; // Total acumulado de repuestos
        $subtotal = $manoObra + $desgloseRepuestos;
        $impuestos = $subtotal * 0.19; // 19% IVA estándar
        $totalFactura = $subtotal + $impuestos;

        $stmt = $this->pdo->prepare("
            INSERT INTO facturas (id_orden, id_cliente, desglose_mano_obra, desglose_repuestos, impuestos, total, estado) 
            VALUES (?, ?, ?, ?, ?, ?, 'pendiente')
        ");

        $success = $stmt->execute([
            $id_orden,
            $orden['cliente_id'],
            $manoObra,
            $desgloseRepuestos,
            $impuestos,
            $totalFactura
        ]);

        if ($success) {
            return ['success' => true, 'id_factura' => $this->pdo->lastInsertId(), 'total' => $totalFactura];
        }

        return ['success' => false, 'message' => 'Error al guardar la factura en la base de datos.'];
    }

    public function editarFactura($id_factura, $manoObra, $repuestosCost, $estado) {
        $subtotal = $manoObra + $repuestosCost;
        $impuestos = $subtotal * 0.19;
        $total = $subtotal + $impuestos;

        $fechaPagoSql = ($estado === 'pagada') ? "fecha_pago = COALESCE(fecha_pago, NOW())" : "fecha_pago = NULL";

        $stmt = $this->pdo->prepare("
            UPDATE facturas 
            SET desglose_mano_obra = ?, desglose_repuestos = ?, impuestos = ?, total = ?, estado = ?, {$fechaPagoSql} 
            WHERE id = ?
        ");
        $success = $stmt->execute([
            $manoObra,
            $repuestosCost,
            $impuestos,
            $total,
            $estado,
            $id_factura
        ]);

        return ['success' => $success, 'total' => $total];
    }

    public function marcarComoPagada($id_factura) {
        $stmt = $this->pdo->prepare("
            UPDATE facturas 
            SET estado = 'pagada', fecha_pago = NOW() 
            WHERE id = ?
        ");
        $success = $stmt->execute([$id_factura]);
        return ['success' => $success];
    }

    public function obtenerPorId($id) {
        $stmt = $this->pdo->prepare("
            SELECT f.*, 
                   o.diagnostico,
                   m.marca, m.modelo, m.placa,
                   u.nombre as cliente_nombre, u.email as cliente_email, u.nit_cc, u.telefono, u.direccion, u.ciudad
            FROM facturas f
            JOIN ordenes_trabajo o ON f.id_orden = o.id
            JOIN motocicletas m ON o.id_moto = m.id
            JOIN usuarios u ON f.id_cliente = u.id
            WHERE f.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function listarHistorial($id_cliente = null) {
        $sql = "
            SELECT f.*, 
                   m.marca, m.modelo, m.placa,
                   u.nombre as cliente_nombre, u.nit_cc
            FROM facturas f
            JOIN ordenes_trabajo o ON f.id_orden = o.id
            JOIN motocicletas m ON o.id_moto = m.id
            JOIN usuarios u ON f.id_cliente = u.id
        ";
        $params = [];
        if ($id_cliente) {
            $sql .= " WHERE f.id_cliente = ?";
            $params[] = $id_cliente;
        }
        $sql .= " ORDER BY f.created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function obtenerBalanceDiario() {
        $today = date('Y-m-d');
        $stmt = $this->pdo->prepare("
            SELECT SUM(total) as ingresos_hoy, COUNT(*) as cantidad_pagadas 
            FROM facturas 
            WHERE estado = 'pagada' AND DATE(fecha_pago) = ?
        ");
        $stmt->execute([$today]);
        $row = $stmt->fetch();
        return [
            'ingresos_hoy' => (float)($row['ingresos_hoy'] ?? 0.00),
            'cantidad_pagadas' => (int)($row['cantidad_pagadas'] ?? 0)
        ];
    }
}
