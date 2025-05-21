// Cargar la configuración actual
fetch('../controllers/ConfiguracionSistemaController.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'accion=obtener'
})
    .then(res => res.json())
    .then(data => {
        for (const campo in data) {
            const input = document.querySelector(`[name="${campo}"]`);
            if (input) {
                // Manejo especial para selects
                if (input.tagName === 'SELECT') {
                    input.value = data[campo];
                } else if (input.type !== 'file') { // No establecer valor para inputs de tipo file
                    input.value = data[campo];
                  
                }
            }
        }
    })
    .catch(error => {
        console.error("Error al cargar la configuración:", error);
    });

// Manejar el envío del formulario
document.getElementById("formConfiguracionSistema").addEventListener("submit", function (e) {
    e.preventDefault();

    // Usar FormData para manejar correctamente archivos
    const formData = new FormData(this);
    formData.append("accion", "actualizar");
    formData.append("usuario_ultima_modificacion", 1); // Usa la variable de sesión en producción

    fetch('../controllers/ConfiguracionSistemaController.php', {
        method: 'POST',
        body: formData // Enviar FormData directamente para manejar archivos
    })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                alert("Configuración actualizada correctamente.");
                // Opcional: recargar la página para mostrar los cambios
                 window.location.reload();
            } else {
                alert("Error al actualizar: " + (res.message || "Error desconocido"));
            }
        })
        .catch(error => {
            console.error("Error en la petición:", error);
            alert("Error de conexión. Por favor, intente nuevamente.");
        });
});

