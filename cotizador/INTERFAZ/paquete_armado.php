<?php
require_once("../CONEXION/conexion.php");

$error = "";
$success = "";

// Configuración para subida de imágenes
$upload_dir = "../IMAGENES/paquetes_armados/";
$allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$max_file_size = 5 * 1024 * 1024; // 5MB
// AJAX para calcular precio en tiempo real (desde el modal)
if (isset($_GET['ajax']) && $_GET['ajax'] === 'precio_paquete') {
    $id_paquete_armado = intval($_GET['id_paquete_armado'] ?? 0);
    $mano_obra = floatval($_GET['mano_obra'] ?? 0);
    $traslado = floatval($_GET['traslado'] ?? 0);
    $extras = $_GET['extras'] ?? '{}';
    $precio_total = calcularPrecioTotal($conexion, $id_paquete_armado, $mano_obra, $traslado, $extras);
    echo json_encode(['precio_total' => $precio_total]);
    exit;
}

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Función para subir imagen
function subirImagen($archivo, $upload_dir, $allowed_extensions, $max_file_size) {
    if (!isset($archivo['tmp_name']) || $archivo['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'No se subió ninguna imagen o hubo un error.'];
    }
    if ($archivo['size'] > $max_file_size) {
        return ['success' => false, 'error' => 'La imagen es demasiado grande. Máximo 5MB.'];
    }
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowed_extensions)) {
        return ['success' => false, 'error' => 'Formato no permitido. Solo: ' . implode(', ', $allowed_extensions)];
    }
    $check = getimagesize($archivo['tmp_name']);
    if ($check === false) {
        return ['success' => false, 'error' => 'El archivo no es una imagen válida.'];
    }
    $nombre_archivo = uniqid('paquete_') . '_' . time() . '.' . $extension;
    $ruta_completa = $upload_dir . $nombre_archivo;
    if (move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
        return ['success' => true, 'ruta' => $ruta_completa];
    } else {
        return ['success' => false, 'error' => 'Error al guardar la imagen.'];
    }
}
function eliminarImagen($ruta_imagen) {
    if ($ruta_imagen && file_exists($ruta_imagen)) {
        unlink($ruta_imagen);
    }
}

// Función para obtener el precio del paquete base
function obtenerPrecioPaquete($conexion, $id_paquete) {
    $stmt = $conexion->prepare("SELECT precio_total FROM paquete WHERE id = ?");
    $stmt->bind_param("i", $id_paquete);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row ? floatval($row['precio_total']) : 0;
}

