<?php
require_once("../CONEXION/conexion.php");

// Si se envía una actualización de estado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_estado'])) {
    $id_orden = intval($_POST['id_orden']);
    $nuevo_estado = $_POST['estado'];
    $conexion->query("UPDATE ordenes SET estado='$nuevo_estado' WHERE id=$id_orden");
    header("Location: ordenes.php");
    exit;
}

// Consulta principal
$ordenes = $conexion->query("SELECT * FROM ordenes ORDER BY fecha_creacion DESC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Órdenes | BAK'TUN</title>
  <link rel="stylesheet" href="../ESTILOS/CSS_COTIZACION.CSS">
  <link rel="icon" href="../IMAGENES/LOGO BAK´TUN.png">
</head>
<body>
<div class="container">
  <div class="header">
    <div class="logo-container">
      <div class="logo-glow"></div>
      <img src="../IMAGENES/LOGO BAK´TUN.png" class="logo" alt="BAKTUN Logo">
    </div>
    <div class="main-title">Listado de Órdenes</div>
    <div class="subtitle">Visualiza y actualiza el estado de las órdenes de instalación</div>
    <div class="back-button-container" style="margin-top:18px;">
      <a href="PANEL.HTML" class="back-btn">← Regresar al Panel</a>
    </div>
  </div>

  <div class="cat-grid">
    <div class="cat-card" style="grid-column: span 2;">
      <div class="cat-card-title">Órdenes de Clientes</div>
      <div class="cat-list">
        <?php foreach ($ordenes as $orden): ?>
          <div class="cat-row" style="flex-wrap:wrap; gap: 1rem;">
            <span style="flex: 3;">
              <b>Cliente:</b> <?= htmlspecialchars($orden['nombre_cliente']) ?><br>
              <b>Dirección:</b> <?= htmlspecialchars($orden['direccion_instalacion']) ?><br>
              <b>Municipio:</b> <?= htmlspecialchars($orden['municipio']) ?><br>
              <b>Fecha:</b> <?= date("d/m/Y H:i", strtotime($orden['fecha_creacion'])) ?>
            </span>

            <span style="flex: 2;">
              <form method="POST" style="display:flex; flex-direction:column; gap:0.3rem;">
                <input type="hidden" name="id_orden" value="<?= $orden['id'] ?>">
                <select name="estado" required>
                  <option value="pagado" <?= $orden['estado'] === 'pagado' ? 'selected' : '' ?>>Pagado</option>
                  <option value="proceso" <?= $orden['estado'] === 'proceso' ? 'selected' : '' ?>>En Proceso</option>
                  <option value="finalizado" <?= $orden['estado'] === 'finalizado' ? 'selected' : '' ?>>Finalizado</option>
                </select>
                <button type="submit" name="cambiar_estado" class="edit-btn">Actualizar Estado</button>
              </form>
            </span>

            <span style="flex: 2;">
              <b>Total a Pagar:</b> $<?= number_format($orden['total_a_pagar'], 2) ?><br>
              <b>Tipo:</b> <?= htmlspecialchars($orden['tipo_inmueble']) ?><br>
              <b>Urgente:</b> <?= $orden['urgente'] === 'sí' ? '✅' : '❌' ?>
            </span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
</body>
</html>
