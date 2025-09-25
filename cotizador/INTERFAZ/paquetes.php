<?php
require_once("../CONEXION/conexion.php");

// ---- CRUD DE PAQUETES ----
$error = "";
$success = "";

// AGREGAR/EDITAR PAQUETE CON COMPONENTES
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    $accion = $_POST['accion'];
    $id = intval($_POST['id'] ?? 0);

    if ($accion === "agregar" || $accion === "editar") {
        $nombre = trim($_POST['nombre_paquete']);
        $precio_total = floatval($_POST['precio_total']);
        
        if ($nombre && $precio_total >= 0) {
            // Calcular cantidad total de cámaras
            $cantidad_total_camaras = 0;
            foreach ($_POST['camara'] ?? [] as $cant) {
                $cantidad_total_camaras += intval($cant);
            }
            
            if ($accion === "agregar") {
                // Insertar paquete
                $result = $conexion->query("INSERT INTO paquete (nombre_paquete, cantidad_camaras, precio_total) VALUES 
                ('{$conexion->real_escape_string($nombre)}', $cantidad_total_camaras, $precio_total)");
                $id_paquete = $conexion->insert_id;
            } else {
                // Actualizar paquete
                $conexion->query("UPDATE paquete SET nombre_paquete='{$conexion->real_escape_string($nombre)}', cantidad_camaras=$cantidad_total_camaras, precio_total=$precio_total WHERE id=$id");
                $id_paquete = $id;
                // Eliminar componentes existentes
                $conexion->query("DELETE FROM paquete_camara WHERE id_paquete=$id_paquete");
                $conexion->query("DELETE FROM paquete_accesorio WHERE id_paquete=$id_paquete");
            }
            
            // Insertar cámaras
            foreach ($_POST['camara'] ?? [] as $id_camara => $cant) {
                $id_camara = intval($id_camara);
                $cant = intval($cant);
                if ($cant > 0) {
                    $conexion->query("INSERT INTO paquete_camara (id_paquete, id_camara, cantidad) VALUES ($id_paquete, $id_camara, $cant)");
                }
            }
            
            // Insertar accesorios
            foreach ($_POST['accesorio'] ?? [] as $id_accesorio => $cant) {
                $id_accesorio = intval($id_accesorio);
                $cant = intval($cant);
                if ($cant > 0) {
                    $conexion->query("INSERT INTO paquete_accesorio (id_paquete, id_accesorio, cantidad) VALUES ($id_paquete, $id_accesorio, $cant)");
                }
            }
            
            $success = $accion === "agregar" ? "Paquete agregado." : "Paquete actualizado.";
        } else {
            $error = "Datos incompletos para " . ($accion === "agregar" ? "agregar" : "editar") . " paquete.";
        }
    }
    
    if ($accion === "eliminar" && $id) {
        $conexion->query("DELETE FROM paquete WHERE id=$id");
        $success = "Paquete eliminado.";
    }
    
    // Solo recarga si no hay error
    if ($error === "" && $success !== "") {
        header("Location: paquetes.php?msg=" . urlencode($success));
        exit;
    }
}

// CONSULTAS
$paquetes = $conexion->query("SELECT * FROM paquete ORDER BY id DESC");
$camaras = $conexion->query("SELECT c.id, m.nombre AS marca, c.resolucion, c.precio FROM camaras c LEFT JOIN marca m ON c.marca = m.id ORDER BY m.nombre, c.resolucion");
$accesorios = $conexion->query("SELECT * FROM accesorios ORDER BY nombre ASC");

