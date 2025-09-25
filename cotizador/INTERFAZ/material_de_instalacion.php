<?php
require_once("../CONEXION/conexion.php");

// Acciones CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id = intval($_POST['id'] ?? 0);

    // Campos
    $tipo_material = intval($_POST['tipo_material'] ?? 0);
    $marca = intval($_POST['marca'] ?? 0);
    $precio = floatval($_POST['precio'] ?? 0);
    $unidad = trim($_POST['unidad'] ?? '');
    $precio_unitario = floatval($_POST['precio_unitario'] ?? 0);
    $cantidad = intval($_POST['cantidad'] ?? 0);
    $cantidad_minima = intval($_POST['cantidad_minima'] ?? 0);

    if ($accion === "agregar") {
        $sql = "INSERT INTO material_de_instalacion (tipo_material, marca, precio, unidad, precio_unitario, cantidad, cantidad_minima)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("iidssii", $tipo_material, $marca, $precio, $unidad, $precio_unitario, $cantidad, $cantidad_minima);
        $stmt->execute();
    }
    if ($accion === "editar" && $id > 0) {
        $sql = "UPDATE material_de_instalacion SET tipo_material=?, marca=?, precio=?, unidad=?, precio_unitario=?, cantidad=?, cantidad_minima=? WHERE id=?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("iidssiii", $tipo_material, $marca, $precio, $unidad, $precio_unitario, $cantidad, $cantidad_minima, $id);
        $stmt->execute();
    }
    if ($accion === "eliminar" && $id > 0) {
        $conexion->query("DELETE FROM material_de_instalacion WHERE id=$id");
    }
    header("Location: material_de_instalacion.php");
    exit;
}

// Consultas
$materiales = $conexion->query("SELECT m.*, tm.nombre AS tipo, ma.nombre AS marca_nombre FROM material_de_instalacion m
                                LEFT JOIN tipos_material tm ON m.tipo_material = tm.id
                                LEFT JOIN marca ma ON m.marca = ma.id
                                ORDER BY m.id DESC");
$tipos_material = $conexion->query("SELECT id, nombre FROM tipos_material ORDER BY nombre ASC");
$marcas = $conexion->query("SELECT id, nombre FROM marca ORDER BY nombre ASC");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Materiales de Instalación | BAK'TUN</title>
    <link rel="icon" href="../IMAGENES/LOGO BAK´TUN.png">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../ESTILOS/CSS_COTIZACION.CSS">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo-container">
                <div class="logo-glow"></div>
                <img src="..//IMAGENES/LOGO BAK´TUN.png" class="logo" alt="BAKTUN Logo">
            </div>
            <div class="main-title">Materiales de Instalación</div>
            <div class="subtitle">Gestiona los materiales, precios y stock para cotizaciones e instalaciones</div>
            <div class="back-button-container" style="margin-top:18px;">
                <a href="PANEL.HTML" class="back-btn">
                    ← Regresar al Panel
                </a>
            </div>
        </div>
        <div class="cat-grid">
            <div class="cat-card" style="grid-column: span 2;">
                <div class="cat-card-title">Lista de Materiales</div>
                <button class="add-btn" onclick="abrirModalMaterial()">+ Agregar Material</button>
                <div class="cat-list" id="list-materiales">
                    <?php foreach($materiales as $mat): ?>
                        <div class="cat-row" style="flex-wrap:wrap;">
                            <span style="flex:2;">
                                <b><?= htmlspecialchars($mat['marca_nombre']) ?></b> - <?= htmlspecialchars($mat['tipo']) ?><br>
                                <small><?= htmlspecialchars($mat['unidad']) ?></small>
                            </span>
                            <span style="flex:2;">
                                Precio: $<?= number_format($mat['precio'],2) ?> <br>
                                Unitario: $<?= number_format($mat['precio_unitario'],2) ?>
                            </span>
                            <span style="flex:1;">
                                Cantidad: <b><?= $mat['cantidad'] ?></b><br>
                                Mínima: <?= $mat['cantidad_minima'] ?>
                            </span>
                            <button class="edit-btn"
                                onclick="abrirModalMaterial(
                                    <?= $mat['id'] ?>,
                                    <?= $mat['tipo_material'] ?? 'null' ?>,
                                    <?= $mat['marca'] ?? 'null' ?>,
                                    '<?= htmlspecialchars(addslashes($mat['unidad'])) ?>',
                                    '<?= $mat['precio'] ?>',
                                    '<?= $mat['precio_unitario'] ?>',
                                    <?= $mat['cantidad'] ?>,
                                    <?= $mat['cantidad_minima'] ?>
                                )">✏️</button>
                            <button class="delete-btn" onclick="eliminarMaterial(<?= $mat['id'] ?>)">🗑️</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL AGREGAR/EDITAR -->
    <div class="modal-bg" id="modalMaterialBg">
        <div class="modal">
            <h2 id="modalMaterialTitle">Agregar Material</h2>
            <form id="modalMaterialForm" method="POST">
                <input type="hidden" name="accion" id="modalMaterialAccion" value="agregar">
                <input type="hidden" name="id" id="modalMaterialId" value="0">

                <label>Tipo de Material</label>
                <select name="tipo_material" id="modalTipoMaterial" required>
                    <option value="">Selecciona tipo...</option>
                    <?php foreach($tipos_material as $op): ?>
                        <option value="<?= $op['id'] ?>"><?= htmlspecialchars($op['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Marca</label>
                <select name="marca" id="modalMarca" required>
                    <option value="">Selecciona marca...</option>
                    <?php foreach($marcas as $op): ?>
                        <option value="<?= $op['id'] ?>"><?= htmlspecialchars($op['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Unidad</label>
                <input type="text" name="unidad" id="modalUnidad" maxlength="50" required placeholder="(pieza, metro, kit, etc)">

                <label>Precio ($)</label>
                <input type="number" name="precio" id="modalPrecio" min="0" step="0.01" required>

                <label>Precio Unitario ($)</label>
                <input type="number" name="precio_unitario" id="modalPrecioUnitario" min="0" step="0.01" required>

                <label>Cantidad</label>
                <input type="number" name="cantidad" id="modalCantidad" min="0" required>

                <label>Cantidad Mínima</label>
                <input type="number" name="cantidad_minima" id="modalCantidadMinima" min="0" required>

                <div class="modal-actions">
                    <button type="button" class="modal-btn cancel" onclick="cerrarModalMaterial()">Cancelar</button>
                    <button type="submit" class="modal-btn" id="modalMaterialBtnGuardar">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../FUNCIONALIDAD/material_de_instalacion.js"></script>
</body>
</html>
