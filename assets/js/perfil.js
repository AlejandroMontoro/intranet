/**
 * Script para gestión del perfil de usuario
 * Maneja edición de datos personales y cambio de contraseña
 */

// Normalizar BASE_URL para asegurar barra final y evitar rutas incorrectas
if (typeof window !== 'undefined') {
    var __baseRaw = window.BASE_URL || '/';
    window.BASE_URL = __baseRaw.endsWith('/') ? __baseRaw : (__baseRaw + '/');
}

// Protección contra múltiples inicializaciones
if (typeof window.perfilInitialized === 'undefined') {
    window.perfilInitialized = true;
    
    let modoEdicion = false;
    let datosOriginales = {};

    // Referencias a I18N removidas


/**
 * Habilita el modo de edición del perfil (solo email)
 */
function editarPerfil() {
    modoEdicion = !modoEdicion;
    
    const emailInput = document.getElementById('email');
    const btnEditar = document.getElementById('btnEditarPerfil');
    
    if (modoEdicion) {
        // Guardar datos originales
        datosOriginales = {
            email: emailInput.value
        };
        
        // Habilitar solo el campo email
        emailInput.removeAttribute('readonly');
        emailInput.classList.add('border-primary');
        emailInput.focus();
        
        // Mostrar acciones de edición en el encabezado
        const actions = document.getElementById('editActions');
        const badge = document.getElementById('editBadge');
        if (actions) actions.classList.remove('d-none');
        if (badge) badge.classList.remove('d-none');
        
        // Ocultar botón "Editar" mientras está activo el modo de edición
        // para evitar duplicar acciones de "Cancelar" en el encabezado
        btnEditar.classList.add('d-none');
    } else {
        // Cancelar edición
        cancelarEdicion();
    }

    // Log de depuración removido
}

/**
 * Guarda los cambios del perfil (solo email)
 */
function guardarPerfil() {
    // Limpiar errores previos
    limpiarErrores();
    
    const formData = new FormData();
    const email = document.getElementById('email').value.trim();

    // Validar email
    if (!email) {
      mostrarErrorCampo('email', 'El correo electrónico es requerido');
        return;
    }

    if (!validarEmail(email)) {
      mostrarErrorCampo('email', 'El formato del correo electrónico no es válido');
        return;
    }

    // Obtener nombres y apellidos actuales del DOM
    const nombresElement = document.querySelector('.col-md-6:first-child .form-control-plaintext');
    const apellidosElement = document.querySelector('.col-md-6:nth-child(2) .form-control-plaintext');
    
    const nombres = nombresElement ? nombresElement.textContent.trim() : '';
    const apellidos = apellidosElement ? apellidosElement.textContent.trim() : '';

    formData.append('accion', 'actualizar_perfil');
    formData.append('nombres', nombres);
    formData.append('apellidos', apellidos);
    formData.append('email', email);

    // Mostrar loading
    const btnGuardar = document.getElementById('btnGuardarPerfil');
    const textoOriginal = btnGuardar.innerHTML;
  const prog = 'Guardando...';
  btnGuardar.innerHTML = `<i class="spinner-border spinner-border-sm me-1"></i>${prog}`;
    btnGuardar.disabled = true;

    standardFetch(window.BASE_URL + 'controllers/PerfilController.php', {
        method: 'POST',
        body: formData
    })
    .then(data => {
        if (data.success) {
    mostrarMensaje('Correo electrónico actualizado correctamente', 'success');
            
            // Actualizar datos originales
            datosOriginales.email = email;
            
            // Cancelar edición después de que el modal se haya mostrado
            setTimeout(() => {
                // Remover cualquier foco antes de cancelar edición
                if (document.activeElement && document.activeElement !== document.body) {
                    document.activeElement.blur();
                    // Log de depuración removido
                }
                cancelarEdicion();
            }, 100);
        } else {
    mostrarMensaje((data && data.message) ? data.message : 'Error al actualizar el correo electrónico', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
    mostrarMensaje((error && error.message) ? ('Error: ' + error.message) : 'Error de red al procesar la solicitud', 'error');
    })
    .finally(() => {
        btnGuardar.innerHTML = textoOriginal;
        btnGuardar.disabled = false;
    });
}

/**
 * Cancela la edición y restaura los valores originales
 */
function cancelarEdicion() {
    // Log de depuración removido
    modoEdicion = false;

    // Restaurar datos originales solo del email
    const emailInput = document.getElementById('email');
    emailInput.value = datosOriginales.email;

    // Deshabilitar solo el campo email
    emailInput.setAttribute('readonly', true);
    emailInput.classList.remove('border-primary', 'is-invalid');

    // Ocultar acciones de edición del encabezado
    const actions = document.getElementById('editActions');
    const badge = document.getElementById('editBadge');
    if (actions) actions.classList.add('d-none');
    if (badge) badge.classList.add('d-none');
    
    // Restaurar botón principal
    const btnEditar = document.getElementById('btnEditarPerfil');
    btnEditar.innerHTML = '<i class="bi bi-pencil me-1"></i>Editar';
    btnEditar.className = 'btn btn-outline-primary btn-sm';
    btnEditar.disabled = false;
    // Volver a mostrar el botón "Editar" ocultado durante el modo de edición
    btnEditar.classList.remove('d-none');
    
    // Asegurar que el botón no tenga foco para evitar conflictos con modales
    if (btnEditar === document.activeElement) {
        btnEditar.blur();
        // Log de depuración removido
    }

    // Limpiar mensajes de error
    document.querySelectorAll('.invalid-feedback').forEach(msg => {
        msg.textContent = '';
    });
    document.querySelectorAll('.is-invalid').forEach(field => {
        field.classList.remove('is-invalid');
    });

    // Re-registrar event listeners después de modificar el DOM
    setTimeout(() => {
        registrarEventListenersPerfil();
        // Log de depuración removido
    }, 10);

    // Log de depuración removido
}

/**
 * Cambia la contraseña del usuario
 */
function cambiarPassword() {
    // Limpiar errores previos
    limpiarErrores();
    
    const passwordActual = document.getElementById('passwordActual').value;
    const passwordNueva = document.getElementById('passwordNueva').value;
    const passwordConfirmar = document.getElementById('passwordConfirmar').value;

    // Validaciones
    if (!passwordActual || !passwordNueva || !passwordConfirmar) {
  mostrarMensaje('Todos los campos de contraseña son requeridos', 'error');
        return;
    }

    if (passwordNueva !== passwordConfirmar) {
  mostrarMensaje('Las contraseñas nuevas no coinciden', 'error');
        return;
    }



    // Mostrar loading
    const btnCambiar = document.getElementById('btnCambiarPassword');
    const textoOriginal = btnCambiar.innerHTML;
    btnCambiar.innerHTML = '<i class="spinner-border spinner-border-sm me-1"></i>Cambiando...';
    btnCambiar.disabled = true;

    const formData = new FormData();
    formData.append('accion', 'cambiar_password');
    formData.append('password_actual', passwordActual);
    formData.append('password_nueva', passwordNueva);

    standardFetch(window.BASE_URL + 'controllers/PerfilController.php', {
        method: 'POST',
        body: formData
    })
    .then(data => {
        if (data.success) {
  mostrarMensaje('Contraseña actualizada correctamente', 'success');
            
            // Limpiar campos
            document.getElementById('passwordActual').value = '';
            document.getElementById('passwordNueva').value = '';
            document.getElementById('passwordConfirmar').value = '';
        } else {
  mostrarMensaje((data && data.message) ? data.message : 'Error al cambiar la contraseña', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
  mostrarMensaje((error && error.message) ? ('Error: ' + error.message) : 'Error de red', 'error');
    })
    .finally(() => {
        btnCambiar.innerHTML = textoOriginal;
        btnCambiar.disabled = false;
    });
}

/**
 * Ver historial de sesiones
 */
function verHistorialSesiones() {
  mostrarMensaje('Funcionalidad en desarrollo', 'info');
}

/**
 * Muestra un mensaje de error en un campo específico
 */


/**
 * Limpiar errores del formulario
 */


/**
 * Muestra mensajes usando modales estáticos (patrón oficial del sistema)
 * Reemplaza la función deprecated que usaba modales dinámicos
 */
function mostrarMensaje(mensaje, tipo = 'info') {
    
    let modalId, mensajeId;
    
    // Determinar qué modal usar según el tipo
    switch (tipo) {
        case 'success':
            modalId = 'modalExitoPerfil';
            mensajeId = 'mensajeExitoPerfil';
            break;
        case 'error':
            modalId = 'modalErrorPerfil';
            mensajeId = 'mensajeErrorPerfil';
            break;
        case 'warning':
            modalId = 'modalWarningPerfil';
            mensajeId = 'mensajeWarningPerfil';
            break;
        default:
            modalId = 'modalInfoPerfil';
            mensajeId = 'mensajeInfoPerfil';
            break;
    }
    
    // Log de depuración removido
    
    // Establecer el mensaje y mostrar el modal
    const mensajeElement = document.getElementById(mensajeId);
    const modalElement = document.getElementById(modalId);
    
    // Log de depuración removido
    
    if (mensajeElement && modalElement) {
        // Log de depuración removido
        // Configurar el mensaje
    mensajeElement.textContent = mensaje;
    
    // Crear instancia del modal con Bootstrap nativo
    const modal = new bootstrap.Modal(modalElement);
    modal.show();
    } else {
        // Si los modales estáticos no están disponibles, usar ModalHandler como respaldo
        console.error(`Modal ${modalId} o elemento ${mensajeId} no encontrado`);
        if (typeof ModalHandler !== 'undefined') {
            const tipoMetodo = (['success','error','warning','info'].includes(tipo)) ? tipo : 'info';
            ModalHandler[tipoMetodo](mensaje);
        }
    }
}

/**
 * Alternar visibilidad de contraseña
 */
function togglePassword(inputId, iconId) {
    const input = document.getElementById(inputId);
    // Permitir llamadas con un solo parámetro desde la vista
    let resolvedIconId = iconId;
    if (!resolvedIconId && inputId) {
        // Derivar ID del icono: ej. passwordActual -> iconPasswordActual
        resolvedIconId = 'icon' + inputId.charAt(0).toUpperCase() + inputId.slice(1);
    }
    const icon = resolvedIconId ? document.getElementById(resolvedIconId) : null;

    if (!input) return;

    if (input.type === 'password') {
        input.type = 'text';
        if (icon) icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        if (icon) icon.className = 'bi bi-eye';
    }
}

// Función para registrar event listeners (para carga dinámica)
function registrarEventListenersPerfil() {
    
    // Event listeners para los botones del perfil usando la función utilitaria
    const editarRegistrado = registrarEventListener('btnEditarPerfil', 'click', editarPerfil);
    registrarEventListener('btnGuardarPerfil', 'click', guardarPerfil);
    registrarEventListener('btnCancelarEdicion', 'click', cancelarEdicion);
    registrarEventListener('btnCambiarPassword', 'click', cambiarPassword);
    
    // Log de depuración removido
    
    // Agregar validación en tiempo real para el email
    const emailField = document.getElementById('email');
    if (emailField) {
        // Remover event listener existente
        emailField.removeEventListener('blur', validarEmailTiempoReal);
        // Agregar el event listener
        emailField.addEventListener('blur', validarEmailTiempoReal);
    }
    
    // Event listeners para mostrar/ocultar contraseñas
    // Nota: En esta vista los botones usan `onclick` inline con `togglePassword`,
    // por lo que no es necesario registrar listeners adicionales.

    // Recargar actividad reciente si el timeline existe
    const timelineEl = document.getElementById('actividadRecienteTimeline');
    if (timelineEl) {
        try {
            cargarActividadReciente();
            // Log de depuración removido
        } catch (e) {
            console.error('No se pudo recargar la actividad reciente:', e);
        }
    }
}

/**
 * Validar formato de email (función utilitaria)
 */
// Función separada para validar email en tiempo real
function validarEmailTiempoReal() {
    if (modoEdicion && this.value.trim()) {
        if (!validarEmail(this.value.trim())) {
  mostrarErrorCampo('email', 'El formato del correo electrónico no es válido');
        } else {
            // Limpiar error si el email es válido
            this.classList.remove('is-invalid');
            const errorDiv = this.parentNode.querySelector('.invalid-feedback');
            if (errorDiv) {
                errorDiv.textContent = '';
            }
        }
    }
}

// Eliminado handler redundante: se usa `togglePassword` directamente desde `onclick` en la vista.

// Inicialización cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    registrarEventListenersPerfil();

    // Cargar actividad reciente desde bitácora
    cargarActividadReciente();
});

// Ejecutar registrarEventListenersPerfil si estamos en la página de perfil
if (document.getElementById('btnEditarPerfil')) {
    registrarEventListenersPerfil();
}

// Ejecutar carga del timeline si el elemento existe (fallback si DOMContentLoaded ya ocurrió)
if (document.getElementById('actividadRecienteTimeline')) {
    try { cargarActividadReciente(); } catch(e) { console.error('Init actividad falló:', e); }
}

// Exposición global de funciones necesarias para onclick
window.togglePassword = togglePassword;
// Exponer funciones para ser utilizadas desde el cargador de vistas del menú
window.cargarActividadReciente = cargarActividadReciente;
window.registrarEventListenersPerfil = registrarEventListenersPerfil;

/**
 * Cargar actividad reciente del usuario desde el backend
 */
function cargarActividadReciente() {
    const timeline = document.getElementById('actividadRecienteTimeline');
    if (!timeline) return;

    // Mostrar estado de carga
    timeline.innerHTML = '<div class="text-muted small">Cargando actividad...</div>';

    const formData = new FormData();
    formData.append('accion', 'actividad_reciente');

    standardFetch(window.BASE_URL + 'controllers/PerfilController.php', {
        method: 'POST',
        body: formData
    })
    .then(resp => {
        if (!resp || !resp.success) {
            throw new Error(resp && resp.message ? resp.message : 'Error al obtener la actividad');
        }
        renderActividadReciente(resp.data || []);
    })
    .catch(err => {
        console.error('Error actividad reciente:', err);
        const errorMsg = 'Error al cargar la actividad';
        timeline.innerHTML = '<div class="text-danger small">' + errorMsg + '</div>';
    });
}

/**
 * Renderizar eventos en el timeline
 */
function renderActividadReciente(eventos) {
    const timeline = document.getElementById('actividadRecienteTimeline');
    if (!timeline) return;

    if (!Array.isArray(eventos) || eventos.length === 0) {
        const sinDatosMsg = 'No hay actividad reciente registrada';
        timeline.innerHTML = '<div class="text-muted small">' + sinDatosMsg + '</div>';
        return;
    }

    const html = eventos.map(e => {
        const markerClass = mapTipoToClass(e.tipo);
        const fecha = formatFecha(e.fecha);
        const titulo = sanitizeText(e.accion || 'Actividad');
        const descripcion = e.descripcion ? `<br><small class="text-muted">${sanitizeText(e.descripcion)}</small>` : '';
        return `
            <div class="timeline-item">
                <div class="timeline-marker ${markerClass}"></div>
                <div class="timeline-content">
                    <small class="mb-0 fw-semibold">${titulo}</small>
                    <br><small class="text-muted">${fecha}</small>
                    ${descripcion}
                </div>
            </div>
        `;
    }).join('');

    timeline.innerHTML = html;
}

/**
 * Mapear tipo visual a clase de Bootstrap
 */
function mapTipoToClass(tipo) {
    switch (tipo) {
        case 'success': return 'bg-success';
        case 'danger': return 'bg-danger';
        case 'warning': return 'bg-warning';
        case 'info': return 'bg-info';
        default: return 'bg-secondary';
    }
}

/**
 * Mostrar la fecha tal cual viene de la BD
 */
function formatFecha(fechaStr) {
    if (!fechaStr) return 'Fecha no disponible';
    return fechaStr;
}

/**
 * Sanitizar texto simple para evitar inyección en HTML
 */
function sanitizeText(txt) {
    return String(txt)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

} // Fin de la protección contra múltiples inicializaciones