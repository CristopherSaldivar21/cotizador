// FUNCIONALIDAD/catalogos_material_marca.js

function abrirModal(tabla, id = 0, nombre = "") {
    document.getElementById('modalBg').classList.add('active');
    document.getElementById('modalTabla').value = tabla;
    document.getElementById('modalNombre').value = nombre || "";
    document.getElementById('modalId').value = id || 0;
    if (id > 0) {
        document.getElementById('modalTitle').innerText = "Editar " + (tabla === 'marca' ? "Marca" : "Tipo de Material");
        document.getElementById('modalAccion').value = "editar";
        document.getElementById('modalBtnGuardar').innerText = "Actualizar";
    } else {
        document.getElementById('modalTitle').innerText = "Agregar " + (tabla === 'marca' ? "Marca" : "Tipo de Material");
        document.getElementById('modalAccion').value = "agregar";
        document.getElementById('modalBtnGuardar').innerText = "Guardar";
    }
    setTimeout(() => document.getElementById('modalNombre').focus(), 150);
}

function cerrarModal() {
    document.getElementById('modalBg').classList.remove('active');
    document.getElementById('modalForm').reset();
}

// Eliminar con confirmación
function eliminar(tabla, id) {
    if (confirm("¿Seguro que deseas eliminar este registro?")) {
        // Creamos un form y lo enviamos por POST
        let form = document.createElement('form');
        form.method = "POST";
        form.style.display = "none";
        let fields = {
            "tabla": tabla,
            "accion": "eliminar",
            "id": id,
            "nombre": ""
        };
        for (const key in fields) {
            let input = document.createElement('input');
            input.type = "hidden";
            input.name = key;
            input.value = fields[key];
            form.appendChild(input);
        }
        document.body.appendChild(form);
        form.submit();
    }
}

// Cerrar modal si se da click fuera
document.getElementById('modalBg').addEventListener('click', function(e){
    if (e.target === this) cerrarModal();
});
