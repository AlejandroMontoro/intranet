/**
 * Configuración del Sistema - JavaScript
 * Maneja la carga y guardado de configuraciones del sistema
 */

// Protección contra carga múltiple del script usando IIFE
(function() {
    'use strict';

    // Normalizar BASE_URL para asegurar barra final y evitar rutas incorrectas
    if (typeof window !== 'undefined') {
        var __baseRaw = window.BASE_URL || '/';
        window.BASE_URL = __baseRaw.endsWith('/') ? __baseRaw : (__baseRaw + '/');
    }

// Función para cargar la configuración actual
function cargarConfiguracion() {
    fetch(window.BASE_URL + 'controllers/ConfiguracionSistemaController.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'accion=obtener',
        credentials: 'include'
    })
        .then(async response => {
            // Intentar leer JSON aún cuando la respuesta no sea OK
            let data = null;
            try { data = await response.json(); } catch(e) {}
            if (!response.ok) {
                const msg = (data && data.message) ? data.message : `Error ${response.status}`;
                throw new Error(msg);
            }
            return data;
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
                            if (input.id === 'topbar_theme') {
                                // Asegurar que el sidebar respete el tema cargado desde BD
                                updateSidebarThemePreview(input.value);
                                applySidebarTheme(input.value);
                            }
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
                if (typeof manejarMensajeMantenimiento === 'function') {
                    manejarMensajeMantenimiento();
                }
                // Guardar estado inicial del tema y preparar eventos del recordatorio
                if (typeof guardarEstadoInicialTheme === 'function') {
                    guardarEstadoInicialTheme();
                }
                if (typeof inicializarEventosTheme === 'function') {
                    inicializarEventosTheme();
                }
                // Asegurar que el mensaje de recordatorio refleje el estado actual
                if (typeof manejarMensajeTheme === 'function') {
                    manejarMensajeTheme();
                }
            } else {
                console.error('Error en la respuesta:', response.message || 'Respuesta inválida');
            }
        })
        .catch(error => {
            console.error("Error al cargar la configuración:", error);
            // Mostrar mensaje claro en consola; evitar modal intrusivo en carga inicial
            console.error('Detalle:', error.message || 'Error desconocido al obtener configuración');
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
        .then(async response => {
            // Leer JSON siempre para capturar mensaje del servidor
            let data = null;
            try { data = await response.json(); } catch(e) {}
            if (!response.ok) {
                const msg = (data && data.message) ? data.message : `Error ${response.status}`;
                throw new Error(msg);
            }
            return data;
        })
        .then(data => {
            if (data.success) {
                ModalHandler.success("Configuración actualizada correctamente.", function () {
                    // Actualizar vista previa y aplicar tema sin recargar
                    const select = document.getElementById('topbar_theme');
                    if (select) {
                        updateSidebarThemePreview(select.value);
                        applySidebarTheme(select.value);
                        // Actualizar estado inicial y mensaje del recordatorio tras guardar
                        if (typeof guardarEstadoInicialTheme === 'function') {
                            guardarEstadoInicialTheme();
                        }
                        if (typeof manejarMensajeTheme === 'function') {
                            manejarMensajeTheme();
                        }
                    }
                    // Recargar los datos del formulario para reflejar cambios guardados
                    cargarConfiguracion();
                });
            } else {
                ModalHandler.error("Error al actualizar: " + (data.message || "Error desconocido"));
            }
        })
        .catch(error => {
            console.error("Error completo:", error);
            // Mostrar el mensaje que proviene del servidor si está disponible
            ModalHandler.error("Error al actualizar: " + (error.message || "Error desconocido"));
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
    const cambioEstado = checkboxMantenimiento ? (checkboxMantenimiento.checked !== estadoInicialMantenimiento) : false;

    // Usar Toast si está disponible, fallback al mensaje inline
    const toastEl = document.getElementById('maintenance-change-toast');
    const toast = (toastEl && typeof bootstrap !== 'undefined' && bootstrap.Toast)
        ? bootstrap.Toast.getOrCreateInstance(toastEl, { autohide: true, delay: 5000 })
        : null;

    if (toast) {
        if (cambioEstado) toast.show(); else toast.hide();
    }
}

// Función para inicializar eventos del modo mantenimiento
function inicializarEventosMantenimiento() {
    const checkboxMantenimiento = document.getElementById('modo_mantenimiento');
    
    if (checkboxMantenimiento) {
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
            // Ocultar toast si existe
            const toastEl = document.getElementById('maintenance-change-toast');
            if (toastEl && typeof bootstrap !== 'undefined' && bootstrap.Toast) {
                try { bootstrap.Toast.getOrCreateInstance(toastEl).hide(); } catch (e) {}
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

// =============================
// Recordatorio de guardado: Tema del sidebar
// =============================
let estadoInicialTheme = null;

// Guardar el estado inicial del tema seleccionado
function guardarEstadoInicialTheme() {
    const select = document.getElementById('topbar_theme');
    if (select) {
        estadoInicialTheme = select.value;
    }
}

// Obtener/crear instancia de Bootstrap Toast para el tema
function getThemeToast() {
    const toastEl = document.getElementById('theme-change-toast');
    if (!toastEl || typeof bootstrap === 'undefined' || !bootstrap.Toast) return null;
    try {
        return bootstrap.Toast.getOrCreateInstance(toastEl, { autohide: true, delay: 5000 });
    } catch (e) {
        console.warn('No se pudo crear la instancia de Toast:', e);
        return null;
    }
}

// Mostrar/ocultar aviso con Toast al cambiar el tema
function manejarMensajeTheme() {
    const select = document.getElementById('topbar_theme');
    const toast = getThemeToast();
    const mensajeFallback = document.getElementById('mensaje-recordatorio-theme');
    if (!select) return;
    const hayCambio = estadoInicialTheme !== null && select.value !== estadoInicialTheme;
    if (toast) {
        if (hayCambio) toast.show(); else toast.hide();
    } else if (mensajeFallback) {
        // Fallback a alert inline si no hay Bootstrap Toast
        if (hayCambio) {
            mensajeFallback.classList.remove('d-none');
            mensajeFallback.classList.add('show');
        } else {
            mensajeFallback.classList.add('d-none');
            mensajeFallback.classList.remove('show');
        }
    }
}

// Inicializar eventos del tema (ocultar mensaje al enviar)
function inicializarEventosTheme() {
    const formConfiguracion = document.getElementById('formConfiguracionSistema');
    if (formConfiguracion) {
        formConfiguracion.removeEventListener('submit', formConfiguracion.__hideThemeMsgHandler || (()=>{}));
        const hideHandler = function() {
            const toast = getThemeToast();
            if (toast) toast.hide();
            const mensajeFallback = document.getElementById('mensaje-recordatorio-theme');
            if (mensajeFallback) {
                mensajeFallback.classList.add('d-none');
                mensajeFallback.classList.remove('show');
            }
        };
        formConfiguracion.addEventListener('submit', hideHandler);
        formConfiguracion.__hideThemeMsgHandler = hideHandler;
    }
}

// Vista previa de color del menú lateral
function updateSidebarThemePreview(theme) {
    try {
        const swatch = document.getElementById('sidebarThemePreview');
        if (!swatch) return;
        const map = {
            'default': '#2e69f8',
            'dark': '#343a40',
            'primary': '#0d6efd',
            'indigo': '#6610f2',
            'success': '#198754',
            'navy': '#0b3d91',
            'secondary': '#6c757d',
            'danger': '#dc3545',
            'orange': '#ff7b54'
        };
        const color = map[String(theme).toLowerCase()] || map['default'];
        swatch.style.backgroundColor = color;
    } catch(err) { console.warn('No se pudo actualizar la vista previa del tema:', err); }
}

// Aplicar tema en vivo al menú lateral
function applySidebarTheme(theme) {
    try {
        const sidebar = document.getElementById('sidebar');
        if (!sidebar) return;
        const prefix = 'sidebar--';
        const currentClasses = Array.from(sidebar.classList);
        currentClasses.forEach(cls => { if (cls.startsWith(prefix)) sidebar.classList.remove(cls); });
        const normalized = String(theme).toLowerCase();
        sidebar.classList.add(prefix + normalized);
    } catch(err) { console.warn('No se pudo aplicar el tema al sidebar:', err); }
}

// Vincular cambio de select para actualizar vista previa (sin depender de DOMContentLoaded)
(function bindThemeSelect() {
    const select = document.getElementById('topbar_theme');
    if (!select) return;
    // Evitar múltiples listeners en recargas dinámicas
    select.removeEventListener('change', select.__themeChangeHandler || (()=>{}));
    const handler = function() {
        updateSidebarThemePreview(this.value);
        applySidebarTheme(this.value);
        // Mostrar/ocultar el mensaje de recordatorio según el cambio
        if (typeof manejarMensajeTheme === 'function') {
            manejarMensajeTheme();
        }
    };
    select.addEventListener('change', handler);
    select.__themeChangeHandler = handler;
    // No aplicar tema en la inicialización aquí.
    // El tema se aplicará tras cargar configuración desde BD (cargarConfiguracion()).
})();

})(); // Fin de la IIFE

