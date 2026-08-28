<?php
/**
 * Modelo de Ordenes de Trabajo (U.H.07, U.H.08, U.H.09)
 * ELECTROCHEPE MOTOS
 */

require_once __DIR__ . '/../configuration/database.php';
require_once __DIR__ . '/repuesto_model.php';

class OrdenTrabajoModel {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function crearOrden($datos) {
        if (empty(trim($datos['diagnostico']))) {
            return ['success' => false, 'message' => 'El diagnóstico técnico es obligatorio para abrir la orden.'];
        }

        // Default checklist estándar para motos
        $defaultChecklist = [
            ['id' => 1, 'tarea' => 'Inspección de frenos y niveles de líquido', 'completado' => false],
            ['id' => 2, 'tarea' => 'Cambio de aceite y filtro de motor', 'completado' => false],
            ['id' => 3, 'tarea' => 'Verificación de tensión de cadena y lubricación', 'completado' => false],
            ['id' => 4, 'tarea' => 'Chequeo de presión de neumáticos y desgaste', 'completado' => false],
            ['id' => 5, 'tarea' => 'Prueba de encendido y sistema eléctrico', 'completado' => false]
        ];

        $checklistJson = json_encode($defaultChecklist);

        $stmt = $this->pdo->prepare("
            INSERT INTO ordenes_trabajo (id_moto, id_mecanico, diagnostico, estado, checklist, progreso, total) 
            VALUES (?, ?, ?, 'pendiente', ?, 0, 0.00)
        ");

        $success = $stmt->execute([
            $datos['id_moto'],
            $datos['id_mecanico'] ?? null,
            $datos['diagnostico'],
            $checklistJson
        ]);

        if ($success) {
            $ordenId = $this->pdo->lastInsertId();
            return ['success' => true, 'id_orden' => $ordenId];
        }

        return ['success' => false, 'message' => 'Error al crear la orden de trabajo en la base de datos.'];
    }

