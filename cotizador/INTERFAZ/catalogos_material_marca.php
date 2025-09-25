<?php
require_once("../CONEXION/conexion.php");

// Manejo de acciones PHP (AGREGAR, EDITAR, ELIMINAR) al inicio
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tabla = $_POST['tabla'];
    $nombre = trim($_POST['nombre'] ?? '');
    $id = intval($_POST['id'] ?? 0);
    $accion = $_POST['accion'] ?? '';
    if ($tabla === "tipos_material" && $accion === "agregar" && $nombre) {
        $conexion->query("INSERT INTO tipos_material (nombre) VALUES ('{$conexion->real_escape_string($nombre)}')");
    }
    if ($tabla === "marca" && $accion === "agregar" && $nombre) {
        $conexion->query("INSERT INTO marca (nombre) VALUES ('{$conexion->real_escape_string($nombre)}')");
    }
    if ($tabla === "tipos_material" && $accion === "editar" && $nombre && $id) {
        $conexion->query("UPDATE tipos_material SET nombre='{$conexion->real_escape_string($nombre)}' WHERE id={$id}");
    }
    if ($tabla === "marca" && $accion === "editar" && $nombre && $id) {
        $conexion->query("UPDATE marca SET nombre='{$conexion->real_escape_string($nombre)}' WHERE id={$id}");
    }
    if ($tabla === "tipos_material" && $accion === "eliminar" && $id) {
        $conexion->query("DELETE FROM tipos_material WHERE id={$id}");
    }
    if ($tabla === "marca" && $accion === "eliminar" && $id) {
        $conexion->query("DELETE FROM marca WHERE id={$id}");
    }
    header("Location: catalogos_material_marca.php");
    exit;
}

// Consulta las tablas
$tipos_material = $conexion->query("SELECT * FROM tipos_material ORDER BY id DESC");
$marcas = $conexion->query("SELECT * FROM marca ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Catálogo de Material y Marca | BAK'TUN</title>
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
            <div class="main-title">Catálogo de Material y Marca</div>
            <div class="subtitle">Agrega, edita o elimina tipos de material y marcas utilizadas en instalaciones</div>
            
            <!-- Botón de regreso al panel -->
            <div class="back-button-container">
                <a href="PANEL.HTML" class="back-btn">
                    ← Regresar al Panel
                </a>
            </div>
        </div>
        <div class="cat-grid">
            <!-- Tipos de Material -->
            <div class="cat-card">
                <div class="cat-card-title">Tipos de Material</div>
                <button class="add-btn" onclick="abrirModal('tipos_material')">+ Agregar</button>
                <div class="cat-list" id="list-tipos-material">
                    <?php foreach($tipos_material as $tipo): ?>
                        <div class="cat-row">
                            <span><?= htmlspecialchars($tipo['nombre']) ?></span>
                            <button class="edit-btn" onclick="abrirModal('tipos_material', <?= $tipo['id'] ?>, '<?= htmlspecialchars(addslashes($tipo['nombre'])) ?>')">✏️</button>
                            <button class="delete-btn" onclick="eliminar('tipos_material', <?= $tipo['id'] ?>)">🗑️</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <!-- Marcas -->
            <div class="cat-card">
                <div class="cat-card-title">Marcas</div>
                <button class="add-btn" onclick="abrirModal('marca')">+ Agregar</button>
                <div class="cat-list" id="list-marcas">
                    <?php foreach($marcas as $marca): ?>
                        <div class="cat-row">
                            <span><?= htmlspecialchars($marca['nombre']) ?></span>
                            <button class="edit-btn" onclick="abrirModal('marca', <?= $marca['id'] ?>, '<?= htmlspecialchars(addslashes($marca['nombre'])) ?>')">✏️</button>
                            <button class="delete-btn" onclick="eliminar('marca', <?= $marca['id'] ?>)">🗑️</button>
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
                <input type="text" name="nombre" id="modalNombre" placeholder="Nombre..." maxlength="100" required>
                <div class="modal-actions">
                    <button type="button" class="modal-btn cancel" onclick="cerrarModal()">Cancelar</button>
                    <button type="submit" class="modal-btn" id="modalBtnGuardar">Guardar</button>
                </div>
            </form>
        </div>
    </div>
    <script src="../FUNCIONALIDAD/catalogos_material_marca.js"></script>
</body>
</html>