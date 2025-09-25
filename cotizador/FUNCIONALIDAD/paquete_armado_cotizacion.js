// ============ FUNCIONES UTILES ===============
function mostrarMensaje(mensaje, tipo = 'success') {
    const toast = document.createElement('div');
    toast.className = `msg-toast active`;
    toast.style.background = tipo === 'error' ? '#c0392b' : '#27ae60';
    toast.style.color = '#fff';
    toast.textContent = mensaje;
    document.body.appendChild(toast);
    setTimeout(() => { toast.remove(); }, 3500);
}

// ============ PAQUETES ARMADOS ===============
function abrirModalPA(id = 0, id_paquete = 0, ruta_imagen = '', cantidad_camaras = 1) {
    const modal = document.getElementById('modalPABg');
    const form = document.getElementById('modalPAForm');
    const title = document.getElementById('modalPATitle');
    const accion = document.getElementById('modalPAAccion');
    const idField = document.getElementById('modalPAId');
    const idPaqueteField = document.getElementById('modalPAIdPaquete');
    const rutaImagenHidden = document.getElementById('modalPARutaImagenHidden');
    const mantenerImagenContainer = document.getElementById('mantenerImagenContainer');
    const previewContainer = document.getElementById('previewPA');
    const btnGuardar = document.getElementById('modalPABtnGuardar');
    form.reset();
    previewContainer.innerHTML = '';
    mantenerImagenContainer.style.display = 'none';

    if (id > 0) {
        title.textContent = 'Editar Paquete Armado';
        accion.value = 'editar';
        idField.value = id;
        idPaqueteField.value = id_paquete;
        rutaImagenHidden.value = ruta_imagen;
        btnGuardar.textContent = 'Actualizar';
        const radioBtn = document.querySelector(`input[name="cantidad_camaras"][value="${cantidad_camaras}"]`);
        if (radioBtn) radioBtn.checked = true;
        if (ruta_imagen) {
            mantenerImagenContainer.style.display = 'block';
            previewContainer.innerHTML = `
                <div style="margin-bottom: 10px;">
                    <strong>Imagen actual:</strong><br>
                    <img src="${ruta_imagen}" alt="Imagen actual" style="max-width: 150px; max-height: 150px; border-radius: 4px;">
                    <br><a href="${ruta_imagen}" target="_blank" style="color: var(--accent-gold);">Ver imagen completa</a>
                </div>
            `;
        }
    } else {
        title.textContent = 'Agregar Paquete Armado';
        accion.value = 'agregar';
        idField.value = 0;
        btnGuardar.textContent = 'Guardar';
        const defaultRadio = document.querySelector(`input[name="cantidad_camaras"][value="1"]`);
        if (defaultRadio) defaultRadio.checked = true;
    }
    modal.classList.add('active');
    actualizarCantidadCamaras();
    setTimeout(actualizarInfoMateriales, 100);
}

function cerrarModalPA() {
    document.getElementById('modalPABg').classList.remove('active');
}

