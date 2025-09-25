function abrirModalMaterial(
    id = 0,
    tipo = "",
    marca = "",
    unidad = "",
    precio = "",
    precio_unit = "",
    cantidad = "",
    cantidad_minima = ""
) {
    document.getElementById('modalMaterialBg').classList.add('active');
    document.getElementById('modalMaterialAccion').value = id ? "editar" : "agregar";
    document.getElementById('modalMaterialTitle').innerText = id ? "Editar Material" : "Agregar Material";
    document.getElementById('modalMaterialId').value = id || 0;
    document.getElementById('modalTipoMaterial').value = tipo || "";
    document.getElementById('modalMarca').value = marca || "";
    document.getElementById('modalUnidad').value = unidad || "";
    document.getElementById('modalPrecio').value = precio || "";
    document.getElementById('modalPrecioUnitario').value = precio_unit || "";
    document.getElementById('modalCantidad').value = cantidad || "";
    document.getElementById('modalCantidadMinima').value = cantidad_minima || "";
    setTimeout(() => document.getElementById('modalTipoMaterial').focus(), 150);
}
function cerrarModalMaterial() {
    document.getElementById('modalMaterialBg').classList.remove('active');
    document.getElementById('modalMaterialForm').reset();
}
function eliminarMaterial(id) {
    if (confirm("¿Seguro que deseas eliminar este material?")) {
        let form = document.createElement('form');
        form.method = "POST";
        form.style.display = "none";
        let fields = {
            "accion": "eliminar",
            "id": id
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
document.getElementById('modalMaterialBg').addEventListener('click', function(e){
    if (e.target === this) cerrarModalMaterial();
});
