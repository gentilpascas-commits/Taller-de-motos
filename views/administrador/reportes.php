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

$pdo = Database::getConnection();

// OBTENER RANGO DE FECHAS
$ano_actual = date('Y');
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : "$ano_actual-01-01";
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'general';

// 1. MÉTIRICAS GENERALES DEL TALLER (motos_bd)
$stmtFacturas = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM facturas WHERE estado = 'pagada' AND DATE(created_at) BETWEEN ? AND ?");
$stmtFacturas->execute([$fecha_inicio, $fecha_fin]);
$totalIngresos = (float)$stmtFacturas->fetchColumn();

$stmtOrdenes = $pdo->prepare("SELECT COUNT(*) FROM ordenes_trabajo WHERE estado = 'completado' AND DATE(created_at) BETWEEN ? AND ?");
$stmtOrdenes->execute([$fecha_inicio, $fecha_fin]);
$ordenesCompletadas = (int)$stmtOrdenes->fetchColumn();

$stmtClientes = $pdo->prepare("SELECT COUNT(DISTINCT id_cliente) FROM facturas WHERE DATE(created_at) BETWEEN ? AND ?");
$stmtClientes->execute([$fecha_inicio, $fecha_fin]);
$clientesAtendidos = (int)$stmtClientes->fetchColumn();

$stmtStockCritico = $pdo->query("SELECT COUNT(*) FROM repuestos WHERE stock < 5");
$stockCritico = (int)$stmtStockCritico->fetchColumn();

