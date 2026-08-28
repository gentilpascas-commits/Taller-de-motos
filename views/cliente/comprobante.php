<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/factura_model.php';

$idFactura = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($idFactura <= 0) {
    die("ID de factura inválido.");
}

$facturaModel = new FacturaModel();
$factura = $facturaModel->obtenerPorId($idFactura);

if (!$factura) {
    die("Factura no encontrada.");
}

// Validar que el cliente tenga permiso de ver la factura
$userId = $_SESSION['id_usuario'];
$userRol = $_SESSION['user']['rol'] ?? '';

if ($userRol === 'cliente' && $factura['id_cliente'] != $userId) {
    die("Acceso denegado: No tienes permisos para visualizar esta factura.");
}

$subtotal = (float)$factura['desglose_mano_obra'] + (float)$factura['desglose_repuestos'];
$impuestos = (float)$factura['impuestos'];
$total = (float)$factura['total'];
$nroFactura = sprintf("FAC-%05d", $factura['id']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Factura <?= $nroFactura ?> | ELECTROCHEPE MOTOS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Orbitron:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #0b0e19;
            color: #f1f5f9;
            margin: 0;
            padding: 30px 15px;
        }

        .factura-box {
            background: #111726;
            max-width: 700px;
            margin: 0 auto;
            border-radius: 20px;
            border: 1px solid #1e293b;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #1e293b;
            padding-bottom: 25px;
            margin-bottom: 25px;
        }

        .brand {
            font-family: 'Orbitron', sans-serif;
            font-size: 22px;
            color: #00f3ff;
            font-weight: 800;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .info-block label {
            display: block;
            color: #94a3b8;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .table-detalles {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .table-detalles th {
            background: rgba(255,255,255,0.03);
            color: #94a3b8;
            text-transform: uppercase;
            font-size: 11px;
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #1e293b;
        }

        .table-detalles td {
            padding: 14px 12px;
            border-bottom: 1px solid #1e293b;
        }

        .totales-box {
            width: 280px;
            margin-left: auto;
            font-size: 14px;
        }

        .totales-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            color: #94a3b8;
        }

        .totales-row.total-final {
            border-top: 2px solid #00f3ff;
            font-family: 'Orbitron', sans-serif;
            font-size: 20px;
            color: #10b981;
            font-weight: bold;
            padding-top: 12px;
        }

        .actions-bar {
            max-width: 700px;
            margin: 25px auto 0 auto;
            display: flex;
            gap: 15px;
        }

        .btn-action {
            flex: 1;
            padding: 14px;
            border-radius: 12px;
            border: none;
            font-weight: 800;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
        }

        @media print {
            body { background: white; color: black; padding: 0; }
            .factura-box { background: white; border: none; box-shadow: none; padding: 0; color: black; }
            .brand { color: #0284c7; }
            .actions-bar { display: none; }
        }
    </style>
</head>
<body>

    <div class="factura-box" id="facturaContainer">
        <div class="header">
            <div>
                <div class="brand"><i class="fa-solid fa-motorcycle"></i> ELECTROCHEPE MOTOS</div>
                <div style="color: #94a3b8; font-size: 12px; margin-top: 4px;">Taller Especializado y Electromovilidad</div>
                <div style="color: #94a3b8; font-size: 12px;">NIT: 900.123.456-7 | Bogotá, Colombia</div>
            </div>
            <div style="text-align: right;">
                <div style="font-family: 'Orbitron', sans-serif; font-size: 24px; color: #00f3ff; font-weight: bold;"><?= $nroFactura ?></div>
                <div style="font-size: 12px; color: #94a3b8; margin-top: 4px;">Fecha: <?= date('d/m/Y H:i', strtotime($factura['created_at'])) ?></div>
                <div style="margin-top: 6px;">
                    <span style="background: <?= $factura['estado'] === 'pagada' ? 'rgba(16,185,129,0.2)' : 'rgba(245,158,11,0.2)' ?>; color: <?= $factura['estado'] === 'pagada' ? '#10b981' : '#f59e0b' ?>; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: bold; text-transform: uppercase;">
                        <?= strtoupper($factura['estado']) ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-block">
                <label>Datos del Cliente</label>
                <strong><?= htmlspecialchars($factura['cliente_nombre']) ?></strong><br>
                <span>NIT/CC: <?= htmlspecialchars($factura['nit_cc'] ?? 'N/A') ?></span><br>
                <span>Tel: <?= htmlspecialchars($factura['telefono'] ?? 'N/A') ?></span>
            </div>
            <div class="info-block">
                <label>Motocicleta Atendida</label>
                <strong><?= htmlspecialchars($factura['marca'] . ' ' . $factura['modelo']) ?></strong><br>
                <span style="color: #00f3ff; font-weight: bold;">PLACA: <?= htmlspecialchars($factura['placa']) ?></span>
            </div>
        </div>

        <table class="table-detalles">
            <thead>
                <tr>
                    <th>DESCRIPCIÓN DEL SERVICIO Y COMPONENTES</th>
                    <th style="text-align: right;">SUBTOTAL</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>Mano de Obra Especializada</strong><br>
                        <span style="font-size: 12px; color: #94a3b8;">Inspección técnica, diagnóstico y mantenimiento general</span>
                    </td>
                    <td style="text-align: right; font-weight: bold;">$<?= number_format((float)$factura['desglose_mano_obra'], 0, ',', '.') ?></td>
                </tr>
                <tr>
                    <td>
                        <strong>Consumo de Repuestos y Materiales</strong><br>
                        <span style="font-size: 12px; color: #94a3b8;">Lubricantes, insumos y repuestos instalados en la orden</span>
                    </td>
                    <td style="text-align: right; font-weight: bold;">$<?= number_format((float)$factura['desglose_repuestos'], 0, ',', '.') ?></td>
                </tr>
            </tbody>
        </table>

        <div class="totales-box">
            <div class="totales-row">
                <span>Subtotal Neto</span>
                <span>$<?= number_format($subtotal, 0, ',', '.') ?></span>
            </div>
            <div class="totales-row">
                <span>Impuesto IVA (19%)</span>
                <span>$<?= number_format($impuestos, 0, ',', '.') ?></span>
            </div>
            <div class="totales-row total-final">
                <span>TOTAL</span>
                <span>$<?= number_format($total, 0, ',', '.') ?> COP</span>
            </div>
        </div>

        <div style="margin-top: 40px; border-top: 1px dashed #1e293b; padding-top: 20px; text-align: center; color: #94a3b8; font-size: 12px;">
            Gracias por confiar en <strong>ELECTROCHEPE MOTOS</strong>. Conserva esta factura para la garantía de tus servicios.
        </div>
    </div>

    <div class="actions-bar">
        <button onclick="window.close()" class="btn-action" style="background: #1e293b; color: #fff;">
            <i class="fa-solid fa-xmark"></i> Cerrar
        </button>
        <button onclick="descargarPDF()" class="btn-action" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #fff;">
            <i class="fa-solid fa-file-pdf"></i> Descargar Factura en PDF
        </button>
    </div>

<script>
function descargarPDF() {
    const element = document.getElementById('facturaContainer');
    const opt = {
        margin: 10,
        filename: 'Factura_<?= $nroFactura ?>_ELECTROCHEPE_MOTOS.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, backgroundColor: '#111726' },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };
    html2pdf().set(opt).from(element).save();
}
</script>

</body>
</html>
