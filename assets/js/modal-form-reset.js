/**
 * Script universal para manejar el reset de formularios en modales
 * Se ejecuta automáticamente cuando se cierra cualquier modal que contenga un formulario
 */

(function() {
    'use strict';

    /**
     * Resetea un formulario y limpia todos sus elementos
     * @param {HTMLFormElement} form - El formulario a resetear
     */
    function resetFormCompletely(form) {
        if (!form) return;

        // Reset básico del formulario
        form.reset();

        // Limpiar campos específicos que el reset() no maneja bien
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            switch (input.type) {
                case 'checkbox':
                case 'radio':
                    input.checked = false;
                    break;
                case 'file':
                    input.value = '';
                    break;
                case 'hidden':
                    // Solo limpiar campos hidden que no sean tokens CSRF
                    if (!input.name.includes('csrf') && !input.name.includes('token')) {
                        input.value = '';
                    }
                    break;
                default:
                    if (input.tagName === 'SELECT') {
                        input.selectedIndex = 0;
                    } else {
                        input.value = '';
                    }
            }

            // Remover clases de validación
            input.classList.remove('is-valid', 'is-invalid');
            
            // Remover atributo required si fue añadido dinámicamente
            if (input.hasAttribute('data-dynamic-required')) {
                input.removeAttribute('required');
                input.removeAttribute('data-dynamic-required');
            }
        });

        // Limpiar mensajes de error
        const errorMessages = form.querySelectorAll('.invalid-feedback, .text-danger, .alert-danger');
        errorMessages.forEach(msg => {
            if (msg.classList.contains('invalid-feedback')) {
                msg.textContent = '';
            } else {
                msg.remove();
            }
        });

        // Limpiar clases de validación del formulario
        form.classList.remove('was-validated');

        // Resetear elementos específicos de Bootstrap
        const formControls = form.querySelectorAll('.form-control, .form-select');
        formControls.forEach(control => {
            control.classList.remove('is-valid', 'is-invalid');
        });

        // Limpiar previsualizaciones de imágenes
        const imagePreviews = form.querySelectorAll('img[id*="preview"], img[class*="preview"]');
        imagePreviews.forEach(img => {
            const defaultSrc = img.getAttribute('data-default-src');
            if (defaultSrc) {
                img.src = defaultSrc;
            }
        });

        // Limpiar elementos de vista previa
        const previewElements = form.querySelectorAll('[id*="preview"], [class*="preview"]');
        previewElements.forEach(element => {
            if (element.tagName === 'DIV' || element.tagName === 'SPAN') {
                element.textContent = '';
                element.classList.add('d-none');
            }
        });

        console.log('✅ Formulario reseteado completamente:', form.id || form.className);
    }

    /**
     * Maneja el evento de cierre de modal
     * @param {Event} event - El evento de cierre del modal
     */
    function handleModalHide(event) {
        const modal = event.target;
        const forms = modal.querySelectorAll('form');
        
        forms.forEach(form => {
            // Solo resetear si el formulario no tiene la clase 'no-auto-reset'
            if (!form.classList.contains('no-auto-reset')) {
                resetFormCompletely(form);
            }
        });

        // Limpiar cualquier mensaje de error global en el modal
        const globalErrors = modal.querySelectorAll('.alert-danger, .alert-warning');
        globalErrors.forEach(alert => {
            if (!alert.classList.contains('permanent')) {
                alert.remove();
            }
        });

        console.log('🔄 Modal cerrado y formularios reseteados:', modal.id || modal.className);
    }

    /**
     * Inicializa el sistema de reset automático
     */
    function initializeModalFormReset() {
        // Agregar event listeners a todos los modales existentes
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            modal.addEventListener('hidden.bs.modal', handleModalHide);
        });

        // Observer para modales que se crean dinámicamente
        const observer = new MutationObserver(mutations => {
            mutations.forEach(mutation => {
                mutation.addedNodes.forEach(node => {
                    if (node.nodeType === Node.ELEMENT_NODE) {
                        // Si el nodo añadido es un modal
                        if (node.classList && node.classList.contains('modal')) {
                            node.addEventListener('hidden.bs.modal', handleModalHide);
                        }
                        
                        // Si el nodo contiene modales
                        const nestedModals = node.querySelectorAll && node.querySelectorAll('.modal');
                        if (nestedModals) {
                            nestedModals.forEach(modal => {
                                modal.addEventListener('hidden.bs.modal', handleModalHide);
                            });
                        }
                    }
                });
            });
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true
        });

        console.log('🚀 Sistema de reset automático de formularios en modales inicializado');
    }

    /**
     * Función pública para resetear manualmente un formulario
     * @param {string|HTMLFormElement} formSelector - Selector CSS o elemento del formulario
     */
    window.resetModalForm = function(formSelector) {
        let form;
        if (typeof formSelector === 'string') {
            form = document.querySelector(formSelector);
        } else {
            form = formSelector;
        }
        
        if (form && form.tagName === 'FORM') {
            resetFormCompletely(form);
        } else {
            console.warn('⚠️ No se encontró el formulario:', formSelector);
        }
    };

    /**
     * Función pública para deshabilitar el reset automático en un formulario específico
     * @param {string|HTMLFormElement} formSelector - Selector CSS o elemento del formulario
     */
    window.disableAutoReset = function(formSelector) {
        let form;
        if (typeof formSelector === 'string') {
            form = document.querySelector(formSelector);
        } else {
            form = formSelector;
        }
        
        if (form && form.tagName === 'FORM') {
            form.classList.add('no-auto-reset');
            console.log('🔒 Reset automático deshabilitado para:', form.id || form.className);
        }
    };

    /**
     * Función pública para habilitar el reset automático en un formulario específico
     * @param {string|HTMLFormElement} formSelector - Selector CSS o elemento del formulario
     */
    window.enableAutoReset = function(formSelector) {
        let form;
        if (typeof formSelector === 'string') {
            form = document.querySelector(formSelector);
        } else {
            form = formSelector;
        }
        
        if (form && form.tagName === 'FORM') {
            form.classList.remove('no-auto-reset');
            console.log('🔓 Reset automático habilitado para:', form.id || form.className);
        }
    };

    // Inicializar cuando el DOM esté listo
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeModalFormReset);
    } else {
        initializeModalFormReset();
    }

})();