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
        
        // Mostrar botones de edición
        document.getElementById('botonesEdicion').classList.remove('d-none');
        
        // Cambiar texto del botón principal
        btnEditar.innerHTML = '<i class="bi bi-x-lg me-1"></i>Cancelar';
        btnEditar.className = 'btn btn-outline-secondary btn-sm';
    } else {
        // Cancelar edición
        cancelarEdicion();
    }

    console.log('Modo edición:', modoEdicion ? 'activado' : 'desactivado');
}

/**
 * Guarda los cambios del perfil (solo email)
 */
function guardarPerfil() {
    console.log('guardarPerfil() ejecutándose...');
    // Limpiar errores previos
    limpiarErrores();
    
    const formData = new FormData();
    const email = document.getElementById('email').value.trim();

    // Validar email
    if (!email) {
      mostrarErrorCampo('email', MESSAGES.perfil.email.required);
        return;
    }

    if (!validarEmail(email)) {
      mostrarErrorCampo('email', MESSAGES.perfil.email.invalid);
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
  const prog = (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.progresoGuardando) || 'Guardando...';
  btnGuardar.innerHTML = `<i class="spinner-border spinner-border-sm me-1"></i>${prog}`;
    btnGuardar.disabled = true;

    standardFetch(window.BASE_URL + 'controllers/PerfilController.php', {
        method: 'POST',
        body: formData
    })
    .then(data => {
        if (data.success) {
    mostrarMensaje(MESSAGES.perfil.email.actualizar.success, 'success');
            
            // Actualizar datos originales
            datosOriginales.email = email;
            
            // Cancelar edición después de que el modal se haya mostrado
            setTimeout(() => {
                // Remover cualquier foco antes de cancelar edición
                if (document.activeElement && document.activeElement !== document.body) {
                    document.activeElement.blur();
                    console.log('🎯 Foco removido antes de cancelar edición');
                }
                cancelarEdicion();
            }, 100);
        } else {
    mostrarMensaje((data && data.message) ? data.message : MESSAGES.perfil.email.actualizar.error, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
    mostrarMensaje((error && error.message) ? ('Error: ' + error.message) : MESSAGES.generales.errorNetwork, 'error');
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
    console.log('🚫 cancelarEdicion() ejecutándose...');
    modoEdicion = false;

    // Restaurar datos originales solo del email
    const emailInput = document.getElementById('email');
    emailInput.value = datosOriginales.email;

    // Deshabilitar solo el campo email
    emailInput.setAttribute('readonly', true);
    emailInput.classList.remove('border-primary', 'is-invalid');

    // Ocultar botones de edición
    document.getElementById('botonesEdicion').classList.add('d-none');
    
    // Restaurar botón principal
    const btnEditar = document.getElementById('btnEditarPerfil');
    btnEditar.innerHTML = '<i class="bi bi-pencil me-1"></i>Editar';
    btnEditar.className = 'btn btn-outline-primary btn-sm';
    btnEditar.disabled = false;
    
    // Asegurar que el botón no tenga foco para evitar conflictos con modales
    if (btnEditar === document.activeElement) {
        btnEditar.blur();
        console.log('🎯 Foco removido del botón editar restaurado');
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
        console.log('🔄 Event listeners re-registrados después de cancelar edición');
    }, 10);

    console.log('❌ Edición cancelada');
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
  mostrarMensaje(MESSAGES.perfil.password.requiredAll, 'error');
        return;
    }

    if (passwordNueva !== passwordConfirmar) {
  mostrarMensaje(MESSAGES.perfil.password.mismatch, 'error');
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
  mostrarMensaje(MESSAGES.perfil.password.cambiar.success, 'success');
            
            // Limpiar campos
            document.getElementById('passwordActual').value = '';
            document.getElementById('passwordNueva').value = '';
            document.getElementById('passwordConfirmar').value = '';
        } else {
  mostrarMensaje((data && data.message) ? data.message : MESSAGES.perfil.password.cambiar.error, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
  mostrarMensaje((error && error.message) ? ('Error: ' + error.message) : MESSAGES.generales.errorNetwork, 'error');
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
  mostrarMensaje(MESSAGES.perfil.general.enDesarrollo, 'info');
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
    console.log('🔍 mostrarMensaje llamado:', { mensaje, tipo });
    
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
    
    console.log('🎯 Modal seleccionado:', { modalId, mensajeId });
    
    // Establecer el mensaje y mostrar el modal
    const mensajeElement = document.getElementById(mensajeId);
    const modalElement = document.getElementById(modalId);
    
    console.log('🔍 Elementos encontrados:', { 
        mensajeElement: !!mensajeElement, 
        modalElement: !!modalElement 
    });
    
    if (mensajeElement && modalElement) {
        console.log('✅ Elementos OK, procediendo...');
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
    console.log('Registrando event listeners del perfil...');
    
    // Event listeners para los botones del perfil usando la función utilitaria
    const editarRegistrado = registrarEventListener('btnEditarPerfil', 'click', editarPerfil);
    registrarEventListener('btnGuardarPerfil', 'click', guardarPerfil);
    registrarEventListener('btnCancelarEdicion', 'click', cancelarEdicion);
    registrarEventListener('btnCambiarPassword', 'click', cambiarPassword);
    
    if (editarRegistrado) {
        console.log('Event listener agregado al botón editar');
    }
    
    // Agregar validación en tiempo real para el email
    const emailField = document.getElementById('email');
    if (emailField) {
        // Remover event listener existente
        emailField.removeEventListener('blur', validarEmailTiempoReal);
        // Agregar el event listener
        emailField.addEventListener('blur', validarEmailTiempoReal);
    }
    
    // Event listeners para mostrar/ocultar contraseñas
    const toggleButtons = document.querySelectorAll('[data-toggle-password]');
    toggleButtons.forEach(button => {
        button.removeEventListener('click', togglePasswordHandler);
        button.addEventListener('click', togglePasswordHandler);
    });

    // Recargar actividad reciente si el timeline existe
    const timelineEl = document.getElementById('actividadRecienteTimeline');
    if (timelineEl) {
        try {
            cargarActividadReciente();
            console.log('🔄 Timeline de actividad reciente recargado');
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
  mostrarErrorCampo('email', MESSAGES.perfil.email.invalid);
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

// Función separada para manejar toggle de contraseñas
function togglePasswordHandler() {
    const targetId = this.getAttribute('data-toggle-password');
    const iconId = this.querySelector('i').id;
    togglePassword(targetId, iconId);
}

// Inicialización cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ Script de perfil cargado correctamente');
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
  throw new Error(resp && resp.message ? resp.message : MESSAGES.perfil.actividad.errorObtener);
        }
        renderActividadReciente(resp.data || []);
    })
    .catch(err => {
        console.error('Error actividad reciente:', err);
  timeline.innerHTML = '<div class="text-danger small">' + MESSAGES.perfil.actividad.errorCargar + '</div>';
    });
}

/**
 * Renderizar eventos en el timeline
 */
function renderActividadReciente(eventos) {
    const timeline = document.getElementById('actividadRecienteTimeline');
    if (!timeline) return;

    if (!Array.isArray(eventos) || eventos.length === 0) {
  timeline.innerHTML = '<div class="text-muted small">' + MESSAGES.perfil.actividad.sinDatos + '</div>';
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
 * Formatear fecha a dd/mm/yyyy HH:MM
 */
function formatFecha(fechaStr) {
    if (!fechaStr) return 'Fecha no disponible';
    const d = new Date(fechaStr.replace(' ', 'T'));
    if (isNaN(d.getTime())) return fechaStr;
    const pad = n => String(n).padStart(2, '0');
    const dd = pad(d.getDate());
    const mm = pad(d.getMonth() + 1);
    const yyyy = d.getFullYear();
    const hh = pad(d.getHours());
    const min = pad(d.getMinutes());
    return `${dd}/${mm}/${yyyy} ${hh}:${min}`;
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