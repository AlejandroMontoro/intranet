/**
 * Configuración del Sistema - JavaScript
 * Maneja la carga y guardado de configuraciones del sistema
 */

// Protección contra carga múltiple del script usando IIFE
(function() {
    'use strict';

// Función para cargar la configuración actual
function cargarConfiguracion() {
    fetch(window.BASE_URL + 'controllers/ConfiguracionSistemaController.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'accion=obtener',
        credentials: 'include'
    })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(response => {
            if (response.success && response.data) {
                const data = response.data;
                
                for (const campo in data) {
                    const input = document.querySelector(`[name="${campo}"]`);
                    
                    if (input) {
                        // Manejo especial para checkboxes
                        if (input.type === 'checkbox') {
                            input.checked = data[campo] == '1' || data[campo] === true;
                        }
                        // Manejo especial para selects
                        else if (input.tagName === 'SELECT') {
                            input.value = data[campo];
                        } 
                        // Para otros tipos de input (excepto archivos)
                        else if (input.type !== 'file') {
                            input.value = data[campo];
                        }
                    }
                }
                
                // Guardar el estado inicial del modo mantenimiento después de cargar los datos
                if (typeof guardarEstadoInicialMantenimiento === 'function') {
                    guardarEstadoInicialMantenimiento();
                }
                
                // Inicializar eventos del modo mantenimiento después de cargar los datos
                if (typeof inicializarEventosMantenimiento === 'function') {
                    inicializarEventosMantenimiento();
                }
            } else {
                console.error('Error en la respuesta:', response.message || 'Respuesta inválida');
            }
        })
        .catch(error => {
            console.error("Error al cargar la configuración:", error);
            if (error.message.includes('JSON')) {
                console.error('Error en la respuesta del servidor');
            }
        });
}

// Cargar la configuración al inicializar la página
cargarConfiguracion();

// Manejar el envío del formulario
document.getElementById("formConfiguracionSistema").addEventListener("submit", function (e) {
    e.preventDefault();

    // Usar FormData para manejar correctamente archivos
    const formData = new FormData(this);
    formData.append("accion", "actualizar");

    fetch(window.BASE_URL + 'controllers/ConfiguracionSistemaController.php', {
        method: 'POST',
        body: formData // Enviar FormData directamente para manejar archivos
    })
        .then(response => {
            // Verificar si la respuesta es exitosa
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                ModalHandler.success("Configuración actualizada correctamente.", function () {
                    // Cerrar el modal si existe
                    const modal = document.querySelector('.modal.show');
                    if (modal) {
                        const modalInstance = bootstrap.Modal.getInstance(modal);
                        if (modalInstance) {
                            modalInstance.hide();
                        }
                    }
                    // Recargar solo los datos de configuración sin recargar toda la página
                    cargarConfiguracion();
                });
            } else {
                ModalHandler.error("Error al actualizar: " + (data.message || "Error desconocido"));
            }
        })
        .catch(error => {
            console.error("Error completo:", error);
            
            // Si el error contiene información sobre JSON, mostrar un mensaje más específico
            if (error.message.includes('JSON')) {
                ModalHandler.error("Error en la respuesta del servidor. Revise la consola para más detalles.");
            } else {
                ModalHandler.error("Error de conexión: " + error.message);
            }
        });
});

// Manejar el mensaje informativo del modo mantenimiento
let estadoInicialMantenimiento = false;

// Función para guardar el estado inicial del modo mantenimiento
function guardarEstadoInicialMantenimiento() {
    const checkboxMantenimiento = document.getElementById('modo_mantenimiento');
    if (checkboxMantenimiento) {
        estadoInicialMantenimiento = checkboxMantenimiento.checked;
    }
}

// Función para manejar el mensaje del modo mantenimiento
function manejarMensajeMantenimiento() {
    const checkboxMantenimiento = document.getElementById('modo_mantenimiento');
    const mensajeRecordatorio = document.getElementById('mensaje-recordatorio-mantenimiento');
    
    if (checkboxMantenimiento && mensajeRecordatorio) {
        // Solo mostrar el mensaje si el estado cambió del inicial
        if (checkboxMantenimiento.checked !== estadoInicialMantenimiento) {
            mensajeRecordatorio.style.display = 'block';
            mensajeRecordatorio.classList.add('show');
        } else {
            // Si vuelve al estado inicial, ocultar mensaje
            mensajeRecordatorio.style.display = 'none';
            mensajeRecordatorio.classList.remove('show');
        }
    }
}

// Función para inicializar eventos del modo mantenimiento
function inicializarEventosMantenimiento() {
    const checkboxMantenimiento = document.getElementById('modo_mantenimiento');
    const mensajeRecordatorio = document.getElementById('mensaje-recordatorio-mantenimiento');
    
    if (checkboxMantenimiento && mensajeRecordatorio) {
        // Remover cualquier evento previo para evitar duplicados
        checkboxMantenimiento.removeEventListener('change', manejarMensajeMantenimiento);
        // Agregar evento de cambio al checkbox
        checkboxMantenimiento.addEventListener('change', manejarMensajeMantenimiento);
        
        console.log('Evento del checkbox de mantenimiento inicializado correctamente');
    } else {
        console.error('No se encontraron los elementos del modo mantenimiento');
    }
    
    // Ocultar el mensaje después de guardar exitosamente
    const formConfiguracion = document.getElementById("formConfiguracionSistema");
    if (formConfiguracion) {
        formConfiguracion.addEventListener('submit', function() {
            // Ocultar mensaje al enviar el formulario
            if (mensajeRecordatorio) {
                mensajeRecordatorio.style.display = 'none';
                mensajeRecordatorio.classList.remove('show');
            }
        });
    }
}

// Inicializar cuando el DOM esté listo
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', inicializarEventosMantenimiento);
} else {
    // El DOM ya está listo
    inicializarEventosMantenimiento();
}

})(); // Fin de la IIFE

