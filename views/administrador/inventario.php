<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../configuration/load_config.php';

// Protección de acceso
$userRol = strtolower($_SESSION['user']['rol'] ?? ($_SESSION['rol'] ?? ''));
if ((!isset($_SESSION['id_usuario']) && !isset($_SESSION['usuario'])) || !in_array($userRol, ['admin', 'administrador'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/repuesto_model.php';

$repuestoModel = new RepuestoModel();

$mensaje = '';
$tipoAlerta = '';

// Manejo de formulario POST (Crear / Editar / Importar Excel)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $categoria = trim($_POST['categoria'] ?? 'General');
        $precio = (float)($_POST['precio'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);

        if (!empty($nombre) && $precio >= 0 && $stock >= 0) {
            $res = $repuestoModel->crear([
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'categoria' => $categoria,
                'precio' => $precio,
                'stock' => $stock
            ]);
            if ($res['success']) {
                $mensaje = 'Repuesto "' . htmlspecialchars($nombre) . '" registrado exitosamente.';
                $tipoAlerta = 'success';
            } else {
                $mensaje = $res['message'] ?? 'Error al guardar el repuesto.';
                $tipoAlerta = 'danger';
            }
        }
    } elseif ($action === 'editar') {
        $id = (int)($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $categoria = trim($_POST['categoria'] ?? 'General');
        $precio = (float)($_POST['precio'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);

        if ($id > 0 && !empty($nombre)) {
            $res = $repuestoModel->editar($id, [
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'categoria' => $categoria,
                'precio' => $precio,
                'stock' => $stock
            ]);
            if ($res['success']) {
                $mensaje = 'Repuesto actualizado correctamente.';
                $tipoAlerta = 'success';
            }
        }
    } elseif ($action === 'importar_excel') {
        $jsonItems = $_POST['excel_data'] ?? '[]';
        $items = json_decode($jsonItems, true);

        if (is_array($items) && !empty($items)) {
            $res = $repuestoModel->importarRepuestos($items);
            if ($res['success']) {
                $mensaje = "Importación completada desde Excel. Novedades: {$res['insertados']} repuestos nuevos agregados y {$res['actualizados']} repuestos con stock actualizado.";
                $tipoAlerta = 'success';
            }
        } else {
            $mensaje = "No se pudieron extraer datos válidos del archivo de Excel.";
            $tipoAlerta = 'danger';
        }
    }
}

// Búsqueda y Filtro
$search = trim($_GET['busqueda'] ?? '');
$catFilter = trim($_GET['categoria'] ?? '');

$repuestos = $repuestoModel->listarInventario($search, $catFilter);

// Métricas KPI del Inventario
$totalProductos = count($repuestos);
$stockDisponible = 0;
$stockBajo = 0;
$sinStock = 0;

foreach ($repuestos as $r) {
    $st = (int)$r['stock'];
    $stockDisponible += $st;
    if ($st <= 0) {
        $sinStock++;
    } elseif ($st < 5) {
        $stockBajo++;
    }
}

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <div>
                <h1 style="margin: 0; font-size: 28px; color: var(--accent);"><i class="fa-solid fa-boxes-stacked"></i> Catálogo e Inventario de Repuestos</h1>
                <p style="color: var(--text-muted); font-size: 14px;">Control técnico de stock, lubricantes, repuestos e importación masiva desde Excel</p>
            </div>
            <div style="display: flex; gap: 10px;">
                <button onclick="document.getElementById('modalImportarExcel').style.display='flex'" class="btn-secondary-outline" style="border: 1px solid #10b981; color: #10b981;">
                    <i class="fa-solid fa-file-excel"></i> Cargar desde Excel
                </button>
                <button onclick="document.getElementById('modalNuevoRepuesto').style.display='flex'" class="btn-electric">
                    <i class="fa-solid fa-plus"></i> Agregar Nuevo Repuesto
                </button>
            </div>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alert-auto-dismiss" style="padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: bold; background: <?= $tipoAlerta === 'success' ? 'rgba(16,185,129,0.15)' : 'rgba(255,51,102,0.15)' ?>; color: <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>; border: 1px solid <?= $tipoAlerta === 'success' ? '#10b981' : '#ff3366' ?>;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <!-- Tarjetas KPI del Inventario -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div class="card" style="padding: 20px; border-radius: 14px; border-left: 4px solid #00f3ff; background: var(--bg-card);">
                <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: bold;">Total Repuestos</div>
                <div style="font-size: 32px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: #00f3ff; margin-top: 5px;"><?= $totalProductos ?></div>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">Ítems en catálogo</div>
            </div>

            <div class="card" style="padding: 20px; border-radius: 14px; border-left: 4px solid #10b981; background: var(--bg-card);">
                <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: bold;">Unidades Disponibles</div>
                <div style="font-size: 32px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: #10b981; margin-top: 5px;"><?= $stockDisponible ?></div>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">Stock físico total</div>
            </div>

            <div class="card" style="padding: 20px; border-radius: 14px; border-left: 4px solid #ff9800; background: var(--bg-card);">
                <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: bold;">Stock Crítico (< 5)</div>
                <div style="font-size: 32px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: #ff9800; margin-top: 5px;"><?= $stockBajo ?></div>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">Requiere reabastecimiento</div>
            </div>

            <div class="card" style="padding: 20px; border-radius: 14px; border-left: 4px solid #ef4444; background: var(--bg-card);">
                <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: bold;">Agotados (0 unidades)</div>
                <div style="font-size: 32px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: #ef4444; margin-top: 5px;"><?= $sinStock ?></div>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">Sin existencias</div>
            </div>
        </div>

        <!-- Filtros y Búsqueda -->
        <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 20px; margin-bottom: 25px;">
            <form method="GET" action="inventario.php" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: center;">
                <div style="flex: 2; min-width: 250px;">
                    <input type="text" name="busqueda" value="<?= htmlspecialchars($search) ?>" placeholder="Buscar repuesto por nombre o descripción..." style="width: 100%; padding: 10px 16px;">
                </div>
                <div style="flex: 1; min-width: 180px;">
                    <select name="categoria" style="width: 100%; padding: 10px 16px;">
                        <option value="">Todas las Categorías</option>
                        <option value="Lubricantes" <?= $catFilter === 'Lubricantes' ? 'selected' : '' ?>>Lubricantes</option>
                        <option value="Filtros" <?= $catFilter === 'Filtros' ? 'selected' : '' ?>>Filtros</option>
                        <option value="Frenos" <?= $catFilter === 'Frenos' ? 'selected' : '' ?>>Frenos</option>
                        <option value="Transmisión" <?= $catFilter === 'Transmisión' ? 'selected' : '' ?>>Transmisión</option>
                        <option value="Motor" <?= $catFilter === 'Motor' ? 'selected' : '' ?>>Motor</option>
                        <option value="Baterías" <?= $catFilter === 'Baterías' ? 'selected' : '' ?>>Baterías</option>
                        <option value="Accesorios" <?= $catFilter === 'Accesorios' ? 'selected' : '' ?>>Accesorios</option>
                    </select>
                </div>
                <button type="submit" class="btn-electric" style="padding: 10px 20px;">
                    <i class="fa-solid fa-magnifying-glass"></i> Buscar
                </button>
                <a href="inventario.php" class="btn-secondary-outline" style="text-decoration: none; padding: 10px 16px; border-radius: 8px; border: 1px solid var(--border-color); color: var(--text-muted); font-size: 13px; font-weight: bold;">
                    Limpiar
                </a>
            </form>
        </div>

        <!-- Tabla de Repuestos -->
        <div class="table-card" style="background: var(--bg-card); padding: 20px; border-radius: 16px; border: 1px solid var(--border-color);">
            <table class="moto-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 12px;">
                        <th style="padding: 12px;">REPUESTO / INSUMO</th>
                        <th style="padding: 12px;">CATEGORÍA</th>
                        <th style="padding: 12px;">PRECIO UNITARIO</th>
                        <th style="padding: 12px;">STOCK FÍSICO</th>
                        <th style="padding: 12px;">ESTADO DISPONIBILIDAD</th>
                        <th style="padding: 12px;">ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($repuestos)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                <i class="fa-solid fa-boxes-stacked" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                                No se encontraron repuestos en el catálogo con los filtros seleccionados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($repuestos as $r): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 14px;">
                                    <strong><?= htmlspecialchars($r['nombre']) ?></strong><br>
                                    <span style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($r['descripcion']) ?></span>
                                </td>
                                <td style="padding: 14px; font-size: 13px;">
                                    <span style="background: rgba(255,255,255,0.05); padding: 4px 10px; border-radius: 6px; font-weight: 600;"><?= htmlspecialchars($r['categoria']) ?></span>
                                </td>
                                <td style="padding: 14px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: var(--accent);">
                                    $<?= number_format((float)$r['precio'], 0, ',', '.') ?>
                                </td>
                                <td style="padding: 14px; font-weight: bold; font-size: 14px;">
                                    <?= (int)$r['stock'] ?> unidades
                                </td>
                                <td style="padding: 14px;">
                                    <?php if ($r['stock'] <= 0): ?>
                                        <span class="badge badge-cancelado">AGOTADO</span>
                                    <?php elseif ($r['stock'] < 5): ?>
                                        <span class="badge badge-diagnostico" style="background: rgba(245,158,11,0.15); color: #f59e0b;">STOCK CRÍTICO</span>
                                    <?php else: ?>
                                        <span class="badge badge-listo">DISPONIBLE</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 14px;">
                                    <button onclick="abrirModalEditar(<?= htmlspecialchars(json_encode($r)) ?>)" class="btn-icon btn-edit" title="Editar Repuesto"><i class="fa-solid fa-pen"></i></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- Modal Importar desde Excel / CSV -->
<div id="modalImportarExcel" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); z-index: 1000; justify-content: center; align-items: center;">
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 30px; width: 600px; max-width: 95%;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; color: #10b981;"><i class="fa-solid fa-file-excel"></i> Cargar Repuestos desde Archivo Excel (.xlsx / .csv)</h3>
            <button onclick="document.getElementById('modalImportarExcel').style.display='none'" style="background: transparent; border: none; color: var(--text-muted); font-size: 20px; cursor: pointer;">&times;</button>
        </div>

        <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 15px;">
            Selecciona tu archivo de hoja de cálculo. El sistema extraerá automáticamente las columnas relativas a <strong>Nombre / Repuesto, Categoría, Precio, Stock y Descripción</strong>.
        </p>

        <div style="margin-bottom: 20px; padding: 25px; border: 2px dashed #10b981; border-radius: 14px; text-align: center; background: rgba(16,185,129,0.05);">
            <i class="fa-solid fa-cloud-arrow-up" style="font-size: 42px; color: #10b981; margin-bottom: 10px;"></i>
            <input type="file" id="inputExcel" accept=".xlsx, .xls, .csv" style="display: block; margin: 10px auto;">
            <span style="font-size: 11px; color: var(--text-muted);">Formatos compatibles: .XLSX, .XLS, .CSV</span>
        </div>

        <div id="previewContainer" style="display: none; margin-bottom: 20px;">
            <h4 style="margin: 0 0 10px 0; color: var(--text-main); font-size: 14px;">Vista Previa de Repuestos Detectados (<span id="countPreview">0</span> ítems)</h4>
            <div style="max-height: 180px; overflow-y: auto; border: 1px solid var(--border-color); border-radius: 8px;">
                <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                    <thead>
                        <tr style="background: rgba(255,255,255,0.05); text-align: left;">
                            <th style="padding: 6px;">REPUESTO</th>
                            <th style="padding: 6px;">CATEGORÍA</th>
                            <th style="padding: 6px;">PRECIO</th>
                            <th style="padding: 6px;">STOCK</th>
                        </tr>
                    </thead>
                    <tbody id="previewBody"></tbody>
                </table>
            </div>
        </div>

        <form method="POST" action="inventario.php" id="formImportarExcel">
            <input type="hidden" name="action" value="importar_excel">
            <input type="hidden" name="excel_data" id="excelDataInput">

            <button type="submit" id="btnGuardarExcel" disabled class="btn-electric" style="width: 100%; background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                <i class="fa-solid fa-file-import"></i> Procesar e Importar al Inventario
            </button>
        </form>
    </div>
</div>

<!-- Modal Nuevo Repuesto -->
<div id="modalNuevoRepuesto" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); z-index: 1000; justify-content: center; align-items: center;">
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 30px; width: 500px; max-width: 90%;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; color: var(--accent);"><i class="fa-solid fa-boxes-stacked"></i> Registrar Repuesto de Motocicleta</h3>
            <button onclick="document.getElementById('modalNuevoRepuesto').style.display='none'" style="background: transparent; border: none; color: var(--text-muted); font-size: 20px; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="inventario.php">
            <input type="hidden" name="action" value="crear">

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Nombre del Repuesto</label>
                <input type="text" name="nombre" required style="width: 100%;" placeholder="Ej: Kit Transmisión 520H">
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Categoría</label>
                <select name="categoria" required style="width: 100%;">
                    <option value="Lubricantes">Lubricantes</option>
                    <option value="Filtros">Filtros</option>
                    <option value="Frenos">Frenos</option>
                    <option value="Transmisión">Transmisión</option>
                    <option value="Motor">Motor</option>
                    <option value="Baterías">Baterías</option>
                    <option value="Accesorios">Accesorios</option>
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div>
                    <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Precio ($ COP)</label>
                    <input type="number" step="100" name="precio" min="0" required style="width: 100%;" placeholder="45000">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Stock Inicial</label>
                    <input type="number" name="stock" min="0" value="10" required style="width: 100%;">
                </div>
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Descripción Técnica</label>
                <textarea name="descripcion" rows="3" style="width: 100%;" placeholder="Detalles de especificación, compatibilidad..."></textarea>
            </div>

            <button type="submit" class="btn-electric" style="width: 100%;">
                <i class="fa-solid fa-check"></i> Guardar Repuesto
            </button>
        </form>
    </div>
</div>

<!-- Modal Editar Repuesto -->
<div id="modalEditarRepuesto" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); z-index: 1000; justify-content: center; align-items: center;">
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 30px; width: 500px; max-width: 90%;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; color: var(--accent);"><i class="fa-solid fa-pen-to-square"></i> Editar Repuesto</h3>
            <button onclick="document.getElementById('modalEditarRepuesto').style.display='none'" style="background: transparent; border: none; color: var(--text-muted); font-size: 20px; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="inventario.php">
            <input type="hidden" name="action" value="editar">
            <input type="hidden" name="id" id="edit_id">

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Nombre del Repuesto</label>
                <input type="text" name="nombre" id="edit_nombre" required style="width: 100%;">
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Categoría</label>
                <select name="categoria" id="edit_categoria" required style="width: 100%;">
                    <option value="Lubricantes">Lubricantes</option>
                    <option value="Filtros">Filtros</option>
                    <option value="Frenos">Frenos</option>
                    <option value="Transmisión">Transmisión</option>
                    <option value="Motor">Motor</option>
                    <option value="Baterías">Baterías</option>
                    <option value="Accesorios">Accesorios</option>
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div>
                    <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Precio ($ COP)</label>
                    <input type="number" step="100" name="precio" id="edit_precio" min="0" required style="width: 100%;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Stock Físico</label>
                    <input type="number" name="stock" id="edit_stock" min="0" required style="width: 100%;">
                </div>
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 12px; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase;">Descripción Técnica</label>
                <textarea name="descripcion" id="edit_descripcion" rows="3" style="width: 100%;"></textarea>
            </div>

            <button type="submit" class="btn-electric" style="width: 100%;">
                <i class="fa-solid fa-floppy-disk"></i> Actualizar Repuesto
            </button>
        </form>
    </div>
</div>

<!-- Parser SheetJS de Excel -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
function abrirModalEditar(repuesto) {
    document.getElementById('edit_id').value = repuesto.id;
    document.getElementById('edit_nombre').value = repuesto.nombre;
    document.getElementById('edit_categoria').value = repuesto.categoria;
    document.getElementById('edit_precio').value = repuesto.precio;
    document.getElementById('edit_stock').value = repuesto.stock;
    document.getElementById('edit_descripcion').value = repuesto.descripcion || '';
    document.getElementById('modalEditarRepuesto').style.display = 'flex';
}

// Procesar Excel en el cliente
document.getElementById('inputExcel').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function(evt) {
        const data = new Uint8Array(evt.target.result);
        const workbook = XLSX.read(data, { type: 'array' });
        const firstSheetName = workbook.SheetNames[0];
        const worksheet = workbook.Sheets[firstSheetName];
        const jsonRows = XLSX.utils.sheet_to_json(worksheet, { defval: '' });

        const repuestosExtraidos = [];
        const previewBody = document.getElementById('previewBody');
        previewBody.innerHTML = '';

        jsonRows.forEach(row => {
            // Extraer dinámicamente columnas buscando encabezados comunes
            let nombre = row['Nombre'] || row['NOMBRE'] || row['Repuesto'] || row['REPUESTO'] || row['Producto'] || row['PRODUCTO'] || '';
            let categoria = row['Categoria'] || row['Categoría'] || row['CATEGORIA'] || 'General';
            let precio = parseFloat(row['Precio'] || row['PRECIO'] || row['Valor'] || row['VALOR'] || 0);
            let stock = parseInt(row['Stock'] || row['STOCK'] || row['Cantidad'] || row['CANTIDAD'] || 0);
            let descripcion = row['Descripcion'] || row['Descripción'] || row['DESCRIPCION'] || row['Detalle'] || '';

            if (nombre && String(nombre).trim() !== '') {
                repuestosExtraidos.push({
                    nombre: String(nombre).trim(),
                    categoria: String(categoria).trim(),
                    precio: isNaN(precio) ? 0 : precio,
                    stock: isNaN(stock) ? 0 : stock,
                    descripcion: String(descripcion).trim()
                });

                const tr = document.createElement('tr');
                tr.style.borderBottom = '1px solid var(--border-color)';
                tr.innerHTML = `
                    <td style="padding:6px; font-weight:bold;">${String(nombre).trim()}</td>
                    <td style="padding:6px;">${String(categoria).trim()}</td>
                    <td style="padding:6px; color:#10b981;">$${precio.toLocaleString('es-CO')}</td>
                    <td style="padding:6px;">${stock} un.</td>
                `;
                previewBody.appendChild(tr);
            }
        });

        if (repuestosExtraidos.length > 0) {
            document.getElementById('excelDataInput').value = JSON.stringify(repuestosExtraidos);
            document.getElementById('countPreview').innerText = repuestosExtraidos.length;
            document.getElementById('previewContainer').style.display = 'block';
            document.getElementById('btnGuardarExcel').disabled = false;
        } else {
            alert('No se detectaron repuestos con columnas de Nombre/Repuesto válidas en la primera hoja del Excel.');
            document.getElementById('previewContainer').style.display = 'none';
            document.getElementById('btnGuardarExcel').disabled = true;
        }
    };
    reader.readAsArrayBuffer(file);
});
</script>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