    public function obtenerPorId($id) {
        $stmt = $this->pdo->prepare("
            SELECT o.*, 
                   m.marca, m.modelo, m.anio, m.placa,
                   u_cli.id as cliente_id, u_cli.nombre as cliente_nombre, u_cli.email as cliente_email, u_cli.nit_cc, u_cli.telefono as cliente_telefono, u_cli.direccion as cliente_direccion, u_cli.ciudad as cliente_ciudad,
                   u_mec.nombre as mecanico_nombre
            FROM ordenes_trabajo o
            JOIN motocicletas m ON o.id_moto = m.id
            JOIN usuarios u_cli ON m.id_cliente = u_cli.id
            LEFT JOIN usuarios u_mec ON o.id_mecanico = u_mec.id
            WHERE o.id = ?
        ");
        $stmt->execute([$id]);
        $orden = $stmt->fetch();
        if ($orden && !empty($orden['checklist'])) {
            $orden['checklist'] = json_decode($orden['checklist'], true);
        }
        return $orden;
    }

    public function listarTodas($filtros = []) {
        $sql = "
            SELECT o.*, 
                   m.marca, m.modelo, m.placa,
                   u_cli.nombre as cliente_nombre,
                   u_mec.nombre as mecanico_nombre
            FROM ordenes_trabajo o
            JOIN motocicletas m ON o.id_moto = m.id
            JOIN usuarios u_cli ON m.id_cliente = u_cli.id
            LEFT JOIN usuarios u_mec ON o.id_mecanico = u_mec.id
            WHERE 1=1
        ";
        $params = [];

        if (isset($filtros['id_mecanico']) && $filtros['id_mecanico'] > 0) {
            $sql .= " AND o.id_mecanico = ?";
            $params[] = $filtros['id_mecanico'];
        }

        if (isset($filtros['id_cliente']) && $filtros['id_cliente'] > 0) {
            $sql .= " AND m.id_cliente = ?";
            $params[] = $filtros['id_cliente'];
        }

        if (isset($filtros['estado']) && !empty($filtros['estado'])) {
            $sql .= " AND o.estado = ?";
            $params[] = $filtros['estado'];
        }

        $sql .= " ORDER BY o.created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $ordenes = $stmt->fetchAll();

        foreach ($ordenes as &$ord) {
            if (!empty($ord['checklist'])) {
                $ord['checklist'] = json_decode($ord['checklist'], true);
            }
        }
        return $ordenes;
    }

    public function actualizarChecklistYEstado($id_orden, $checklist, $nuevoEstado = null) {
        // Recalcular progreso
        $totalItems = count($checklist);
        $completedItems = 0;
        foreach ($checklist as $item) {
            if (!empty($item['completado'])) {
                $completedItems++;
            }
        }
        $progreso = $totalItems > 0 ? (int)round(($completedItems / $totalItems) * 100) : 0;

        $checklistJson = json_encode($checklist);

        if ($nuevoEstado === 'completado') {
            $stmt = $this->pdo->prepare("
                UPDATE ordenes_trabajo 
                SET checklist = ?, progreso = ?, estado = 'completado', completed_at = NOW() 
                WHERE id = ?
            ");
            $success = $stmt->execute([$checklistJson, $progreso, $id_orden]);
        } elseif (!empty($nuevoEstado)) {
            $stmt = $this->pdo->prepare("
                UPDATE ordenes_trabajo 
                SET checklist = ?, progreso = ?, estado = ? 
                WHERE id = ?
            ");
            $success = $stmt->execute([$checklistJson, $progreso, $nuevoEstado, $id_orden]);
        } else {
            $stmt = $this->pdo->prepare("
                UPDATE ordenes_trabajo 
                SET checklist = ?, progreso = ? 
                WHERE id = ?
            ");
            $success = $stmt->execute([$checklistJson, $progreso, $id_orden]);
        }

        return ['success' => $success, 'progreso' => $progreso];
    }

    public function agregarRepuestoAOrden($id_orden, $id_repuesto, $cantidad) {
        $repuestoModel = new RepuestoModel();
        $repuesto = $repuestoModel->obtenerPorId($id_repuesto);

        if (!$repuesto) {
            return ['success' => false, 'message' => 'Repuesto no encontrado en inventario.'];
        }

        // Descontar stock (devuelve error "Stock Insuficiente" si no hay suficiente)
        $descStock = $repuestoModel->descontarStock($id_repuesto, $cantidad);
        if (!$descStock['success']) {
            return ['success' => false, 'message' => $descStock['message'] ?? 'Stock Insuficiente'];
        }

        $subtotal = $repuesto['precio'] * $cantidad;

        // Registrar detalle de repuesto en la orden
        $stmtInsert = $this->pdo->prepare("
            INSERT INTO orden_repuestos (id_orden, id_repuesto, cantidad, precio_unitario, subtotal) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmtInsert->execute([$id_orden, $id_repuesto, $cantidad, $repuesto['precio'], $subtotal]);

        // Recalcular total de la orden
        $stmtSum = $this->pdo->prepare("SELECT SUM(subtotal) FROM orden_repuestos WHERE id_orden = ?");
        $stmtSum->execute([$id_orden]);
        $totalRepuestos = (float)$stmtSum->fetchColumn();

        $stmtUpdateTotal = $this->pdo->prepare("UPDATE ordenes_trabajo SET total = ? WHERE id = ?");
        $stmtUpdateTotal->execute([$totalRepuestos, $id_orden]);

        return ['success' => true, 'total_orden' => $totalRepuestos];
    }

    public function obtenerRepuestosOrden($id_orden) {
        $stmt = $this->pdo->prepare("
            SELECT o_r.*, r.nombre, r.categoria 
            FROM orden_repuestos o_r 
            JOIN repuestos r ON o_r.id_repuesto = r.id 
            WHERE o_r.id_orden = ?
        ");
        $stmt->execute([$id_orden]);
        return $stmt->fetchAll();
    }

    public function aceptarOrdenMecanico($id_orden, $id_mecanico) {
        // 1. Verificar si el mecánico ya tiene múltiples órdenes activas 'en_progreso'
        $stmtChkMec = $this->pdo->prepare("SELECT COUNT(*) FROM ordenes_trabajo WHERE id_mecanico = ? AND estado = 'en_progreso'");
        $stmtChkMec->execute([$id_mecanico]);
        $ordenesActivas = (int)$stmtChkMec->fetchColumn();

        if ($ordenesActivas >= 5) {
            return ['success' => false, 'message' => 'Límite alcanzado: Tienes 5 órdenes en progreso simultáneamente.'];
        }

        // 2. Verificar que la orden exista y esté disponible
        $stmtChkOrd = $this->pdo->prepare("SELECT id, id_mecanico, estado FROM ordenes_trabajo WHERE id = ?");
        $stmtChkOrd->execute([$id_orden]);
        $orden = $stmtChkOrd->fetch();

        if (!$orden) {
            return ['success' => false, 'message' => 'Orden de trabajo no encontrada.'];
        }

        if ($orden['id_mecanico'] !== null && $orden['id_mecanico'] != $id_mecanico) {
            return ['success' => false, 'message' => 'Esta orden de trabajo ya fue asignada a otro mecánico.'];
        }

        // 3. Asignar la orden al mecánico y actualizar a 'en_progreso'
        $stmtAssign = $this->pdo->prepare("UPDATE ordenes_trabajo SET id_mecanico = ?, estado = 'en_progreso' WHERE id = ?");
        $success = $stmtAssign->execute([$id_mecanico, $id_orden]);

        if ($success) {
            return ['success' => true, 'message' => 'Has aceptado la orden de trabajo exitosamente.'];
        }

        return ['success' => false, 'message' => 'Error al asignar la orden de trabajo.'];
    }
}
