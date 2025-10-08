/**
 * Sistema Unificado de Gestión de Modales - SES-Nomina
 * Versión 1.0 - Solución definitiva para conflictos de aria-hidden
 * 
 * Este sistema reemplaza todas las gestiones individuales de modales
 * y proporciona una solución consistente para todos los tipos de modales.
 */

// Verificar si ModalUnified ya existe para evitar redeclaración
if (typeof window.ModalUnified !== 'undefined') {
    console.log('⚠️ ModalUnified ya está cargado. Saltando redeclaración.');
} else {

const ModalUnified = {
    // Configuración global
    config: {
        debug: true,
        preventAriaHidden: true,
        manageFocus: true
    },

    // Almacén de instancias de modales
    instances: new Map(),

    /**
     * Inicializa el sistema unificado de modales
     */
    init() {
        if (this.config.debug) {
            console.log('🚀 Inicializando Sistema Unificado de Modales');
        }

        // Configurar todos los modales existentes
        this.setupAllModals();

        // Observer para modales dinámicos
        this.setupDynamicModalObserver();

        // Event listener global para manejo de foco
        this.setupGlobalFocusManagement();

        if (this.config.debug) {
            console.log('✅ Sistema Unificado de Modales inicializado');
        }
    },

    /**
     * Configura todos los modales existentes en el DOM
     */
    setupAllModals() {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => this.setupModal(modal));
    },

    /**
     * Configura un modal específico
     * @param {HTMLElement} modalElement - El elemento del modal
     */
    setupModal(modalElement) {
        const modalId = modalElement.id;
        
        if (this.config.debug) {
            console.log(`🔧 Configurando modal: ${modalId}`);
        }

        // Solo manejar modales informativos, no tocar modales dinámicos
        if (this.isInfoModal(modalElement)) {
            modalElement.setAttribute('data-bs-backdrop', 'static');
            modalElement.setAttribute('data-bs-keyboard', 'false');
            
            // Solo agregar event listeners a modales informativos
            this.addUnifiedListeners(modalElement);
        } else if (modalId === 'dynamicModal') {
            // No tocar modales dinámicos del ModalHandler
            if (this.config.debug) {
                console.log(`⚠️ Saltando modal dinámico: ${modalId}`);
            }
            return;
        } else {
            // Para otros modales, solo agregar manejo de foco sin remover listeners existentes
            this.addFocusManagementOnly(modalElement);
        }
    },

    /**
     * Determina si un modal es informativo
     * @param {HTMLElement} modalElement - El elemento del modal
     * @returns {boolean}
     */
    isInfoModal(modalElement) {
        const modalId = modalElement.id;
        return modalId.includes('infoModal') || modalId.includes('modalInfo');
    },

    /**
     * Agrega solo manejo de foco sin interferir con otros event listeners
     * @param {HTMLElement} modalElement - El elemento del modal
     */
    addFocusManagementOnly(modalElement) {
        const modalId = modalElement.id;
        
        // Solo agregar manejo de foco para hide.bs.modal si no existe ya
        if (!modalElement.hasAttribute('data-focus-managed')) {
            modalElement.addEventListener('hide.bs.modal', (e) => {
                if (this.config.debug) {
                    console.log(`🎯 Manejando foco para modal: ${modalId}`);
                }
                this.handleModalHide(e);
            });
            
            // Marcar como manejado para evitar duplicados
            modalElement.setAttribute('data-focus-managed', 'true');
        }
    },

    /**
     * Agrega event listeners unificados al modal
     * @param {HTMLElement} modalElement - El elemento del modal
     */
    addUnifiedListeners(modalElement) {
        const modalId = modalElement.id;

        // Solo agregar listeners si no han sido agregados ya
        if (modalElement.hasAttribute('data-unified-listeners')) {
            return;
        }

        // Event listener para cuando el modal se está mostrando
        modalElement.addEventListener('show.bs.modal', (e) => {
            if (this.config.debug) {
                console.log(`📖 Modal ${modalId} mostrándose`);
            }
            this.handleModalShow(e);
        });

        // Event listener para cuando el modal se mostró completamente
        modalElement.addEventListener('shown.bs.modal', (e) => {
            if (this.config.debug) {
                console.log(`✅ Modal ${modalId} mostrado completamente`);
            }
            this.handleModalShown(e);
        });

        // Event listener para cuando el modal se está cerrando
        modalElement.addEventListener('hide.bs.modal', (e) => {
            if (this.config.debug) {
                console.log(`🔒 Modal ${modalId} cerrándose`);
            }
            this.handleModalHide(e);
        });

        // Event listener para cuando el modal se cerró completamente
        modalElement.addEventListener('hidden.bs.modal', (e) => {
            if (this.config.debug) {
                console.log(`🚪 Modal ${modalId} cerrado completamente`);
            }
            this.handleModalHidden(e);
        });

        // Marcar como configurado
        modalElement.setAttribute('data-unified-listeners', 'true');
    },

    /**
     * Maneja el evento show.bs.modal
     * @param {Event} event - El evento del modal
     */
    handleModalShow(event) {
        const modal = event.target;
        
        // Remover aria-hidden si existe
        if (this.config.preventAriaHidden) {
            modal.removeAttribute('aria-hidden');
        }

        // Limpiar foco previo
        if (this.config.manageFocus) {
            this.clearPreviousFocus();
        }
    },

    /**
     * Maneja el evento shown.bs.modal
     * @param {Event} event - El evento del modal
     */
    handleModalShown(event) {
        const modal = event.target;
        
        // Asegurar que aria-hidden no esté presente
        if (this.config.preventAriaHidden) {
            modal.removeAttribute('aria-hidden');
        }
    },

    /**
     * Maneja el evento hide.bs.modal
     * @param {Event} event - El evento del modal
     */
    handleModalHide(event) {
        const modal = event.target;
        
        // Manejar foco antes de cerrar
        if (this.config.manageFocus) {
            this.manageFocusBeforeClose(modal);
        }
    },

    /**
     * Maneja el evento hidden.bs.modal
     * @param {Event} event - El evento del modal
     */
    handleModalHidden(event) {
        const modal = event.target;
        
        // Limpiar foco después de cerrar
        if (this.config.manageFocus) {
            this.clearFocusAfterClose();
        }
    },

    /**
     * Maneja el foco antes de cerrar el modal
     * @param {HTMLElement} modal - El elemento del modal
     */
    manageFocusBeforeClose(modal) {
        // Quitar foco de cualquier elemento dentro del modal
        const focusedElement = modal.querySelector(':focus');
        if (focusedElement) {
            focusedElement.blur();
            if (this.config.debug) {
                console.log(`🎯 Foco removido de: ${focusedElement.tagName}.${focusedElement.className}`);
            }
        }

        // Prevenir que aria-hidden se aplique mientras hay foco
        setTimeout(() => {
            if (this.config.preventAriaHidden) {
                modal.removeAttribute('aria-hidden');
            }
        }, 10);
    },

    /**
     * Limpia el foco previo antes de mostrar un modal
     */
    clearPreviousFocus() {
        const activeElement = document.activeElement;
        if (activeElement && activeElement !== document.body) {
            activeElement.blur();
            if (this.config.debug) {
                console.log(`🎯 Foco previo removido de: ${activeElement.tagName}`);
            }
        }
    },

    /**
     * Limpia el foco después de cerrar un modal
     */
    clearFocusAfterClose() {
        const activeElement = document.activeElement;
        if (activeElement && activeElement !== document.body) {
            activeElement.blur();
            if (this.config.debug) {
                console.log(`🎯 Foco final removido de: ${activeElement.tagName}`);
            }
        }
    },

    /**
     * Configura observer para modales dinámicos
     */
    setupDynamicModalObserver() {
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach((node) => {
                    if (node.nodeType === 1) { // Element node
                        // Si el nodo es un modal
                        if (node.classList && node.classList.contains('modal')) {
                            this.setupModal(node);
                        }
                        // Si el nodo contiene modales
                        const nestedModals = node.querySelectorAll && node.querySelectorAll('.modal');
                        if (nestedModals) {
                            nestedModals.forEach(modal => this.setupModal(modal));
                        }
                    }
                });
            });
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    },

    /**
     * Configura manejo global de foco para prevenir aria-hidden
     */
    setupGlobalFocusManagement() {
        // Observer para interceptar cambios de aria-hidden
        if (this.config.preventAriaHidden) {
            const observer = new MutationObserver((mutations) => {
                mutations.forEach((mutation) => {
                    if (mutation.type === 'attributes' && mutation.attributeName === 'aria-hidden') {
                        const element = mutation.target;
                        if (element.classList.contains('modal') && element.classList.contains('show')) {
                            // Si el modal está visible, no debe tener aria-hidden
                            element.removeAttribute('aria-hidden');
                            if (this.config.debug) {
                                console.log(`🛡️ Interceptado aria-hidden en modal visible: ${element.id}`);
                            }
                        }
                    }
                });
            });

            observer.observe(document.body, {
                attributes: true,
                attributeFilter: ['aria-hidden'],
                subtree: true
            });
        }
    }
};

// Inicializar cuando el DOM esté listo
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => ModalUnified.init());
} else {
    ModalUnified.init();
}

// Exportar para uso global
window.ModalUnified = ModalUnified;

} // Fin del bloque else - evitar redeclaración