/**
 * Modal Handler - Sistema de modales del Core
 * Este script maneja la creación y gestión de modales dinámicos
 * 
 * Uso: utilidades dinámicas de modales para compatibilidad con código existente.
 * Para nuevos desarrollos, preferir modales estáticos en HTML y
 * `new bootstrap.Modal(element).show()` según docs/UI_STANDARDS.md.
 */

// Evitar redeclaración cuando la vista se carga dinámicamente varias veces
// Usa el espacio global para hacer la inicialización idempotente
window.ModalHandler = window.ModalHandler || {
    /**
     * Muestra un modal con el mensaje especificado
     * @param {string} title - Título del modal
     * @param {string} message - Mensaje a mostrar
     * @param {string} type - Tipo de modal (success, error, warning, info)
     * @param {Function} callback - Función a ejecutar al cerrar el modal (opcional)
     */
    show: function(title, message, type = 'info', callback = null) {
        // Fallback nativo si Bootstrap no está disponible
        if (typeof window.bootstrap === 'undefined' || typeof window.bootstrap.Modal !== 'function') {
            // Uso de APIs nativas del navegador (alert)
            try {
                alert((title ? (title + ': ') : '') + String(message));
            } catch (_) {}
            if (typeof callback === 'function') {
                try { callback(); } catch (_) {}
            }
            return null;
        }
        // Cerrar todos los modales abiertos antes de mostrar el nuevo
        const openModals = document.querySelectorAll('.modal.show');
        openModals.forEach(modal => {
            const modalInstance = bootstrap.Modal.getInstance(modal);
            if (modalInstance) {
                modalInstance.hide();
            }
        });
        
        // Eliminar modal anterior si existe
        const existingModal = document.getElementById('dynamicModal');
        if (existingModal) {
            existingModal.remove();
        }

        // Crear el modal dinámicamente
        const modalHTML = `
        <div class="modal fade" id="dynamicModal" tabindex="-1" aria-labelledby="dynamicModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content">
                    <div class="modal-header bg-${this._getHeaderClass(type)} text-white">
                        <h5 class="modal-title" id="dynamicModalLabel">${title}</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                ${this._getIcon(type)}
                            </div>
                            <div>
                                ${message}
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-secondary px-4" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle me-1"></i>Cerrar
                        </button>
                    </div>
                </div>
            </div>
        </div>
        `;

        // Añadir el modal al body
        document.body.insertAdjacentHTML('beforeend', modalHTML);

        // Obtener referencia al modal
        var modalElement = document.getElementById('dynamicModal');
        // Cambia esta línea:

        // Por esta, para bloquear fondo y evitar ESC:
        var modal = new bootstrap.Modal(modalElement, {backdrop: 'static', keyboard: false});

        // Evento para ejecutar callback al cerrar
        if (callback && typeof callback === 'function') {
            modalElement.addEventListener('hidden.bs.modal', callback);
        }

        // Manejar foco para evitar warnings de aria-hidden - MEJORADO
        modalElement.addEventListener('hide.bs.modal', function() {
            // Remover foco de cualquier elemento dentro del modal antes de cerrarlo
            const focusedElement = modalElement.querySelector(':focus');
            if (focusedElement) {
                focusedElement.blur();
            }
        });

        // Manejar foco al cerrar completamente el modal
        modalElement.addEventListener('hidden.bs.modal', function() {
            // Asegurar que no hay elementos con foco problemático
            if (document.activeElement && document.activeElement !== document.body) {
                document.activeElement.blur();
            }
            // Enfocar el body para evitar conflictos
            document.body.focus();
        });

        // Mostrar el modal
        modal.show();

        return modal;
    },

    /**
     * Muestra un modal de error
     * @param {string} message - Mensaje de error
     * @param {Function} callback - Función a ejecutar al cerrar el modal (opcional)
     */
    error: function(message, callback = null) {
        return this.show('Error', message, 'error', callback);
    },

    /**
     * Muestra un modal de éxito
     * @param {string} message - Mensaje de éxito
     * @param {Function} callback - Función a ejecutar al cerrar el modal (opcional)
     */
    success: function(message, callback = null) {
        return this.show('Éxito', message, 'success', callback);
    },

    /**
     * Muestra un modal de advertencia
     * @param {string} message - Mensaje de advertencia
     * @param {Function} callback - Función a ejecutar al cerrar el modal (opcional)
     */
    warning: function(message, callback = null) {
        return this.show('Advertencia', message, 'warning', callback);
    },

    /**
     * Muestra un modal de información
     * @param {string} message - Mensaje informativo
     * @param {Function} callback - Función a ejecutar al cerrar el modal (opcional)
     */
    info: function(message, callback = null) {
        return this.show('Información', message, 'info', callback);
    },

    /**
     * Muestra un modal de confirmación con botones Cancelar y Aceptar
     * @param {string} title - Título del modal
     * @param {string} message - Mensaje a mostrar
     * @param {string} type - Tipo de modal (success, error, warning, info)
     * @param {Function} onConfirm - Función a ejecutar al confirmar (opcional)
     * @param {Function} onCancel - Función a ejecutar al cancelar (opcional)
     */
    confirm: function(title, message, type = 'warning', onConfirm = null, onCancel = null, confirmButtonText = 'Eliminar') {
        // Fallback nativo si Bootstrap no está disponible
        if (typeof window.bootstrap === 'undefined' || typeof window.bootstrap.Modal !== 'function') {
            const ok = window.confirm((title ? (title + '\n\n') : '') + String(message));
            if (ok) {
                if (typeof onConfirm === 'function') {
                    try { onConfirm(); } catch (_) {}
                }
            } else {
                if (typeof onCancel === 'function') {
                    try { onCancel(); } catch (_) {}
                }
            }
            return null;
        }
        // Cerrar todos los modales abiertos antes de mostrar el nuevo
        const openModals = document.querySelectorAll('.modal.show');
        openModals.forEach(modal => {
            const modalInstance = bootstrap.Modal.getInstance(modal);
            if (modalInstance) {
                modalInstance.hide();
            }
        });
        
        // Eliminar modal anterior si existe
        const existingModal = document.getElementById('dynamicModal');
        if (existingModal) {
            existingModal.remove();
        }

        // Centralizar textos de botones con MESSAGES si está disponible
        const cancelText = (window.MESSAGES && window.MESSAGES.generales && window.MESSAGES.generales.accionCancelar)
          ? window.MESSAGES.generales.accionCancelar
          : 'Cancelar';
        const confirmTextFinal = (confirmButtonText && String(confirmButtonText).trim().length > 0)
          ? confirmButtonText
          : ((window.MESSAGES && window.MESSAGES.generales && window.MESSAGES.generales.accionEliminar)
              ? window.MESSAGES.generales.accionEliminar
              : 'Eliminar');

        // Crear el modal dinámicamente
        const modalHTML = `
        <div class="modal fade" id="dynamicModal" tabindex="-1" aria-labelledby="dynamicModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 450px;">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-danger text-white border-0">
                        <h5 class="modal-title fw-bold" id="dynamicModalLabel">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            ${title}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body text-center py-4">
                        <p class="mb-3 fs-6">${message}</p>
                        <div class="alert alert-warning d-flex align-items-center mb-0">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <span>Esta acción no se puede deshacer.</span>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-center border-0 pt-0 pb-4">
                        <button type="button" class="btn btn-secondary btn-sm px-4 me-3" data-bs-dismiss="modal" id="btnCancelar">
                            <i class="bi bi-x-circle me-1"></i>${cancelText}
                        </button>
                        <button type="button" class="btn btn-danger btn-sm px-4" id="btnAceptar">
                            <i class="bi bi-check-circle me-1"></i>${confirmTextFinal}
                        </button>
                    </div>
                </div>
            </div>
        </div>
        `;

        // Añadir el modal al body
        document.body.insertAdjacentHTML('beforeend', modalHTML);

        // Obtener referencia al modal
        var modalElement = document.getElementById('dynamicModal');
        var modal = new bootstrap.Modal(modalElement, {backdrop: 'static', keyboard: false});

        // Eventos para los botones
        const btnAceptar = document.getElementById('btnAceptar');
        const btnCancelar = document.getElementById('btnCancelar');

        if (btnAceptar && onConfirm && typeof onConfirm === 'function') {
            btnAceptar.addEventListener('click', () => {
                modal.hide();
                onConfirm();
            });
        }

        if (btnCancelar && onCancel && typeof onCancel === 'function') {
            btnCancelar.addEventListener('click', () => {
                modal.hide();
                onCancel();
            });
        }

        // Limpiar el modal cuando se cierre
        modalElement.addEventListener('hidden.bs.modal', () => {
            modalElement.remove();
        });

        // Manejar foco para evitar warnings de aria-hidden - MEJORADO
        modalElement.addEventListener('hide.bs.modal', function() {
            const focusedElement = modalElement.querySelector(':focus');
            if (focusedElement) {
                focusedElement.blur();
            }
        });

        // Manejar foco al cerrar completamente el modal
        modalElement.addEventListener('hidden.bs.modal', function() {
            // Asegurar que no hay elementos con foco problemático
            if (document.activeElement && document.activeElement !== document.body) {
                document.activeElement.blur();
            }
            // Enfocar el body para evitar conflictos
            document.body.focus();
        });

        // Mostrar el modal
        modal.show();

        return modal;
    },

    /**
     * Muestra un modal de confirmación específico para eliminaciones
     * @param {string} title - Título del modal
     * @param {string} message - Mensaje principal
     * @param {string} warningMessage - Mensaje de advertencia (opcional)
     * @param {string} confirmText - Texto del botón de confirmación (por defecto "Eliminar")
     * @param {Function} onConfirm - Función a ejecutar al confirmar
     * @param {Function} onCancel - Función a ejecutar al cancelar (opcional)
     */
    confirmDelete: function(title, message, warningMessage = null, confirmText = 'Eliminar', onConfirm = null, onCancel = null) {
        // Cerrar todos los modales abiertos antes de mostrar el nuevo
        const openModals = document.querySelectorAll('.modal.show');
        openModals.forEach(modal => {
            const modalInstance = bootstrap.Modal.getInstance(modal);
            if (modalInstance) {
                modalInstance.hide();
            }
        });
        
        // Eliminar modal anterior si existe
        const existingModal = document.getElementById('dynamicModal');
        if (existingModal) {
            existingModal.remove();
        }

        // Mensaje de advertencia por defecto
        const defaultWarning = 'Esta acción no se puede deshacer. Los usuarios asignados a este rol perderán acceso a sus menús.';
        const finalWarningMessage = warningMessage || defaultWarning;

        // Crear el modal dinámicamente
        const modalHTML = `
        <div class="modal fade" id="dynamicModal" tabindex="-1" aria-labelledby="dynamicModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 450px;">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-danger text-white border-0">
                        <h5 class="modal-title fw-bold" id="dynamicModalLabel">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            ${title}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body text-center py-4">
                        <p class="mb-3 fs-6">${message}</p>
                        <div class="alert alert-warning border-0 py-2 px-3 d-inline-flex align-items-center">
                            <i class="bi bi-exclamation-triangle-fill me-2 text-warning"></i>
                            <small>${finalWarningMessage}</small>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-center border-0 pt-0 pb-4">
                        <button type="button" class="btn btn-secondary btn-sm px-4 me-3" data-bs-dismiss="modal" id="btnCancelar">
                            <i class="bi bi-x-circle me-1"></i>Cancelar
                        </button>
                        <button type="button" class="btn btn-danger btn-sm px-4" id="btnAceptar">
                            <i class="bi bi-trash me-1"></i>${confirmText}
                        </button>
                    </div>
                </div>
            </div>
        </div>
        `;

        // Añadir el modal al body
        document.body.insertAdjacentHTML('beforeend', modalHTML);

        // Obtener referencia al modal
        var modalElement = document.getElementById('dynamicModal');
        var modal = new bootstrap.Modal(modalElement, {backdrop: 'static', keyboard: false});

        // Eventos para los botones
        const btnAceptar = document.getElementById('btnAceptar');
        const btnCancelar = document.getElementById('btnCancelar');

        if (btnAceptar && onConfirm && typeof onConfirm === 'function') {
            btnAceptar.addEventListener('click', () => {
                modal.hide();
                onConfirm();
            });
        }

        if (btnCancelar && onCancel && typeof onCancel === 'function') {
            btnCancelar.addEventListener('click', () => {
                modal.hide();
                onCancel();
            });
        }

        // Limpiar el modal cuando se cierre
        modalElement.addEventListener('hidden.bs.modal', () => {
            modalElement.remove();
        });

        // Manejar foco para evitar warnings de aria-hidden - MEJORADO
        modalElement.addEventListener('hide.bs.modal', function() {
            const focusedElement = modalElement.querySelector(':focus');
            if (focusedElement) {
                focusedElement.blur();
            }
        });

        // Manejar foco al cerrar completamente el modal
        modalElement.addEventListener('hidden.bs.modal', function() {
            // Asegurar que no hay elementos con foco problemático
            if (document.activeElement && document.activeElement !== document.body) {
                document.activeElement.blur();
            }
            // Enfocar el body para evitar conflictos
            document.body.focus();
        });

        // Mostrar el modal
        modal.show();

        return modal;
    },

    /**
     * Muestra un modal de confirmación personalizable
     * @param {string} title - Título del modal
     * @param {string} message - Mensaje principal
     * @param {string} confirmText - Texto del botón de confirmación
     * @param {string} cancelText - Texto del botón de cancelar (por defecto "Cancelar")
     * @param {string} type - Tipo de modal (warning, info, etc.)
     * @param {Function} onConfirm - Función a ejecutar al confirmar
     * @param {Function} onCancel - Función a ejecutar al cancelar (opcional)
     */
    customConfirm: function(title, message, confirmText, cancelText, type, onConfirm, onCancel) {
        // Valores por defecto con MESSAGES cuando están disponibles
        confirmText = (confirmText && String(confirmText).trim().length > 0)
          ? confirmText
          : ((window.MESSAGES && window.MESSAGES.generales && window.MESSAGES.generales.accionConfirmar)
              ? window.MESSAGES.generales.accionConfirmar
              : 'Aceptar');
        cancelText = (cancelText && String(cancelText).trim().length > 0)
          ? cancelText
          : ((window.MESSAGES && window.MESSAGES.generales && window.MESSAGES.generales.accionCancelar)
              ? window.MESSAGES.generales.accionCancelar
              : 'Cancelar');
        type = type || 'warning';
        // Cerrar todos los modales abiertos antes de mostrar el nuevo
        const openModals = document.querySelectorAll('.modal.show');
        openModals.forEach(modal => {
            const modalInstance = bootstrap.Modal.getInstance(modal);
            if (modalInstance) {
                modalInstance.hide();
            }
        });
        
        // Eliminar modal anterior si existe
        const existingModal = document.getElementById('dynamicModal');
        if (existingModal) {
            existingModal.remove();
        }

        // Determinar colores según el tipo
        const headerClass = this._getHeaderClass(type);
        const buttonClass = type === 'warning' ? 'btn-warning' : `btn-${headerClass}`;
        const icon = type === 'warning' ? 'bi-exclamation-triangle-fill' : 'bi-question-circle-fill';

        // Crear el modal dinámicamente
        const modalHTML = `
        <div class="modal fade" id="dynamicModal" tabindex="-1" aria-labelledby="dynamicModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 450px;">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-${headerClass} text-white border-0">
                        <h5 class="modal-title fw-bold" id="dynamicModalLabel">
                            <i class="${icon} me-2"></i>
                            ${title}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body text-center py-4">
                        <p class="mb-3 fs-6">${message}</p>
                    </div>
                    <div class="modal-footer justify-content-center border-0 pt-0 pb-4">
                        <button type="button" class="btn btn-secondary px-4 me-3" data-bs-dismiss="modal" id="btnCancelar">
                            ${cancelText}
                        </button>
                        <button type="button" class="btn ${buttonClass} px-4" id="btnAceptar">
                            ${confirmText}
                        </button>
                    </div>
                </div>
            </div>
        </div>
        `;

        // Añadir el modal al body
        document.body.insertAdjacentHTML('beforeend', modalHTML);

        // Obtener referencia al modal
        var modalElement = document.getElementById('dynamicModal');
        var modal = new bootstrap.Modal(modalElement, {backdrop: 'static', keyboard: false});

        // Eventos para los botones
        const btnAceptar = document.getElementById('btnAceptar');
        const btnCancelar = document.getElementById('btnCancelar');

        if (btnAceptar && onConfirm && typeof onConfirm === 'function') {
            btnAceptar.addEventListener('click', () => {
                modal.hide();
                onConfirm();
            });
        }

        if (btnCancelar && onCancel && typeof onCancel === 'function') {
            btnCancelar.addEventListener('click', () => {
                modal.hide();
                onCancel();
            });
        }

        // Limpiar el modal cuando se cierre
        modalElement.addEventListener('hidden.bs.modal', () => {
            modalElement.remove();
        });

        // Manejar foco para evitar warnings de aria-hidden - MEJORADO
        modalElement.addEventListener('hide.bs.modal', function() {
            const focusedElement = modalElement.querySelector(':focus');
            if (focusedElement) {
                focusedElement.blur();
            }
        });

        // Manejar foco al cerrar completamente el modal
        modalElement.addEventListener('hidden.bs.modal', function() {
            // Asegurar que no hay elementos con foco problemático
            if (document.activeElement && document.activeElement !== document.body) {
                document.activeElement.blur();
            }
            // Enfocar el body para evitar conflictos
            document.body.focus();
        });

        // Mostrar el modal
        modal.show();

        return modal;
    },

    /**
     * Obtiene la clase CSS para el encabezado según el tipo de modal
     * @private
     * @param {string} type - Tipo de modal
     * @returns {string} - Clase CSS
     */
    _getHeaderClass: function(type) {
        switch (type) {
            case 'success': return 'success';
            case 'error': return 'danger';
            case 'warning': return 'warning';
            case 'info': return 'info';
            default: return 'primary';
        }
    },

    /**
     * Obtiene el icono según el tipo de modal
     * @private
     * @param {string} type - Tipo de modal
     * @returns {string} - HTML del icono
     */
    _getIcon: function(type) {
        switch (type) {
            case 'success':
                return '<i class="bi bi-check-circle-fill text-success fs-1"></i>';
            case 'error':
                return '<i class="bi bi-x-circle-fill text-danger fs-1"></i>';
            case 'warning':
                return '<i class="bi bi-exclamation-triangle-fill text-warning fs-1"></i>';
            case 'info':
                return '<i class="bi bi-info-circle-fill text-info fs-1"></i>';
            default:
                return '<i class="bi bi-info-circle-fill text-primary fs-1"></i>';
        }
    }
};