function obtenerComponentes($conexion, $id_paquete) {
    // Cámaras
    $camaras = [];
    $res = $conexion->query("SELECT pc.cantidad, cam.id, m.nombre as marca, cam.resolucion 
        FROM paquete_camara pc 
        JOIN camaras cam ON pc.id_camara=cam.id 
        LEFT JOIN marca m ON cam.marca = m.id
        WHERE pc.id_paquete=$id_paquete");
    while($r = $res->fetch_assoc()) $camaras[] = $r;
    
    // Accesorios
    $accesorios = [];
    $res = $conexion->query("SELECT pa.cantidad, acc.id, acc.nombre 
        FROM paquete_accesorio pa 
        JOIN accesorios acc ON pa.id_accesorio=acc.id 
        WHERE pa.id_paquete=$id_paquete");
    while($r = $res->fetch_assoc()) $accesorios[] = $r;
    
    return ['camaras' => $camaras, 'accesorios' => $accesorios];
}

// Función para obtener componentes de un paquete para edición
function obtenerComponentesParaEdicion($conexion, $id_paquete) {
    $componentes = ['camaras' => [], 'accesorios' => []];
    
    // Cámaras
    $res = $conexion->query("SELECT id_camara, cantidad FROM paquete_camara WHERE id_paquete=$id_paquete");
    while($r = $res->fetch_assoc()) {
        $componentes['camaras'][$r['id_camara']] = $r['cantidad'];
    }
    
    // Accesorios
    $res = $conexion->query("SELECT id_accesorio, cantidad FROM paquete_accesorio WHERE id_paquete=$id_paquete");
    while($r = $res->fetch_assoc()) {
        $componentes['accesorios'][$r['id_accesorio']] = $r['cantidad'];
    }
    
    return $componentes;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Paquetes | BAK'TUN</title>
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
            <div class="main-title">Paquetes de Cámaras</div>
            <div class="subtitle">Gestiona paquetes, sus cámaras y accesorios incluidos</div>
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
            <!-- Paquetes -->
            <div class="cat-card">
                <div class="cat-card-title">Paquetes</div>
                <button class="add-btn" onclick="abrirModalPaquete()">+ Agregar Paquete</button>
                <div class="cat-list" id="list-paquetes">
                    <?php foreach($paquetes as $paq): 
                        $componentes = obtenerComponentes($conexion, $paq['id']); ?>
                        <div class="cat-row" style="flex-direction: column;align-items: flex-start;">
                            <span><b><?= htmlspecialchars($paq['nombre_paquete']) ?></b></span>
                            <span><small>Cámaras: <?= $paq['cantidad_camaras'] ?> | Precio: $<?= number_format($paq['precio_total'],2) ?></small></span>
                            <!-- Componentes (resumido) -->
                            <span style="margin:8px 0;">
                                <?php if (count($componentes['camaras'])): ?>
                                    <b>Cámaras:</b>
                                    <?php foreach($componentes['camaras'] as $c): ?>
                                        <?= htmlspecialchars($c['marca']." ".$c['resolucion']) ?> (<?= $c['cantidad'] ?>)<br>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <?php if (count($componentes['accesorios'])): ?>
                                    <b>Accesorios:</b>
                                    <?php foreach($componentes['accesorios'] as $a): ?>
                                        <?= htmlspecialchars($a['nombre']) ?> (<?= $a['cantidad'] ?>)<br>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </span>
                            <div style="margin-top:7px;">
                                <button class="edit-btn" onclick="abrirModalPaquete(<?= $paq['id'] ?>)">✏️ Editar</button>
                                <button class="delete-btn" onclick="eliminarPaquete(<?= $paq['id'] ?>)">🗑️ Eliminar</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- MODAL PAQUETE UNIFICADO (Agregar/Editar con componentes) -->
    <div class="modal-bg" id="modalPaqueteBg">
        <div class="modal">
            <h2 id="modalPaqueteTitle">Agregar Paquete</h2>
            <form id="modalPaqueteForm" method="POST">
                <input type="hidden" name="accion" id="modalPaqueteAccion" value="agregar">
                <input type="hidden" name="id" id="modalPaqueteId" value="0">
                
                <label>Nombre del Paquete</label>
                <input type="text" name="nombre_paquete" id="modalNombrePaquete" maxlength="100" required>
                
                <!-- Sección de Componentes -->
                <div class="componentes-section">
                    <h3>Cámaras</h3>
                    <?php foreach($camaras as $c): ?>
                        <div class="componente-item">
                            <div class="componente-info">
                                <strong><?= htmlspecialchars($c['marca']." ".$c['resolucion']) ?></strong>
                                <div class="precio-unitario">$<?= number_format($c['precio'], 2) ?> c/u</div>
                            </div>
                            <div class="componente-controls">
                                <input type="number" 
                                       min="0" 
                                       name="camara[<?= $c['id'] ?>]" 
                                       id="camara<?= $c['id'] ?>" 
                                       data-precio="<?= $c['precio'] ?>"
                                       data-tipo="camara"
                                       style="width:60px;" 
                                       placeholder="0"
                                       onchange="calcularPrecioTotal()">
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <h3>Accesorios</h3>
                    <?php foreach($accesorios as $a): ?>
                        <div class="componente-item">
                            <div class="componente-info">
                                <strong><?= htmlspecialchars($a['nombre']) ?></strong>
                                <div class="precio-unitario">$<?= number_format($a['precio'], 2) ?> c/u</div>
                            </div>
                            <div class="componente-controls">
                                <input type="number" 
                                       min="0" 
                                       name="accesorio[<?= $a['id'] ?>]" 
                                       id="accesorio<?= $a['id'] ?>" 
                                       data-precio="<?= $a['precio'] ?>"
                                       data-tipo="accesorio"
                                       style="width:60px;" 
                                       placeholder="0"
                                       onchange="calcularPrecioTotal()">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="precio-total-calculado">
                    <div>Precio Total Calculado: $<span id="precioTotalCalculado">0.00</span></div>
                </div>
                
                <input type="hidden" name="precio_total" id="modalPrecioTotal" value="0">
                
                <div class="modal-actions">
                    <button type="button" class="modal-btn cancel" onclick="cerrarModalPaquete()">Cancelar</button>
                    <button type="submit" class="modal-btn" id="modalPaqueteBtnGuardar">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Datos de componentes para edición (JSON desde PHP)
        const componentesData = <?= json_encode(
            array_reduce($paquetes->fetch_all(MYSQLI_ASSOC), function($acc, $paq) use ($conexion) {
                $acc[$paq['id']] = obtenerComponentesParaEdicion($conexion, $paq['id']);
                return $acc;
            }, [])
        ) ?>;
    </script>
    <script src="../FUNCIONALIDAD/paquetes.js"></script>
</body>
</html>