// Función para obtener el total de materiales automáticos
function obtenerTotalMateriales($conexion, $id_paquete_armado) {
    $stmt = $conexion->prepare("
        SELECT SUM(mi.precio_unitario * pam.cantidad) as total_materiales
        FROM paquete_armado_material pam
        LEFT JOIN material_de_instalacion mi ON pam.id_material = mi.id
        WHERE pam.id_paquete_armado = ?
    ");
    $stmt->bind_param("i", $id_paquete_armado);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row ? floatval($row['total_materiales']) : 0;
}

// Función que inserta los materiales automáticos al crear/editar un paquete armado
function insertarMaterialesAutomaticos($conexion, $id_paquete_armado, $cantidad_camaras) {
    $materiales_base = [
        'RJ45' => 6,
        'TAQUETES' => 6,
        'PIJAS' => 6,
        'CAJA ESTANCA' => 1,
        'CABLE UTP' => 25,
        'GRAPAS' => 50,
        'CINTA DE AISLAR' => 1,
        'CINCHOS' => 10
    ];
    foreach ($materiales_base as $nombre_material => $cantidad_base) {
        $stmt = $conexion->prepare("
            SELECT mi.id 
            FROM material_de_instalacion mi
            LEFT JOIN tipos_material tm ON mi.tipo_material = tm.id
            WHERE UPPER(tm.nombre) = ? LIMIT 1
        ");
        $nombreBuscado = strtoupper($nombre_material);
        $stmt->bind_param("s", $nombreBuscado);
        $stmt->execute();
        $result = $stmt->get_result();
        $material = $result->fetch_assoc();
        $stmt->close();
        if ($material) {
            $cantidad_total = $cantidad_base * $cantidad_camaras;
            $stmt = $conexion->prepare("INSERT INTO paquete_armado_material (id_paquete_armado, id_material, cantidad) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $id_paquete_armado, $material['id'], $cantidad_total);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// ================= CRUD de paquete_armado =================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_pa'])) {
    $accion = $_POST['accion_pa'];
    $id = intval($_POST['id'] ?? 0);
    $id_paquete = intval($_POST['id_paquete'] ?? 0);
    $ruta_imagen = trim($_POST['ruta_imagen'] ?? '');
    $mantener_imagen = isset($_POST['mantener_imagen']);
    $cantidad_camaras = intval($_POST['cantidad_camaras'] ?? 1);

    // --- AGREGAR ---
    if ($accion === "agregar" && $id_paquete) {
        if (isset($_FILES['imagen_upload']) && $_FILES['imagen_upload']['error'] === UPLOAD_ERR_OK) {
            $resultado = subirImagen($_FILES['imagen_upload'], $upload_dir, $allowed_extensions, $max_file_size);
            if ($resultado['success']) {
                $ruta_imagen = $resultado['ruta'];
            } else {
                $error = $resultado['error'];
            }
        }
        if (!$error) {
            $conexion->begin_transaction();
            try {
                // Guarda paquete_armado con total en 0 (después se actualiza)
                $stmt = $conexion->prepare("INSERT INTO paquete_armado (id_paquete, ruta_imagen, total) VALUES (?, ?, 0)");
                $stmt->bind_param("is", $id_paquete, $ruta_imagen);
                $stmt->execute();
                $id_paquete_armado = $conexion->insert_id;
                $stmt->close();
                // Inserta materiales automáticos
                insertarMaterialesAutomaticos($conexion, $id_paquete_armado, $cantidad_camaras);
                // Calcula el total y actualiza
                $total_paquete = obtenerPrecioPaquete($conexion, $id_paquete);
                $total_materiales = obtenerTotalMateriales($conexion, $id_paquete_armado);
                $total = $total_paquete + $total_materiales;
                $stmt = $conexion->prepare("UPDATE paquete_armado SET total=? WHERE id=?");
                $stmt->bind_param("di", $total, $id_paquete_armado);
                $stmt->execute();
                $stmt->close();

                $conexion->commit();
                $success = "Paquete armado agregado correctamente con materiales y total calculado.";
            } catch (Exception $e) {
                $conexion->rollback();
                $error = "Error al agregar: " . $e->getMessage();
            }
        }
    }
    // --- EDITAR ---
    if ($accion === "editar" && $id && $id_paquete) {
        $nueva_ruta_imagen = $ruta_imagen;
        if (isset($_FILES['imagen_upload']) && $_FILES['imagen_upload']['error'] === UPLOAD_ERR_OK) {
            $resultado = subirImagen($_FILES['imagen_upload'], $upload_dir, $allowed_extensions, $max_file_size);
            if ($resultado['success']) {
                if ($ruta_imagen && !$mantener_imagen) eliminarImagen($ruta_imagen);
                $nueva_ruta_imagen = $resultado['ruta'];
            } else {
                $error = $resultado['error'];
            }
        }
        if (!$error) {
            $conexion->begin_transaction();
            try {
                $stmt = $conexion->prepare("UPDATE paquete_armado SET id_paquete=?, ruta_imagen=? WHERE id=?");
                $stmt->bind_param("isi", $id_paquete, $nueva_ruta_imagen, $id);
                $stmt->execute();
                $stmt->close();
                if ($cantidad_camaras > 0) {
                    $stmt = $conexion->prepare("DELETE FROM paquete_armado_material WHERE id_paquete_armado = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $stmt->close();
                    insertarMaterialesAutomaticos($conexion, $id, $cantidad_camaras);
                }
                // Calcula el nuevo total y lo actualiza
                $total_paquete = obtenerPrecioPaquete($conexion, $id_paquete);
                $total_materiales = obtenerTotalMateriales($conexion, $id);
                $total = $total_paquete + $total_materiales;
                $stmt = $conexion->prepare("UPDATE paquete_armado SET total=? WHERE id=?");
                $stmt->bind_param("di", $total, $id);
                $stmt->execute();
                $stmt->close();

                $conexion->commit();
                $success = "Paquete armado actualizado correctamente.";
            } catch (Exception $e) {
                $conexion->rollback();
                $error = "Error al editar: " . $e->getMessage();
            }
        }
    }
    // --- ELIMINAR ---
    if ($accion === "eliminar" && $id) {
        $stmt = $conexion->prepare("SELECT ruta_imagen FROM paquete_armado WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        if ($row && $row['ruta_imagen']) eliminarImagen($row['ruta_imagen']);
        $stmt = $conexion->prepare("DELETE FROM paquete_armado WHERE id=?");
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            $error = "Error al eliminar: " . $conexion->error;
        } else {
            $success = "Paquete armado eliminado correctamente.";
        }
        $stmt->close();
    }
    if ($error === "" && $success !== "") {
        header("Location: paquete_armado.php?msg=" . urlencode($success));
        exit;
    }
}

// ============= CRUD cotización SOLO CON LO NECESARIO =============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_co'])) {
    $accion = $_POST['accion_co'];
    $id = $_POST['id'] ?? '';
    $id_paquete_armado = intval($_POST['id_paquete_armado'] ?? 0);
    $mano_obra = floatval($_POST['mano_obra'] ?? 0);
    $traslado = floatval($_POST['traslado'] ?? 0);
    $extras = $_POST['extras'] ?? '{}';
    if ($accion === "agregar" && $id && $id_paquete_armado) {
        $precio_total = calcularPrecioTotal($conexion, $id_paquete_armado, $mano_obra, $traslado, $extras);
        $stmt = $conexion->prepare("INSERT INTO cotizacion (id, id_paquete_armado, mano_obra, traslado, extras, precio_total) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("siddsd", $id, $id_paquete_armado, $mano_obra, $traslado, $extras, $precio_total);
        if (!$stmt->execute()) {
            $error = "Error al agregar cotización: " . $conexion->error;
        } else {
            $success = "Cotización agregada correctamente con precio total: $" . number_format($precio_total, 2);
        }
        $stmt->close();
    }
    if ($accion === "editar" && $id) {
        $precio_total = calcularPrecioTotal($conexion, $id_paquete_armado, $mano_obra, $traslado, $extras);
        $stmt = $conexion->prepare("UPDATE cotizacion SET id_paquete_armado=?, mano_obra=?, traslado=?, extras=?, precio_total=? WHERE id=?");
        $stmt->bind_param("iddsds", $id_paquete_armado, $mano_obra, $traslado, $extras, $precio_total, $id);
        if (!$stmt->execute()) {
            $error = "Error al editar cotización: " . $conexion->error;
        } else {
            $success = "Cotización actualizada correctamente. Nuevo precio total: $" . number_format($precio_total, 2);
        }
        $stmt->close();
    }
    if ($accion === "eliminar" && $id) {
        $stmt = $conexion->prepare("DELETE FROM cotizacion WHERE id=?");
        $stmt->bind_param("s", $id);
        if (!$stmt->execute()) {
            $error = "Error al eliminar cotización: " . $conexion->error;
        } else {
            $success = "Cotización eliminada correctamente.";
        }
        $stmt->close();
    }
    if ($error === "" && $success !== "") {
        header("Location: paquete_armado.php?msg=" . urlencode($success));
        exit;
    }
}

// Cálculo del total para cotización
function calcularPrecioTotal($conexion, $id_paquete_armado, $mano_obra, $traslado, $extras_json) {
    // Obtén el precio del paquete armado seleccionado
    $stmt = $conexion->prepare("SELECT total FROM paquete_armado WHERE id = ?");
    $stmt->bind_param("i", $id_paquete_armado);
    $stmt->execute();
    $result = $stmt->get_result();
    $pa = $result->fetch_assoc();
    $stmt->close();
    $precio_paquete_armado = $pa ? floatval($pa['total']) : 0;

    // Extras JSON: precio_extras, descuento (puedes agregar más si quieres)
    $extras = json_decode($extras_json, true);
    $precio_extras = 0;
    $descuento = 0;
    if (is_array($extras)) {
        $precio_extras = isset($extras['precio_extras']) ? floatval($extras['precio_extras']) : 0;
        $descuento = isset($extras['descuento']) ? floatval($extras['descuento']) : 0;
    }
    // Cálculo final
    $precio_total = ($precio_paquete_armado + $mano_obra + $traslado + $precio_extras) - $descuento;
    return max(0, $precio_total); // nunca negativo
}



// ================== CONSULTAS PARA HTML ===================
$paquetes_armados = $conexion->query(
    "SELECT pa.id, p.nombre_paquete, pa.ruta_imagen, p.cantidad_camaras, pa.id_paquete, pa.total
     FROM paquete_armado pa
     LEFT JOIN paquete p ON pa.id_paquete = p.id
     ORDER BY pa.id DESC"
);

$paquetes = $conexion->query("SELECT id, nombre_paquete, cantidad_camaras, precio_total FROM paquete ORDER BY nombre_paquete");
$clientes = $conexion->query("SELECT id, nombre FROM clientes ORDER BY nombre");
$materiales = $conexion->query("
    SELECT mi.id, tm.nombre AS tipo, m.nombre AS marca, mi.precio_unitario 
    FROM material_de_instalacion mi
    LEFT JOIN tipos_material tm ON mi.tipo_material = tm.id 
    LEFT JOIN marca m ON mi.marca = m.id 
    ORDER BY mi.id
");
$cotizaciones = $conexion->query(
    "SELECT c.*, pa.id AS id_paquete_armado, p.nombre_paquete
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
    <title>Paquetes Armados & Cotizaciones | BAK'TUN</title>
    <link rel="icon" href="../IMAGENES/LOGO BAK´TUN.png">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../ESTILOS/CSS_COTIZACION.CSS">
    <script>
    window.PRECIOS_MATERIALES = <?php
        $precios = [];
        foreach ($materiales as $mat) {
            $precios[strtoupper($mat['tipo'])] = floatval($mat['precio_unitario']);
        }
        echo json_encode($precios, JSON_UNESCAPED_UNICODE);
    ?>;
    </script>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo-container">
                <div class="logo-glow"></div>
                <img src="../IMAGENES/LOGO BAK´TUN.png" class="logo" alt="BAKTUN Logo">
            </div>
            <div class="main-title">Paquetes Armados & Cotizaciones</div>
            <div class="subtitle">Gestiona paquetes armados con materiales automáticos y cotizaciones con precios calculados</div>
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
            <!-- PAQUETES ARMADOS -->
            <div class="cat-card">
                <div class="cat-card-title">Paquetes Armados</div>
                <button class="add-btn" onclick="abrirModalPA()">+ Agregar Paquete Armado</button>
                <div class="cat-list" id="list-paquetes-armados">
                    <?php foreach($paquetes_armados as $pa): ?>
                        <div class="cat-row">
                            <span>
                                <b><?= htmlspecialchars($pa['nombre_paquete']) ?></b>
                                <br>Cámaras: <?= $pa['cantidad_camaras'] ?>
                                <br>Total: <b style="color:#8e9b67;">$<?= number_format($pa['total'], 2) ?></b>
                                <?php if ($pa['ruta_imagen']): ?>
                                    <br>
                                    <img src="<?= htmlspecialchars($pa['ruta_imagen']) ?>"
                                         alt="Imagen del paquete"
                                         style="max-width:60px; max-height:60px; border-radius:4px; margin:5px 0;">
                                    <br>
                                    <a href="<?= htmlspecialchars($pa['ruta_imagen']) ?>" target="_blank" style="color:var(--accent-gold);">Ver imagen completa</a>
                                <?php else: ?>
                                    <br><span style="color:#999; font-style:italic;">Sin imagen</span>
                                <?php endif; ?>
                            </span>
                            <div class="actions" style="display: flex;">
                                <button class="edit-btn" onclick="abrirModalPA(<?= $pa['id'] ?>, '<?= $pa['id_paquete'] ?? 0 ?>', '<?= htmlspecialchars(addslashes($pa['ruta_imagen'] ?? '')) ?>', <?= $pa['cantidad_camaras'] ?? 1 ?>)">✏️</button>
                                <button class="delete-btn" onclick="eliminarPA(<?= $pa['id'] ?>)">🗑️</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <!-- COTIZACIONES -->
            <div class="cat-card">
    <div class="cat-card-title">Cotizaciones</div>
    <button class="add-btn" onclick="abrirModalCO()">+ Agregar Cotización</button>
    <div class="cat-list" id="list-cotizaciones">
        <?php foreach($cotizaciones as $c): ?>
    <div class="cat-row">
        <span>
            <b><?= htmlspecialchars($c['id']) ?></b>
            <br>Paquete: <?= htmlspecialchars($c['nombre_paquete']) ?>
            <br>Mano de Obra: $<?= number_format($c['mano_obra'],2) ?>
            <br>Traslado: $<?= number_format($c['traslado'],2) ?>
            <?php
                $extrasData = json_decode($c['extras'], true);
                $precioExtras = isset($extrasData['precio_extras']) ? floatval($extrasData['precio_extras']) : 0;
                $descuento = isset($extrasData['descuento']) ? floatval($extrasData['descuento']) : 0;
            ?>
            <br>Extras: <span style="color:#8e44ad;">$<?= number_format($precioExtras, 2) ?></span>
            <?php if ($descuento > 0): ?>
                | Descuento: <span style="color:#c0392b;">-$<?= number_format($descuento, 2) ?></span>
            <?php endif; ?>

            <br>Total: <b style="color: #27ae60;">$<?= number_format($c['precio_total'],2) ?></b>
        </span>

                <div class="actions" style="display: flex;">
                    <button class="edit-btn" onclick="abrirModalCO('<?= htmlspecialchars($c['id']) ?>', <?= $c['id_paquete_armado'] ?>, <?= $c['mano_obra'] ?>, <?= $c['traslado'] ?>, '<?= htmlspecialchars(addslashes($c['extras'])) ?>')">✏️</button>
                    <button class="delete-btn" onclick="eliminarCO('<?= htmlspecialchars($c['id']) ?>')">🗑️</button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

        </div>
    </div>

    <!-- MODAL PAQUETE ARMADO -->
    <div class="modal-bg" id="modalPABg">
        <div class="modal">
            <h2 id="modalPATitle">Agregar Paquete Armado</h2>
            <form id="modalPAForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="accion_pa" id="modalPAAccion" value="agregar">
                <input type="hidden" name="id" id="modalPAId" value="0">
                <input type="hidden" name="ruta_imagen" id="modalPARutaImagenHidden" value="">
                <input type="hidden" id="precioTotalMateriales" name="precioTotalMateriales" value="0">
                <label>Paquete Base</label>
                <select name="id_paquete" id="modalPAIdPaquete" required onchange="actualizarCantidadCamaras()">
                    <option value="">Selecciona paquete...</option>
                    <?php foreach($paquetes as $p): ?>
                        <option value="<?= $p['id'] ?>" data-cantidad="<?= $p['cantidad_camaras'] ?>" data-precio="<?= $p['precio_total'] ?>">
                            <?= htmlspecialchars($p['nombre_paquete']) ?> - <?= $p['cantidad_camaras'] ?> cámaras - $<?= number_format($p['precio_total'], 2) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label>Cantidad de Cámaras (para calcular materiales)</label>
                <div style="display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0;">
                    <?php for($i = 0; $i <= 32; $i++): ?>
                        <label style="display: flex; align-items: center; margin: 0;">
                            <input type="radio" name="cantidad_camaras" value="<?= $i ?>" <?= $i === 1 ? 'checked' : '' ?> style="margin-right: 5px;">
                            <?= $i ?>
                        </label>
                    <?php endfor; ?>
                </div>
                <small style="color: #999; display: block; margin-bottom: 15px;">
                    Los materiales se calcularán automáticamente según la cantidad de cámaras seleccionada.
                </small>
                <label>Imagen del Paquete</label>
                <div class="imagen-upload-container" id="drop-area">
                    <input type="file" name="imagen_upload" id="modalPAImagenUpload"
                           accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                           onchange="previsualizarImagen(this, 'previewPA')">
                    <div class="drag-instructions">O haz clic para seleccionar una imagen.</div>
                    <div id="previewPA" class="preview-container"></div>
                    <small style="color: #999; display: block; margin-top: 5px;">
                        Formatos permitidos: JPG, PNG, GIF, WEBP. Máximo 5MB.
                    </small>
                    <div id="mantenerImagenContainer" style="display: none; margin-top: 10px;">
                        <label style="font-size: 14px;">
                            <input type="checkbox" name="mantener_imagen" id="modalPAMantenerImagen">
                            Mantener imagen actual si no se selecciona una nueva
                        </label>
                    </div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="modal-btn cancel" onclick="cerrarModalPA()">Cancelar</button>
                    <button type="submit" class="modal-btn" id="modalPABtnGuardar">Guardar</button>
                </div>
            </form>
        </div>
    </div>
    <!-- MODAL COTIZACION -->
    <!-- MODAL COTIZACION SOLO CON LO NECESARIO -->
<div class="modal-bg" id="modalCOBg">
    <div class="modal" style="max-width: 600px;">
        <h2 id="modalCOTitle">Agregar Cotización</h2>
        <form id="modalCOForm" method="POST">
            <input type="hidden" name="accion_co" id="modalCOAccion" value="agregar">
            <label>ID Cotización</label>
            <input type="text" name="id" id="modalCOId" maxlength="50" required>
            <label>Paquete Armado</label>
            <select name="id_paquete_armado" id="modalCOIdPaqueteArmado" required onchange="calcularPrecioTotal()">
                <option value="">Selecciona paquete armado...</option>
                <?php
                $paquetes_armados2 = $conexion->query(
                    "SELECT pa.id, p.nombre_paquete FROM paquete_armado pa LEFT JOIN paquete p ON pa.id_paquete = p.id ORDER BY pa.id DESC"
                );
                foreach($paquetes_armados2 as $pa): ?>
                    <option value="<?= $pa['id'] ?>"><?= htmlspecialchars($pa['nombre_paquete']) ?></option>
                <?php endforeach; ?>
            </select>
            <label>Mano de Obra</label>
            <input type="number" name="mano_obra" id="modalCOManoObra" min="0" step="0.01" required onchange="calcularPrecioTotal()">
            <label>Traslado</label>
            <input type="number" name="traslado" id="modalCOTraslado" min="0" step="0.01" required onchange="calcularPrecioTotal()">
            <label>Extras (JSON)</label>
            <textarea name="extras" id="modalCOExtras" rows="3" placeholder='{"precio_extras":0,"descuento":0}'></textarea>
            <small style="color: #999; display: block; margin-bottom: 15px;">
                Ejemplo: {"precio_extras":500,"descuento":100}
            </small>
            <label>Precio Total (Calculado Automáticamente)</label>
            <input type="number" name="precio_total" id="modalCOPrecioTotal" min="0" step="0.01" readonly style="background: #f5f5f5; color: #27ae60; font-weight: bold;">
            <div class="modal-actions">
                <button type="button" class="modal-btn cancel" onclick="cerrarModalCO()">Cancelar</button>
                <button type="submit" class="modal-btn" id="modalCOBtnGuardar">Guardar</button>
            </div>
        </form>
    </div>
</div>

    <script src="../FUNCIONALIDAD/paquete_armado_cotizacion.js"></script>
</body>
</html>