// Utilidad global: limpieza defensiva de modales y backdrops
// Idempotente y segura; puede llamarse en cualquier momento.
window.cleanupModalsAndBackdrops = window.cleanupModalsAndBackdrops || function() {
    try {
        // Cerrar modales visibles con la API de Bootstrap si está disponible
        var openModals = document.querySelectorAll('.modal.show');
        openModals.forEach(function(m) {
            try {
                var inst = (window.bootstrap && typeof window.bootstrap.Modal === 'function')
                    ? window.bootstrap.Modal.getInstance(m)
                    : null;
                if (inst) { inst.hide(); }
            } catch (_) {}
            // Asegurar estado visual limpio aunque no haya instancia
            m.classList.remove('show');
            m.setAttribute('aria-hidden', 'true');
        });

        // Remover clase que bloquea scroll del body
        document.body.classList.remove('modal-open');

        // Eliminar cualquier backdrop residual
        document.querySelectorAll('.modal-backdrop').forEach(function(el){
            try { el.remove(); } catch (_) {}
        });
    } catch (_) {}
};

// Limpieza automática al cargar el DOM (evita bloqueos al entrar a cualquier vista)
document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.cleanupModalsAndBackdrops === 'function') {
        window.cleanupModalsAndBackdrops();
    }
});

