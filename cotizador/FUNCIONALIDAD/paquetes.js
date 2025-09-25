// Modal de agregar/editar paquete unificado
function abrirModalPaquete(id = 0) {
    document.getElementById('modalPaqueteBg').classList.add('active');
    
    if (id === 0) {
        // Modo agregar
        document.getElementById('modalPaqueteAccion').value = "agregar";
        document.getElementById('modalPaqueteTitle').innerText = "Agregar Paquete";
        document.getElementById('modalPaqueteId').value = 0;
        document.getElementById('modalNombrePaquete').value = "";
        
        // Limpiar todas las cantidades
        limpiarCantidades();
        
    } else {
        // Modo editar
        document.getElementById('modalPaqueteAccion').value = "editar";
        document.getElementById('modalPaqueteTitle').innerText = "Editar Paquete";
        document.getElementById('modalPaqueteId').value = id;
        
        // Buscar el paquete en la página para obtener el nombre
        const paqueteRow = document.querySelector(`button[onclick*="eliminarPaquete(${id})"]`).closest('.cat-row');
        const nombrePaquete = paqueteRow.querySelector('b').textContent;
        document.getElementById('modalNombrePaquete').value = nombrePaquete;
        
        // Cargar componentes existentes si están disponibles
        if (componentesData && componentesData[id]) {
            cargarComponentesExistentes(id);
        } else {
            limpiarCantidades();
        }
    }
    
    // Calcular precio inicial
    calcularPrecioTotal();
    
    setTimeout(() => document.getElementById('modalNombrePaquete').focus(), 150);
}

function cerrarModalPaquete() {
    document.getElementById('modalPaqueteBg').classList.remove('active');
    document.getElementById('modalPaqueteForm').reset();
    limpiarCantidades();
    calcularPrecioTotal();
}

function limpiarCantidades() {
    // Limpiar cámaras
    document.querySelectorAll('input[name^="camara["]').forEach(input => {
        input.value = 0;
    });
    
    // Limpiar accesorios
    document.querySelectorAll('input[name^="accesorio["]').forEach(input => {
        input.value = 0;
    });
}

function cargarComponentesExistentes(idPaquete) {
    const componentes = componentesData[idPaquete];
    
    if (!componentes) return;
    
    // Limpiar primero
    limpiarCantidades();
    
    // Cargar cámaras
    if (componentes.camaras) {
        Object.entries(componentes.camaras).forEach(([idCamara, cantidad]) => {
            const input = document.getElementById(`camara${idCamara}`);
            if (input) {
                input.value = cantidad;
            }
        });
    }
    
    // Cargar accesorios
    if (componentes.accesorios) {
        Object.entries(componentes.accesorios).forEach(([idAccesorio, cantidad]) => {
            const input = document.getElementById(`accesorio${idAccesorio}`);
            if (input) {
                input.value = cantidad;
            }
        });
    }
}

function calcularPrecioTotal() {
    let total = 0;
    
    // Calcular precio de cámaras
    document.querySelectorAll('input[data-tipo="camara"]').forEach(input => {
        const cantidad = parseInt(input.value) || 0;
        const precio = parseFloat(input.dataset.precio) || 0;
        total += cantidad * precio;
    });
    
    // Calcular precio de accesorios
    document.querySelectorAll('input[data-tipo="accesorio"]').forEach(input => {
        const cantidad = parseInt(input.value) || 0;
        const precio = parseFloat(input.dataset.precio) || 0;
        total += cantidad * precio;
    });
    
    // Actualizar la visualización
    document.getElementById('precioTotalCalculado').textContent = total.toFixed(2);
    
    // Actualizar el input hidden que se enviará al servidor
    document.getElementById('modalPrecioTotal').value = total.toFixed(2);
}

// Eliminar paquete
function eliminarPaquete(id) {
    if (confirm("¿Seguro que deseas eliminar este paquete? También se eliminarán todos sus componentes.")) {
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

// Event listener para cerrar modal al hacer clic en el fondo
document.getElementById('modalPaqueteBg').addEventListener('click', function(e) {
    if (e.target === this) {
        cerrarModalPaquete();
    }
});

// Validación adicional antes de enviar el formulario
document.getElementById('modalPaqueteForm').addEventListener('submit', function(e) {
    const nombre = document.getElementById('modalNombrePaquete').value.trim();
    
    if (!nombre) {
        e.preventDefault();
        alert('Por favor ingresa un nombre para el paquete.');
        return false;
    }
    
    // Verificar que al menos tenga un componente seleccionado
    let tieneComponentes = false;
    
    document.querySelectorAll('input[data-tipo]').forEach(input => {
        if (parseInt(input.value) > 0) {
            tieneComponentes = true;
        }
    });
    
    if (!tieneComponentes) {
        const confirmSinComponentes = confirm('El paquete no tiene componentes seleccionados. ¿Deseas continuar?');
        if (!confirmSinComponentes) {
            e.preventDefault();
            return false;
        }
    }
    
    // Asegurarse de que el precio esté calculado
    calcularPrecioTotal();
});

// Calcular precio al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    calcularPrecioTotal();
});