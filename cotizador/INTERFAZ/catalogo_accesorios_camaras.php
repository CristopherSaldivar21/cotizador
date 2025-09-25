<?php
require_once("../CONEXION/conexion.php");

// --- ACCIONES ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tabla = $_POST['tabla'];
    $accion = $_POST['accion'] ?? '';
    $id = intval($_POST['id'] ?? 0);

    // ACCESORIOS
    if ($tabla === "accesorios") {
        $nombre = trim($_POST['nombre'] ?? '');
        $cantidad = intval($_POST['cantidad'] ?? 1);
        $precio = floatval($_POST['precioAcc'] ?? 0);
        if ($accion === "agregar" && $nombre) {
            $conexion->query("INSERT INTO accesorios (nombre, cantidad, precio) VALUES (
                '{$conexion->real_escape_string($nombre)}', $cantidad, $precio
            )");
        }
        if ($accion === "editar" && $id && $nombre) {
            $conexion->query("UPDATE accesorios SET 
                nombre='{$conexion->real_escape_string($nombre)}', 
                cantidad=$cantidad, 
                precio=$precio 
                WHERE id={$id}");
        }
        if ($accion === "eliminar" && $id) {
            $conexion->query("DELETE FROM accesorios WHERE id={$id}");
        }
    }

    // CAMARAS
    if ($tabla === "camaras") {
        $marca = intval($_POST['marca'] ?? 0);
        $resolucion = trim($_POST['resolucion'] ?? '');
        $tipo = $_POST['tipo'] ?? 'BULLET';
        $vision = $_POST['vision'] ?? 'COLOR';
        $precio = floatval($_POST['precio'] ?? 0);
        if ($accion === "agregar" && $marca && $resolucion && $tipo && $vision && $precio > 0) {
            $conexion->query(
                "INSERT INTO camaras (marca, resolucion, tipo, vision, precio) 
                 VALUES ($marca, '{$conexion->real_escape_string($resolucion)}', 
                 '{$conexion->real_escape_string($tipo)}', '{$conexion->real_escape_string($vision)}', $precio)"
            );
        }
        if ($accion === "editar" && $id && $marca && $resolucion && $tipo && $vision && $precio > 0) {
            $conexion->query(
                "UPDATE camaras 
                 SET marca=$marca, resolucion='{$conexion->real_escape_string($resolucion)}', 
                     tipo='{$conexion->real_escape_string($tipo)}', 
                     vision='{$conexion->real_escape_string($vision)}', 
                     precio=$precio 
                 WHERE id=$id"
            );
        }
        if ($accion === "eliminar" && $id) {
            $conexion->query("DELETE FROM camaras WHERE id=$id");
        }
    }
    header("Location: catalogo_accesorios_camaras.php");
    exit;
}

// CONSULTAS
$accesorios = $conexion->query("SELECT * FROM accesorios ORDER BY id DESC");
$camaras = $conexion->query("SELECT c.*, m.nombre as marca_nombre FROM camaras c LEFT JOIN marca m ON c.marca = m.id ORDER BY c.id DESC");
$marcas = $conexion->query("SELECT * FROM marca ORDER BY nombre ASC");
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Catálogo de Accesorios y Cámaras | BAK'TUN</title>
    <link rel="icon" href="../IMAGENES/LOGO BAK´TUN.png">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../ESTILOS/CSS_COTIZACION.CSS">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo-container">
                <div class="logo-glow"></div>
                <img src="../IMAGENES/LOGO BAK´TUN.png" class="logo" alt="BAKTUN Logo">
            </div>
            <div class="main-title">Catálogo de Accesorios y Cámaras</div>
            <div class="subtitle">Agrega, edita o elimina accesorios y cámaras para tus instalaciones</div>
            <div class="back-button-container">
                <a href="PANEL.HTML" class="back-btn">← Regresar al Panel</a>
            </div>
        </div>
        <div class="cat-grid">
            <!-- Accesorios -->
            <div class="cat-card">
                <div class="cat-card-title">Accesorios</div>
                <button class="add-btn" onclick="abrirModal('accesorios')">+ Agregar Accesorio</button>
                <div class="cat-list" id="list-accesorios">
                    <?php foreach($accesorios as $acc): ?>
    <div class="cat-row">
        <span><?= htmlspecialchars($acc['nombre']) ?> | Cantidad: <?= $acc['cantidad'] ?> | $<?= number_format($acc['precio'],2) ?></span>
        <button class="edit-btn" onclick="abrirModal('accesorios', <?= $acc['id'] ?>, '<?= htmlspecialchars(addslashes($acc['nombre'])) ?>', <?= $acc['cantidad'] ?>, <?= $acc['precio'] ?>)">✏️</button>
        <button class="delete-btn" onclick="eliminar('accesorios', <?= $acc['id'] ?>)">🗑️</button>
    </div>
