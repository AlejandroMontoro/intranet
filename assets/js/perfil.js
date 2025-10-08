/**
 * Script para gestión del perfil de usuario
 * Maneja edición de datos personales y cambio de contraseña
 */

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

    console.log('✏️ Modo edición:', modoEdicion ? 'activado' : 'desactivado');
}

/**
 * Guarda los cambios del perfil (solo email)
 */
function guardarPerfil() {
    console.log('💾 guardarPerfil() ejecutándose...');
    // Limpiar errores previos
    limpiarErrores();
    
    const formData = new FormData();
    const email = document.getElementById('email').value.trim();

    // Validar email
    if (!email) {
        mostrarErrorCampo('email', 'El correo electrónico es obligatorio');
        return;
    }

    if (!validarEmail(email)) {
        mostrarErrorCampo('email', 'Ingrese un correo electrónico válido');
        return;
    }

    // Obtener nombres y apellidos actuales del DOM
    const nombresElement = document.querySelector('.col-md-6:first-child .form-control-plaintext');
    const apellidosElement = document.querySelector('.col-md-6:nth-child(2) .form-control-plaintext');
    
    const nombres = nombresElement ? nombresElement.textContent.trim() : '';
    const apellidos = apellidosElement ? apellidosElement.textContent.trim() : '';

    formData.append('action', 'actualizar_perfil');
    formData.append('nombres', nombres);
    formData.append('apellidos', apellidos);
    formData.append('email', email);

    // Mostrar loading
    const btnGuardar = document.getElementById('btnGuardarPerfil');
    const textoOriginal = btnGuardar.innerHTML;
    btnGuardar.innerHTML = '<i class="spinner-border spinner-border-sm me-1"></i>Guardando...';
    btnGuardar.disabled = true;

    fetch(window.BASE_URL + 'controllers/PerfilController.php', {
        method: 'POST',
        body: formData,
        credentials: 'include'
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            mostrarMensaje('Email actualizado correctamente', 'success');
            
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
            mostrarMensaje(data.message || 'Error al actualizar el email', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        if (error.message.includes('JSON')) {
            mostrarMensaje('Error en la respuesta del servidor', 'error');
        } else {
            mostrarMensaje('Error de conexión: ' + error.message, 'error');
        }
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
        registrarEventListeners();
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
        mostrarMensaje('Todos los campos de contraseña son obligatorios', 'error');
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
    formData.append('action', 'cambiar_password');
    formData.append('password_actual', passwordActual);
    formData.append('password_nueva', passwordNueva);

    fetch(window.BASE_URL + 'controllers/PerfilController.php', {
        method: 'POST',
        body: formData,
        credentials: 'include'
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            mostrarMensaje('Contraseña cambiada correctamente', 'success');
            
            // Limpiar campos
            document.getElementById('passwordActual').value = '';
            document.getElementById('passwordNueva').value = '';
            document.getElementById('passwordConfirmar').value = '';
        } else {
            mostrarMensaje(data.message || 'Error al cambiar la contraseña', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        if (error.message.includes('JSON')) {
            mostrarMensaje('Error en la respuesta del servidor', 'error');
        } else {
            mostrarMensaje('Error de conexión: ' + error.message, 'error');
        }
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
        // Forzar limpieza del modal antes de mostrarlo
        modalElement.classList.remove('show');
        modalElement.style.display = 'none';
        modalElement.setAttribute('aria-hidden', 'true');
        modalElement.removeAttribute('aria-modal');
        modalElement.removeAttribute('role');
        
        // Limpiar backdrop si existe
        const existingBackdrop = document.querySelector('.modal-backdrop');
        if (existingBackdrop) {
            existingBackdrop.remove();
        }
        
        // Restaurar scroll del body
        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';
        
        // Pequeño delay para asegurar que la limpieza se complete
        setTimeout(() => {
            // Configurar el mensaje
            mensajeElement.textContent = mensaje;
            
            // Remover aria-hidden antes de mostrar
            modalElement.removeAttribute('aria-hidden');
            
            // Destruir cualquier instancia previa del modal
            const existingModal = bootstrap.Modal.getInstance(modalElement);
            if (existingModal) {
                existingModal.dispose();
                console.log('🗑️ Instancia previa del modal destruida');
            }
            
            // Crear nueva instancia del modal
            const modal = new bootstrap.Modal(modalElement, {
                backdrop: 'static',
                keyboard: false
            });
            
            // Gestión de foco específica para modales estáticos
            // Los modales estáticos necesitan su propia gestión ya que modal-handler.js solo maneja dinámicos
            
            // Manejar foco cuando el modal empieza a cerrarse
            modalElement.addEventListener('hide.bs.modal', function() {
                console.log('🔒 Modal estático cerrándose, manejando foco...');
                const focusedElement = modalElement.querySelector(':focus');
                if (focusedElement) {
                    focusedElement.blur();
                    console.log('🎯 Foco removido del elemento dentro del modal estático');
                }
            }, { once: true });

            // Manejar foco cuando el modal se cierra completamente
            modalElement.addEventListener('hidden.bs.modal', function() {
                console.log('🔒 Modal estático cerrado completamente, limpiando foco...');
                // Asegurar que no hay elementos con foco problemático
                if (document.activeElement && document.activeElement !== document.body) {
                    document.activeElement.blur();
                    console.log('🎯 Foco removido del elemento activo después de cerrar modal estático');
                }
                // Enfocar el body para evitar conflictos
                document.body.focus();
                console.log('🎯 Foco establecido en body para evitar conflictos aria-hidden');
            }, { once: true });
            
            // Remover focus justo antes de mostrar para evitar conflictos con aria-hidden
            if (document.activeElement && document.activeElement !== document.body) {
                document.activeElement.blur();
                console.log('🎯 Foco removido del elemento activo antes de mostrar modal');
            }
            
            console.log('🚀 Intentando mostrar modal...');
            modal.show();
            console.log('✅ Modal.show() ejecutado');
        }, 50);
    } else {
        // Fallback en caso de que los modales no estén disponibles
        console.error(`Modal ${modalId} o elemento ${mensajeId} no encontrado`);
        alert(mensaje); // Fallback básico
    }
}

/**
 * Alternar visibilidad de contraseña
 */
function togglePassword(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}

// Función para registrar event listeners (para carga dinámica)
function registrarEventListeners() {
    console.log('🔄 Registrando event listeners del perfil...');
    
    // Event listeners para los botones del perfil
    const btnEditarPerfil = document.getElementById('btnEditarPerfil');
    const btnGuardarPerfil = document.getElementById('btnGuardarPerfil');
    const btnCancelarEdicion = document.getElementById('btnCancelarEdicion');
    const btnCambiarPassword = document.getElementById('btnCambiarPassword');
    
    if (btnEditarPerfil) {
        // Remover event listener existente si existe
        btnEditarPerfil.removeEventListener('click', editarPerfil);
        // Agregar el event listener
        btnEditarPerfil.addEventListener('click', editarPerfil);
        console.log('✅ Event listener agregado al botón editar');
    } else {
        console.error('❌ No se encontró el botón editar perfil');
    }
    
    if (btnGuardarPerfil) {
        btnGuardarPerfil.removeEventListener('click', guardarPerfil);
        btnGuardarPerfil.addEventListener('click', guardarPerfil);
    }
    
    if (btnCancelarEdicion) {
        btnCancelarEdicion.removeEventListener('click', cancelarEdicion);
        btnCancelarEdicion.addEventListener('click', cancelarEdicion);
    }
    
    if (btnCambiarPassword) {
        btnCambiarPassword.removeEventListener('click', cambiarPassword);
        btnCambiarPassword.addEventListener('click', cambiarPassword);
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
}

/**
 * Validar formato de email (función utilitaria)
 */
// Función separada para validar email en tiempo real
function validarEmailTiempoReal() {
    if (modoEdicion && this.value.trim()) {
        if (!validarEmail(this.value.trim())) {
            mostrarErrorCampo('email', 'Ingrese un correo electrónico válido');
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
    registrarEventListeners();
});

// Ejecutar registrarEventListeners si estamos en la página de perfil
if (document.getElementById('btnEditarPerfil')) {
    registrarEventListeners();
}

// Exposición global de funciones necesarias para onclick
window.togglePassword = togglePassword;

} // Fin de la protección contra múltiples inicializaciones