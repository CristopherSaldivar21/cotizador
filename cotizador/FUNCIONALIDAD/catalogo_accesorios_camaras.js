// --- ABRIR MODAL ---
function abrirModal(
    tabla,
    id = 0,
    nombre = "",
    cantidad = "",
    precioAcc = "",
    marca = "",
    resolucion = "",
    tipo = "BULLET",
    vision = "COLOR",
    precioCam = ""
) {
    document.getElementById('modalBg').classList.add('active');
    document.getElementById('modalTabla').value = tabla;
    document.getElementById('modalId').value = id || 0;

    // Oculta todos los campos
    document.getElementById('modalCamposAccesorios').style.display = "none";
    document.getElementById('modalCamposCamaras').style.display = "none";

    // Desactiva required de todos los campos antes de mostrar
    document.getElementById('modalNombre').required = false;
    document.getElementById('modalCantidad').required = false;
    document.getElementById('modalPrecioAcc').required = false;
    document.getElementById('modalMarca').required = false;
    document.getElementById('modalResolucion').required = false;
    document.getElementById('modalTipo').required = false;
    document.getElementById('modalVision').required = false;
    document.getElementById('modalPrecio').required = false;

if (tabla === "accesorios") {
    document.getElementById('modalTitle').innerText = id ? "Editar Accesorio" : "Agregar Accesorio";
    document.getElementById('modalAccion').value = id ? "editar" : "agregar";
    document.getElementById('modalCamposAccesorios').style.display = "block";
    document.getElementById('modalNombre').value = nombre || "";
    document.getElementById('modalCantidad').value = cantidad || 1;
    document.getElementById('modalPrecioAcc').value = precioAcc || 0; // <--- Cambiado!
    document.getElementById('modalNombre').required = true;
    document.getElementById('modalCantidad').required = true;
    document.getElementById('modalPrecioAcc').required = true; // <--- Cambiado!
    setTimeout(() => document.getElementById('modalNombre').focus(), 150);
}

    if (tabla === "camaras") {
        document.getElementById('modalTitle').innerText = id ? "Editar Cámara" : "Agregar Cámara";
        document.getElementById('modalAccion').value = id ? "editar" : "agregar";
        document.getElementById('modalCamposCamaras').style.display = "block";
        document.getElementById('modalMarca').value = marca || "";
        document.getElementById('modalResolucion').value = resolucion || "";
        document.getElementById('modalTipo').value = tipo || "BULLET";
        document.getElementById('modalVision').value = vision || "COLOR";
        document.getElementById('modalPrecio').value = precioCam || "";
        document.getElementById('modalMarca').required = true;
        document.getElementById('modalResolucion').required = true;
        document.getElementById('modalTipo').required = true;
        document.getElementById('modalVision').required = true;
        document.getElementById('modalPrecio').required = true;
        setTimeout(() => document.getElementById('modalMarca').focus(), 150);
    }
}

// --- CERRAR MODAL ---
function cerrarModal() {
    document.getElementById('modalBg').classList.remove('active');
    document.getElementById('modalForm').reset();
    document.getElementById('modalCamposAccesorios').style.display = "none";
    document.getElementById('modalCamposCamaras').style.display = "none";
}


// --- ELIMINAR REGISTRO ---
function eliminar(tabla, id) {
    if (confirm("¿Seguro que deseas eliminar este registro?")) {
        let form = document.createElement('form');
        form.method = "POST";
        form.style.display = "none";
        let input1 = document.createElement('input');
        input1.type = "hidden"; input1.name = "tabla"; input1.value = tabla;
        let input2 = document.createElement('input');
        input2.type = "hidden"; input2.name = "accion"; input2.value = "eliminar";
        let input3 = document.createElement('input');
        input3.type = "hidden"; input3.name = "id"; input3.value = id;
        form.appendChild(input1); form.appendChild(input2); form.appendChild(input3);
        document.body.appendChild(form);
        form.submit();
    }
}

// --- CLIC FUERA DEL MODAL PARA CERRAR ---
document.getElementById('modalBg').addEventListener('click', function(e) {
    if (e.target === this) cerrarModal();
});