<?php endforeach; ?>

                </div>
            </div>
            <!-- Cámaras -->
            <div class="cat-card">
                <div class="cat-card-title">Cámaras</div>
                <button class="add-btn" onclick="abrirModal('camaras')">+ Agregar Cámara</button>
                <div class="cat-list" id="list-camaras">
                    <?php foreach($camaras as $cam): ?>
                        <div class="cat-row" style="flex-wrap:wrap;">
                            <span style="flex:2;">
    <b><?= htmlspecialchars($cam['marca_nombre']) ?></b> - <?= htmlspecialchars($cam['resolucion']) ?>
    (<?= htmlspecialchars($cam['tipo']) ?>, <?= htmlspecialchars($cam['vision']) ?>)
</span>

                            <span style="flex:1;">
                                $<?= number_format($cam['precio'],2) ?>
                            </span>
                            <button class="edit-btn" onclick="abrirModal('camaras', <?= $cam['id'] ?>, <?= $cam['marca'] ?? 'null' ?>, '<?= htmlspecialchars(addslashes($cam['resolucion'])) ?>', '<?= $cam['precio'] ?>')">✏️</button>
                            <button class="delete-btn" onclick="eliminar('camaras', <?= $cam['id'] ?>)">🗑️</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal Reutilizable -->
    <div class="modal-bg" id="modalBg">
        <div class="modal">
            <h2 id="modalTitle"></h2>
            <form id="modalForm" method="POST">
                <input type="hidden" name="tabla" id="modalTabla">
                <input type="hidden" name="accion" id="modalAccion">
                <input type="hidden" name="id" id="modalId">

                <!-- Campos accesorios -->
<div id="modalCamposAccesorios" style="display:none;">
    <label>Nombre del accesorio</label>
    <input type="text" name="nombre" id="modalNombre" maxlength="100" placeholder="Nombre..." required>
    <label>Cantidad</label>
    <input type="number" name="cantidad" id="modalCantidad" min="1" step="1" placeholder="Cantidad..." required>
    <label>Precio ($)</label>
    <input type="number" name="precioAcc" id="modalPrecioAcc" min="0" step="0.01" placeholder="Precio..." required>
</div>

                <!-- Campos cámaras -->
<div id="modalCamposCamaras" style="display:none;">
    <label>Marca</label>
    <select name="marca" id="modalMarca" required>
        <option value="">Selecciona marca...</option>
        <?php foreach($marcas as $m): ?>
            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nombre']) ?></option>
        <?php endforeach; ?>
    </select>
    <label>Resolución</label>
    <input type="text" name="resolucion" id="modalResolucion" maxlength="50" placeholder="Ej: 1080p, 4K, 5MP, etc" required>

    <label>Tipo</label>
    <select name="tipo" id="modalTipo" required>
        <option value="BULLET">BULLET</option>
        <option value="DOMO">DOMO</option>
        <option value="IP">IP</option>
    </select>

    <label>Visión</label>
    <select name="vision" id="modalVision" required>
        <option value="B/N">B/N</option>
        <option value="COLOR">COLOR</option>
    </select>

    <label>Precio ($)</label>
    <input type="number" name="precio" id="modalPrecio" min="0" step="0.01" placeholder="Precio" required>
</div>

                <div class="modal-actions">
                    <button type="button" class="modal-btn cancel" onclick="cerrarModal()">Cancelar</button>
                    <button type="submit" class="modal-btn" id="modalBtnGuardar">Guardar</button>
                </div>
            </form>
        </div>
    </div>
    <script src="../FUNCIONALIDAD/catalogo_accesorios_camaras.js"></script>
</body>
</html>