/**
 * Helper para realizar fetch calls con manejo de errores estandarizado
 * @param {string} url - URL del endpoint
 * @param {object} options - Opciones del fetch (method, body, headers, etc.)
 * @returns {Promise} - Promise que resuelve con la respuesta JSON
 */
// Nota: standardFetch es provisto por assets/js/http-utils.js y debe usarse desde ahí.

/**
     * Función global para formatear fechas
     * @param {string} fecha - Fecha en formato string
     * @returns {string} Fecha formateada en DD/MM/YYYY HH:MM
     */
    window.formatearFecha = function(fecha) {
        if (!fecha) return 'No disponible';
        
        const fechaObj = new Date(fecha);
        if (isNaN(fechaObj.getTime())) return 'Fecha inválida';
        
        const year = fechaObj.getFullYear();
        const month = (fechaObj.getMonth() + 1).toString().padStart(2, '0');
        const day = fechaObj.getDate().toString().padStart(2, '0');
        const hours = fechaObj.getHours().toString().padStart(2, '0');
        const minutes = fechaObj.getMinutes().toString().padStart(2, '0');
        
        return `${year}-${month}-${day} ${hours}:${minutes}`;
    };

    /**
     * Función global para limpiar errores de validación en formularios
     * Elimina las clases 'is-invalid' y limpia los mensajes de error
     */
    window.limpiarErrores = function() {
        const invalidFields = document.querySelectorAll('.is-invalid');
        invalidFields.forEach(field => {
            field.classList.remove('is-invalid');
        });
        
        const errorDivs = document.querySelectorAll('.invalid-feedback');
        errorDivs.forEach(div => {
            div.textContent = '';
        });
    };

    /**
     * Función global para validar formato de email
     * @param {string} email - Email a validar
     * @returns {boolean} True si el email es válido, false en caso contrario
     */
    window.validarEmail = function(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    };

    /**
     * Función global para mostrar errores en campos específicos
     * @param {string} campoId - ID del campo donde mostrar el error
     * @param {string} mensaje - Mensaje de error a mostrar
     */
    window.mostrarErrorCampo = function(campoId, mensaje) {
        const campo = document.getElementById(campoId);
        if (campo) {
            campo.classList.add('is-invalid');
            
            // Buscar o crear div de error
            let errorDiv = campo.parentNode.querySelector('.invalid-feedback');
            if (!errorDiv) {
                errorDiv = document.createElement('div');
                errorDiv.className = 'invalid-feedback';
                campo.parentNode.appendChild(errorDiv);
            }
            errorDiv.textContent = mensaje;
        }
    };

    /**
     * Función global para registrar event listeners de forma segura
     * Remueve listeners existentes antes de agregar nuevos para evitar duplicados
     * @param {string} elementId - ID del elemento
     * @param {string} event - Tipo de evento (submit, change, click, etc.)
     * @param {function} handler - Función manejadora del evento
     * @returns {boolean} True si el elemento existe y se registró el listener, false en caso contrario
     */
    window.registrarEventListener = function(elementId, event, handler) {
        const element = document.getElementById(elementId);
        if (element) {
            // Remover event listener existente si existe
            element.removeEventListener(event, handler);
            // Agregar el event listener
            element.addEventListener(event, handler);
            return true;
        }
        return false;
    };