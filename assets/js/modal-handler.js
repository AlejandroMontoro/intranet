/**
 * Modal Handler - Sistema de modales para SES-Nomina
 * Este script maneja la creación y gestión de modales dinámicos
 */

const ModalHandler = {
    /**
     * Muestra un modal con el mensaje especificado
     * @param {string} title - Título del modal
     * @param {string} message - Mensaje a mostrar
     * @param {string} type - Tipo de modal (success, error, warning, info)
     * @param {Function} callback - Función a ejecutar al cerrar el modal (opcional)
     */
    show: function(title, message, type = 'info', callback = null) {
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
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cerrar</button>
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
        // const modal = new bootstrap.Modal(modalElement);
        // Por esta, para bloquear fondo y evitar ESC:
        var modal = new bootstrap.Modal(modalElement, {backdrop: 'static', keyboard: false});

        // Evento para ejecutar callback al cerrar
        if (callback && typeof callback === 'function') {
            modalElement.addEventListener('hidden.bs.modal', callback);
        }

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