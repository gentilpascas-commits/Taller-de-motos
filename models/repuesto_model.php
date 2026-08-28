<?php
/**
 * Modelo de Repuestos / Inventario (U.H.09, U.H.12, U.H.13, U.H.14)
 * ELECTROCHEPE MOTOS
 */

require_once __DIR__ . '/../configuration/database.php';

class RepuestoModel {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function listarInventario($busqueda = '', $categoria = '') {
        $sql = "SELECT * FROM repuestos WHERE 1=1";
        $params = [];

        if (!empty($busqueda)) {
            $sql .= " AND (nombre LIKE ? OR descripcion LIKE ?)";
            $search = "%{$busqueda}%";
            $params[] = $search;
            $params[] = $search;
        }

        if (!empty($categoria)) {
            $sql .= " AND categoria = ?";
            $params[] = $categoria;
        }

        $sql .= " ORDER BY nombre ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function listarTodos() {
        return $this->listarInventario();
    }

    public function obtenerPorId($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM repuestos WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function crear($datos) {
        if ($datos['precio'] < 0 || $datos['stock'] < 0) {
            return ['success' => false, 'message' => 'El precio y stock deben ser valores positivos.'];
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO repuestos (nombre, descripcion, categoria, precio, stock) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $success = $stmt->execute([
            $datos['nombre'],
            $datos['descripcion'] ?? '',
            $datos['categoria'],
            $datos['precio'],
            $datos['stock']
        ]);

        if ($success) {
            return ['success' => true, 'id' => $this->pdo->lastInsertId()];
        }
        return ['success' => false, 'message' => 'Error al registrar el repuesto.'];
    }

    public function editar($id, $datos) {
        if ($datos['precio'] < 0 || $datos['stock'] < 0) {
            return ['success' => false, 'message' => 'El precio y el stock deben ser positivos.'];
        }

        $stmt = $this->pdo->prepare("
            UPDATE repuestos 
            SET nombre = ?, descripcion = ?, categoria = ?, precio = ?, stock = ? 
            WHERE id = ?
        ");
        $success = $stmt->execute([
            $datos['nombre'],
            $datos['descripcion'] ?? '',
            $datos['categoria'],
            $datos['precio'],
            $datos['stock'],
            $id
        ]);

        return ['success' => $success];
    }

    public function descontarStock($id, $cantidad) {
        $repuesto = $this->obtenerPorId($id);
        if (!$repuesto) {
            return ['success' => false, 'message' => 'Repuesto no encontrado.'];
        }

        if ($repuesto['stock'] < $cantidad) {
            return ['success' => false, 'message' => 'Stock Insuficiente'];
        }

        $stmt = $this->pdo->prepare("UPDATE repuestos SET stock = stock - ? WHERE id = ?");
        $success = $stmt->execute([$cantidad, $id]);
        return ['success' => $success];
    }

    public function importarRepuestos($lista) {
        $insertados = 0;
        $actualizados = 0;

        foreach ($lista as $r) {
            $nombre = trim($r['nombre'] ?? '');
            if (empty($nombre)) continue;

            $categoria = !empty($r['categoria']) ? trim($r['categoria']) : 'General';
            $descripcion = trim($r['descripcion'] ?? '');
            $precio = (float)($r['precio'] ?? 0);
            $stock = (int)($r['stock'] ?? 0);

            // Verificar si el repuesto ya existe por nombre
            $stmtChk = $this->pdo->prepare("SELECT id FROM repuestos WHERE LOWER(nombre) = LOWER(?)");
            $stmtChk->execute([$nombre]);
            $existente = $stmtChk->fetch();

            if ($existente) {
                $stmtUpd = $this->pdo->prepare("
                    UPDATE repuestos 
                    SET categoria = ?, descripcion = ?, precio = ?, stock = stock + ? 
                    WHERE id = ?
                ");
                $stmtUpd->execute([$categoria, $descripcion, $precio, $stock, $existente['id']]);
                $actualizados++;
            } else {
                $stmtIns = $this->pdo->prepare("
                    INSERT INTO repuestos (nombre, categoria, descripcion, precio, stock) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmtIns->execute([$nombre, $categoria, $descripcion, $precio, $stock]);
                $insertados++;
            }
        }

        return ['success' => true, 'insertados' => $insertados, 'actualizados' => $actualizados];
    }
}