function eliminarPA(id) {
    if (confirm('¿Estás seguro de eliminar este paquete armado? Esta acción no se puede deshacer.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="accion_pa" value="eliminar">
            <input type="hidden" name="id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function actualizarCantidadCamaras() {
    const selectPaquete = document.getElementById('modalPAIdPaquete');
    if (!selectPaquete || !selectPaquete.value) return;
    const selectedOption = selectPaquete.options[selectPaquete.selectedIndex];
    const cantidadCamaras = selectedOption.dataset.cantidad;
    if (cantidadCamaras) {
        const radioBtn = document.querySelector(`input[name="cantidad_camaras"][value="${cantidadCamaras}"]`);
        if (radioBtn) radioBtn.checked = true;
    }
    setTimeout(actualizarInfoMateriales, 100);
}

function previsualizarImagen(input, containerId) {
    const container = document.getElementById(containerId);
    container.innerHTML = '';
    if (input.files && input.files[0]) {
        const file = input.files[0];
        if (file.size > 5 * 1024 * 1024) {
            mostrarMensaje('La imagen es demasiado grande. Máximo 5MB.', 'error');
            input.value = '';
            return;
        }
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            mostrarMensaje('Formato no permitido. Solo: JPG, PNG, GIF, WEBP.', 'error');
            input.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = function(e) {
            container.innerHTML = `
                <div style="margin-bottom: 10px;">
                    <strong>Vista previa:</strong><br>
                    <img src="${e.target.result}" alt="Preview" style="max-width: 150px; max-height: 150px; border-radius: 4px;">
                    <br><small style="color: #999;">${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)</small>
                </div>
            `;
        };
        reader.readAsDataURL(file);
    }
}

// ============ COTIZACIONES ===============
function abrirModalCO(id = '', id_paquete_armado = 0, mano_obra = 0, traslado = 0, extras = '{}') {
    const modal = document.getElementById('modalCOBg');
    const form = document.getElementById('modalCOForm');
    const title = document.getElementById('modalCOTitle');
    const accion = document.getElementById('modalCOAccion');
    const idField = document.getElementById('modalCOId');
    const idPaqueteArmadoField = document.getElementById('modalCOIdPaqueteArmado');
    const manoObraField = document.getElementById('modalCOManoObra');
    const trasladoField = document.getElementById('modalCOTraslado');
    const extrasField = document.getElementById('modalCOExtras');
    const precioTotalField = document.getElementById('modalCOPrecioTotal');
    const btnGuardar = document.getElementById('modalCOBtnGuardar');
    form.reset();
    precioTotalField.value = 0;
    if (id) {
        title.textContent = 'Editar Cotización';
        accion.value = 'editar';
        idField.value = id;
        idField.readOnly = true;
        idPaqueteArmadoField.value = id_paquete_armado;
        manoObraField.value = mano_obra;
        trasladoField.value = traslado;
        extrasField.value = extras;
        btnGuardar.textContent = 'Actualizar';
    } else {
        title.textContent = 'Agregar Cotización';
        accion.value = 'agregar';
        idField.readOnly = false;
        extrasField.value = '{"precio_extras":0,"descuento":0}';
        btnGuardar.textContent = 'Guardar';
    }
    modal.classList.add('active');
    setTimeout(() => calcularPrecioTotal(), 100);
}


function cerrarModalCO() {
    document.getElementById('modalCOBg').classList.remove('active');
}

function eliminarCO(id) {
    if (confirm('¿Estás seguro de eliminar esta cotización? Esta acción no se puede deshacer.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="accion_co" value="eliminar">
            <input type="hidden" name="id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function calcularPrecioTotal() {
    const idPaqueteArmado = document.getElementById('modalCOIdPaqueteArmado').value;
    const manoObra = parseFloat(document.getElementById('modalCOManoObra').value) || 0;
    const traslado = parseFloat(document.getElementById('modalCOTraslado').value) || 0;
    const extras = document.getElementById('modalCOExtras').value || '{}';
    const precioTotalField = document.getElementById('modalCOPrecioTotal');
    if (!idPaqueteArmado) {
        precioTotalField.value = 0;
        return;
    }
    const params = new URLSearchParams({
        ajax: 'precio_paquete',
        id_paquete_armado: idPaqueteArmado,
        mano_obra: manoObra,
        traslado: traslado,
        extras: extras
    });
    fetch(`?${params.toString()}`)
        .then(response => response.json())
        .then(data => {
            if (data.precio_total !== undefined) {
                precioTotalField.value = parseFloat(data.precio_total).toFixed(2);
            } else {
                precioTotalField.value = 0;
                mostrarMensaje('Error en el cálculo del precio', 'error');
            }
        })
        .catch(error => {
            mostrarMensaje('Error al calcular el precio total', 'error');
        });
}

// ============ VALIDACIONES Y EVENTOS ===============
document.addEventListener('DOMContentLoaded', function() {
    // Validación Paquete Armado
    const formPA = document.getElementById('modalPAForm');
    if (formPA) {
        formPA.addEventListener('submit', function(e) {
            const idPaquete = document.getElementById('modalPAIdPaquete').value;
            if (!idPaquete) {
                e.preventDefault();
                mostrarMensaje('Debes seleccionar un paquete base', 'error');
                return false;
            }
            const cantidadCamaras = document.querySelector('input[name="cantidad_camaras"]:checked');
            if (!cantidadCamaras) {
                e.preventDefault();
                mostrarMensaje('Debes seleccionar la cantidad de cámaras', 'error');
                return false;
            }
        });
    }
    // Validación Cotización
const formCO = document.getElementById('modalCOForm');
if (formCO) {
    formCO.addEventListener('submit', function(e) {
        const id = document.getElementById('modalCOId').value.trim();
        const idPaqueteArmado = document.getElementById('modalCOIdPaqueteArmado').value;
        const manoObra = document.getElementById('modalCOManoObra').value;
        const traslado = document.getElementById('modalCOTraslado').value;
        const extras = document.getElementById('modalCOExtras').value;
        if (!id) { e.preventDefault(); mostrarMensaje('El ID de cotización es obligatorio', 'error'); return false; }
        if (!idPaqueteArmado) { e.preventDefault(); mostrarMensaje('Debes seleccionar un paquete armado', 'error'); return false; }
        if (!manoObra || parseFloat(manoObra) < 0) { e.preventDefault(); mostrarMensaje('La mano de obra debe ser un valor válido', 'error'); return false; }
        if (!traslado || parseFloat(traslado) < 0) { e.preventDefault(); mostrarMensaje('El traslado debe ser un valor válido', 'error'); return false; }
        try { JSON.parse(extras); }
        catch (error) { e.preventDefault(); mostrarMensaje('El formato de extras no es un JSON válido', 'error'); return false; }
    });
}

    // Auto-cerrar mensajes
    document.querySelectorAll('.msg-toast.active').forEach(msgToast => {
        setTimeout(() => { msgToast.remove(); }, 5000);
    });
    // Eventos de cálculo de precio
    ['modalCOManoObra', 'modalCOTraslado', 'modalCOExtras', 'modalCOIdPaqueteArmado'].forEach(id => {
        const campo = document.getElementById(id);
        if (campo) {
            campo.addEventListener('input', calcularPrecioTotal);
            campo.addEventListener('change', calcularPrecioTotal);
        }
    });
    // Inicialización materiales automáticos
    setTimeout(actualizarInfoMateriales, 120);
    // Radio buttons: info materiales
    document.querySelectorAll('input[name="cantidad_camaras"]').forEach(radio => {
        radio.addEventListener('change', actualizarInfoMateriales);
    });
});

// Cerrar modales con ESC y click fondo
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        if (document.getElementById('modalPABg').classList.contains('active')) cerrarModalPA();
        if (document.getElementById('modalCOBg').classList.contains('active')) cerrarModalCO();
    }
});
document.addEventListener('click', function(e) {
    if (e.target === document.getElementById('modalPABg')) cerrarModalPA();
    if (e.target === document.getElementById('modalCOBg')) cerrarModalCO();
});

// ========== INFO DE MATERIALES AUTOMÁTICOS Y PRECIOS ==========
function mostrarInfoMateriales(cantidadCamaras) {
    // Los nombres DEBEN coincidir con los de tipos_material (en mayúsculas)
    const materialesBase = {
        'RJ45': 6,
        'TAQUETES': 6,
        'PIJAS': 6,
        'CAJA ESTANCA': 1,
        'CABLE UTP': 25,
        'GRAPAS': 50,
        'CINTA DE AISLAR': 1,
        'CINCHOS': 10
    };
    let precios = window.PRECIOS_MATERIALES || {};
    let infoHTML = '<div style="background: #233a2f; color: #b29a5b; padding: 10px; border-radius: 8px; margin-top: 12px; font-size: 0.99rem;"><strong>Materiales automáticos:</strong><br>';
    let totalMateriales = 0;
    for (const [material, cantidad] of Object.entries(materialesBase)) {
        let precioU = precios[material] || 0;
        let subtotal = precioU * cantidad * cantidadCamaras;
        totalMateriales += subtotal;
        infoHTML += `• ${material}: <b>${cantidad * cantidadCamaras}</b> unidades @ $${precioU.toFixed(2)} c/u = <b>$${subtotal.toFixed(2)}</b><br>`;
    }
    infoHTML += `<hr style="border:1px solid #b29a5b; margin:6px 0;">
      <span style="color:#fff;">Total materiales: <b style="color:#8e9b67;" id="totalMaterialesSpan">$${totalMateriales.toFixed(2)}</b></span>
    </div>`;
    let hiddenTotal = document.getElementById('precioTotalMateriales');
    if (hiddenTotal) hiddenTotal.value = totalMateriales;
    return infoHTML;
}


function actualizarInfoMateriales() {
    const cantidadSeleccionada = document.querySelector('input[name="cantidad_camaras"]:checked');
    let containerInfo = document.getElementById('info-materiales');
    if (!containerInfo) {
        containerInfo = document.createElement('div');
        containerInfo.id = 'info-materiales';
        const radios = document.querySelector('input[name="cantidad_camaras"]:last-of-type').parentNode;
        radios.parentNode.insertBefore(containerInfo, radios.nextSibling);
    }
    if (cantidadSeleccionada && containerInfo) {
        containerInfo.innerHTML = mostrarInfoMateriales(parseInt(cantidadSeleccionada.value));
    }
}
let extras = [];

function agregarExtra() {
    const nombre = document.getElementById('extra-nombre').value.trim();
    const precio = parseFloat(document.getElementById('extra-precio').value);
    if (!nombre) {
        alert("Debes poner el nombre del extra");
        return;
    }
    if (isNaN(precio) || precio <= 0) {
        alert("Precio inválido");
        return;
    }
    extras.push({ nombre, precio });
    document.getElementById('extra-nombre').value = "";
    document.getElementById('extra-precio').value = "";
    renderizarExtras();
    actualizarHiddenExtras();
}

function eliminarExtra(idx) {
    extras.splice(idx, 1);
    renderizarExtras();
    actualizarHiddenExtras();
}

function renderizarExtras() {
    const lista = document.getElementById('extras-lista');
    if (!extras.length) {
        lista.innerHTML = "<small style='color:#999'>No hay extras agregados</small>";
        return;
    }
    let html = `<table class="extras-lista-table"><thead>
        <tr><th>Nombre</th><th>Precio</th><th></th></tr></thead><tbody>`;
    extras.forEach((extra, idx) => {
        html += `<tr>
            <td>${extra.nombre}</td>
            <td class="precio">$${extra.precio.toFixed(2)}</td>
            <td><button type="button" class="btn-del-extra" onclick="eliminarExtra(${idx})">Eliminar</button></td>
        </tr>`;
    });
    html += "</tbody></table>";
    lista.innerHTML = html;
}

function actualizarHiddenExtras() {
    // Guarda el array como JSON en el campo oculto para el backend
    document.getElementById('modalCOExtras').value = JSON.stringify(extras);
    // También podrías llamar a calcularPrecioTotal aquí si quieres recalcular al vuelo
    if (typeof calcularPrecioTotal === "function") calcularPrecioTotal();
}

// Si abres modal para editar, precarga los extras:
function cargarExtrasDesdeCampo() {
    try {
        const extrasJSON = document.getElementById('modalCOExtras').value || "[]";
        extras = JSON.parse(extrasJSON);
        if (!Array.isArray(extras)) extras = [];
    } catch {
        extras = [];
    }
    renderizarExtras();
}

console.log('✅ JavaScript para paquetes armados y cotizaciones CARGADO OK');