// 2. TENDENCIA DE FACTURACIÓN DIARIA PARA GRÁFICO
$stmtGrafico = $pdo->prepare("
    SELECT DATE(created_at) as fecha, SUM(total) as total_dia 
    FROM facturas 
    WHERE estado = 'pagada' AND DATE(created_at) BETWEEN ? AND ? 
    GROUP BY DATE(created_at) 
    ORDER BY fecha ASC
");
$stmtGrafico->execute([$fecha_inicio, $fecha_fin]);
$datosGrafico = $stmtGrafico->fetchAll();

// 3. CATEGORÍAS DE REPUESTOS Y STOCK
$stmtCategorias = $pdo->query("SELECT categoria, SUM(stock) as total_stock, SUM(stock * precio) as valor_total FROM repuestos GROUP BY categoria");
$datosCategorias = $stmtCategorias->fetchAll();

// 4. ÚLTIMAS FACTURAS EMITIDAS
$stmtUltimasFacturas = $pdo->prepare("
    SELECT f.*, u.nombre as cliente_nombre, m.marca, m.modelo, m.placa 
    FROM facturas f 
    JOIN usuarios u ON f.id_cliente = u.id 
    JOIN ordenes_trabajo o ON f.id_orden = o.id 
    JOIN motocicletas m ON o.id_moto = m.id 
    ORDER BY f.created_at DESC LIMIT 10
");
$stmtUltimasFacturas->execute();
$ultimasFacturas = $stmtUltimasFacturas->fetchAll();

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <div>
                <h1 style="margin: 0; font-size: 28px; color: var(--accent);"><i class="fa-solid fa-chart-line"></i> Reportes y KPIs Operativos</h1>
                <p style="color: var(--text-muted); font-size: 14px;">Análisis de ingresos, órdenes completadas, inventarios y volumen de clientes</p>
            </div>
            
            <!-- Filtro de Fecha -->
            <form method="GET" action="reportes.php" style="display: flex; gap: 10px; align-items: center; background: var(--bg-card); padding: 10px 16px; border-radius: 12px; border: 1px solid var(--border-color);">
                <label style="font-size: 12px; color: var(--text-muted); font-weight: bold;">Desde:</label>
                <input type="date" name="fecha_inicio" value="<?= htmlspecialchars($fecha_inicio) ?>" style="padding: 6px 10px; font-size: 12px;">
                <label style="font-size: 12px; color: var(--text-muted); font-weight: bold;">Hasta:</label>
                <input type="date" name="fecha_fin" value="<?= htmlspecialchars($fecha_fin) ?>" style="padding: 6px 10px; font-size: 12px;">
                <button type="submit" class="btn-electric" style="padding: 6px 14px; font-size: 12px;"><i class="fa-solid fa-filter"></i> Filtrar</button>
            </form>
        </div>

        <!-- Tarjetas de Indicadores Clave (KPIs) -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 35px;">
            <div class="card" style="padding: 22px; border-radius: 16px; border-left: 4px solid #10b981; background: var(--bg-card);">
                <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: bold;">Facturación Total Pagada</div>
                <div style="font-size: 32px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: #10b981; margin-top: 6px;">$<?= number_format($totalIngresos, 0, ',', '.') ?></div>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;"><i class="fa-solid fa-circle-check"></i> En el periodo seleccionado</div>
            </div>

            <div class="card" style="padding: 22px; border-radius: 16px; border-left: 4px solid #00f3ff; background: var(--bg-card);">
                <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: bold;">Órdenes Mantenimiento Completadas</div>
                <div style="font-size: 32px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: #00f3ff; margin-top: 6px;"><?= $ordenesCompletadas ?></div>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;"><i class="fa-solid fa-wrench"></i> Motocicletas entregadas</div>
            </div>

            <div class="card" style="padding: 22px; border-radius: 16px; border-left: 4px solid #7964ff; background: var(--bg-card);">
                <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: bold;">Clientes Atendidos</div>
                <div style="font-size: 32px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: #7964ff; margin-top: 6px;"><?= $clientesAtendidos ?></div>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;"><i class="fa-solid fa-user-check"></i> Clientes únicos con factura</div>
            </div>

            <div class="card" style="padding: 22px; border-radius: 16px; border-left: 4px solid #ff9800; background: var(--bg-card);">
                <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: bold;">Alertas de Stock Crítico</div>
                <div style="font-size: 32px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: #ff9800; margin-top: 6px;"><?= $stockCritico ?></div>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;"><i class="fa-solid fa-triangle-exclamation"></i> Repuestos con stock < 5</div>
            </div>
        </div>

        <!-- Secciones de Gráficos e Información -->
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px; margin-bottom: 35px;">
            <!-- Gráfico de Tendencia de Ingresos -->
            <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 18px; padding: 25px;">
                <h3 style="margin: 0 0 20px 0; color: var(--text-main); font-size: 18px;"><i class="fa-solid fa-chart-area" style="color: var(--accent);"></i> Tendencia de Ingresos Diarios</h3>
                <canvas id="chartIngresos" height="140"></canvas>
            </div>

            <!-- Distribución por Categoría de Repuestos -->
            <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 18px; padding: 25px;">
                <h3 style="margin: 0 0 20px 0; color: var(--text-main); font-size: 18px;"><i class="fa-solid fa-chart-pie" style="color: #ff9800;"></i> Valor por Categoría</h3>
                <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color); color: var(--text-muted); text-align: left;">
                            <th style="padding: 8px 0;">Categoría</th>
                            <th style="padding: 8px 0;">Stock</th>
                            <th style="padding: 8px 0; text-align: right;">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($datosCategorias as $cat): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 10px 0; font-weight: bold;"><?= htmlspecialchars($cat['categoria']) ?></td>
                                <td style="padding: 10px 0; color: var(--text-muted);"><?= (int)$cat['total_stock'] ?> unid</td>
                                <td style="padding: 10px 0; text-align: right; font-weight: bold; color: var(--accent);">$<?= number_format((float)$cat['valor_total'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabla de Últimas Facturas Emisivas -->
        <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 18px; padding: 25px;">
            <h3 style="margin: 0 0 20px 0; color: var(--text-main); font-size: 18px;"><i class="fa-solid fa-clock-rotate-left" style="color: #10b981;"></i> Últimas Facturas y Servicios Registrados</h3>
            <table class="moto-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 12px;">
                        <th style="padding: 12px;">Nº FACTURA</th>
                        <th style="padding: 12px;">CLIENTE</th>
                        <th style="padding: 12px;">MOTOCICLETA</th>
                        <th style="padding: 12px;">TOTAL FACTURA</th>
                        <th style="padding: 12px;">ESTADO</th>
                        <th style="padding: 12px;">FECHA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ultimasFacturas)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 30px; color: var(--text-muted);">No hay facturas registradas en la base de datos.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ultimasFacturas as $f): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px; font-family: 'Orbitron', sans-serif; font-weight: bold; color: var(--accent);">FAC-<?= sprintf('%05d', $f['id']) ?></td>
                                <td style="padding: 12px;"><strong><?= htmlspecialchars($f['cliente_nombre']) ?></strong></td>
                                <td style="padding: 12px;"><?= htmlspecialchars($f['marca'] . ' ' . $f['modelo']) ?> (<span style="color: var(--accent);"><?= htmlspecialchars($f['placa']) ?></span>)</td>
                                <td style="padding: 12px; font-weight: bold; font-family: 'Orbitron', sans-serif; color: #10b981;">$<?= number_format((float)$f['total'], 0, ',', '.') ?></td>
                                <td style="padding: 12px;">
                                    <span class="badge <?= $f['estado'] === 'pagada' ? 'badge-listo' : 'badge-diagnostico' ?>"><?= strtoupper($f['estado']) ?></span>
                                </td>
                                <td style="padding: 12px; font-size: 12px; color: var(--text-muted);"><?= date('d/m/Y H:i', strtotime($f['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('chartIngresos').getContext('2d');
const labels = <?= json_encode(array_column($datosGrafico, 'fecha')) ?>;
const dataIngresos = <?= json_encode(array_map('floatval', array_column($datosGrafico, 'total_dia'))) ?>;

new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels.length ? labels : ['Sin datos en rango'],
        datasets: [{
            label: 'Ingresos ($ COP)',
            data: dataIngresos.length ? dataIngresos : [0],
            borderColor: '#00f3ff',
            backgroundColor: 'rgba(0, 243, 255, 0.15)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#00f3ff',
            pointRadius: 5
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { labels: { color: '#f1f5f9' } }
        },
        scales: {
            x: { ticks: { color: '#94a3b8' }, grid: { color: 'rgba(255,255,255,0.05)' } },
            y: { ticks: { color: '#94a3b8' }, grid: { color: 'rgba(255,255,255,0.05)' } }
        }
    }
});
</script>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
