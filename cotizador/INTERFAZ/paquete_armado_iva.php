<?php
require_once("../CONEXION/conexion.php");

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_iva'])) {
    $id = $_POST['id'] ?? '';
    $iva = floatval($_POST['iva'] ?? 0);

    // Obtener el precio base (sin IVA)
    $stmt = $conexion->prepare("SELECT precio_total, iva FROM cotizacion WHERE id = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $cot = $result->fetch_assoc();
    $stmt->close();

    if ($cot) {
        $precio_base = floatval($cot['precio_total']) - floatval($cot['iva']);
        $precio_con_iva = $precio_base + $iva;

        $stmt = $conexion->prepare("UPDATE cotizacion SET iva = ?, precio_total = ? WHERE id = ?");
        $stmt->bind_param("dds", $iva, $precio_con_iva, $id);
        if (!$stmt->execute()) {
            $error = "Error al actualizar IVA: " . $conexion->error;
        } else {
            $success = "IVA actualizado correctamente. Nuevo total: $" . number_format($precio_con_iva, 2);
        }
        $stmt->close();
    } else {
        $error = "Cotización no encontrada.";
    }

    if ($error === "" && $success !== "") {
        header("Location: paquete_armado_iva.php?msg=" . urlencode($success));
        exit;
    }
}

$cotizaciones = $conexion->query(
    "SELECT c.*, p.nombre_paquete 
     FROM cotizacion c
     LEFT JOIN paquete_armado pa ON c.id_paquete_armado = pa.id
     LEFT JOIN paquete p ON pa.id_paquete = p.id
     ORDER BY c.fecha_creacion DESC"
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Actualizar IVA | BAK'TUN</title>
    <link rel="icon" href="../IMAGENES/LOGO BAK´TUN.png">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../ESTILOS/CSS_COTIZACION.CSS">
    <style>
        .cotizaciones-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 0.95rem;
        }
        .cotizaciones-table th,
        .cotizaciones-table td {
            border: 1px solid rgba(178, 154, 91, 0.2);
            padding: 12px 16px;
            text-align: center;
        }
        .cotizaciones-table th {
            background-color: rgba(178, 154, 91, 0.1);
            color: var(--accent-gold);
            font-family: 'Cinzel', serif;
        }
        .cotizaciones-table td b {
            color: var(--accent-green);
        }
        .cotizaciones-table .edit-btn {
            font-size: 1rem;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div class="logo-container">
            <div class="logo-glow"></div>
            <img src="../IMAGENES/LOGO BAK´TUN.png" class="logo" alt="BAKTUN Logo">
        </div>
        <div class="main-title">Actualizar IVA</div>
        <div class="subtitle">Introduce una cantidad fija que se sumará al precio base</div>
        <div class="back-button-container">
            <a href="PANEL.HTML" class="back-btn">← Regresar al Panel</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="msg-toast active" style="background:#c0392b;color:#fff;"><?php echo htmlspecialchars($error); ?></div>
    <?php elseif (isset($_GET['msg'])): ?>
        <div class="msg-toast active"><?php echo htmlspecialchars($_GET['msg']); ?></div>
    <?php endif; ?>

    <div class="cat-grid">
        <div class="cat-card">
            <div class="cat-card-title">Cotizaciones con IVA</div>

            <div style="overflow-x: auto;">
                <table class="cotizaciones-table">
                    <thead>
                    <tr>
                        <th>ID Cotización</th>
                        <th>Paquete</th>
                        <th>Precio Base</th>
                        <th>IVA Agregado</th>
                        <th>Total con IVA</th>
                        <th>Acción</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach($cotizaciones as $c): 
                        $iva = floatval($c['iva']);
                        $total = floatval($c['precio_total']);
                        $base_sin_iva = $total - $iva;
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($c['id']) ?></td>
                            <td><?= htmlspecialchars($c['nombre_paquete']) ?></td>
                            <td>$<?= number_format($base_sin_iva, 2) ?></td>
                            <td>$<?= number_format($iva, 2) ?></td>
                            <td><b>$<?= number_format($total, 2) ?></b></td>
                            <td>
                                <button class="edit-btn" onclick="abrirModalIVA('<?= htmlspecialchars($c['id']) ?>', <?= $iva ?>)">✏️</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL IVA -->
<div class="modal-bg" id="modalIVABg">
    <div class="modal">
        <h2>Actualizar IVA</h2>
        <form method="POST">
            <input type="hidden" name="accion_iva" value="actualizar">
            <input type="hidden" name="id" id="modalIVAId">
            <label for="modalIVAValor">Cantidad a agregar (IVA)</label>
            <input type="number" name="iva" id="modalIVAValor" min="0" step="0.01" required>
            <div class="modal-actions">
                <button type="button" class="modal-btn cancel" onclick="cerrarModalIVA()">Cancelar</button>
                <button type="submit" class="modal-btn">Guardar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalIVA(id, ivaActual) {
    document.getElementById("modalIVAId").value = id;
    document.getElementById("modalIVAValor").value = ivaActual;
    document.getElementById("modalIVABg").classList.add("active");
}
function cerrarModalIVA() {
    document.getElementById("modalIVABg").classList.remove("active");
}
</script>
</body>
</html>
