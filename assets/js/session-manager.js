/**
 * Gestor de Sesiones - Intranet
 * Maneja la verificación automática de sesiones, alertas de expiración y keep-alive
 */

class SessionManager {
    constructor() {
        this.sessionTimeout = null;
        this.warningTimer = null;
        this.checkTimer = null;
        this.isWarningShown = false;
        const baseRaw = (typeof window !== 'undefined' && window.BASE_URL) ? window.BASE_URL : '/';
        const base = baseRaw.endsWith('/') ? baseRaw : (baseRaw + '/');
        this.config = {
            sessionTimeoutMinutes: 60,
            warningMinutes: 5,
            checkInterval: 60000,
            // Endpoint que actualiza la actividad de sesión
            keepAliveUrl: base + 'keep_alive.php',
            // Endpoint de verificación detallada de sesión
            checkUrl: base + 'api/session_check.php',
            logoutUrl: base + 'controllers/logout.php',
            loginUrl: base + 'views/auth/login.php'
        };
        
        this.init();
    }

    /**
     * Inicializa el gestor de sesiones
     */
    init() {
        this.loadConfig();
        this.createSessionModal();
        this.setupEventListeners();
        this.startSessionTimer();
        this.startPeriodicCheck();
        
        // Inicialización completada
    }

    /**
     * Carga la configuración desde el DOM o usa valores por defecto
     */
    loadConfig() {
        // Intentar obtener configuración desde el body
        const bodyTimeout = document.body.getAttribute('data-session-timeout');
        if (bodyTimeout) {
            this.config.sessionTimeoutMinutes = parseInt(bodyTimeout) / 60;
        }

        // Intentar obtener desde meta tags
        const metaTimeout = document.querySelector('meta[name="session-timeout"]');
        if (metaTimeout) {
            this.config.sessionTimeoutMinutes = parseInt(metaTimeout.content);
        }

        // Calcular tiempo de advertencia dinámicamente
        this.calculateDynamicWarningTime();
        
        // Ajustar frecuencia de verificación según duración de sesión
        this.adjustCheckInterval();

        // Calcular tiempos en milisegundos
        this.config.sessionTimeoutMs = this.config.sessionTimeoutMinutes * 60 * 1000;
        this.config.warningTimeMs = this.config.sessionTimeoutMs - (this.config.warningMinutes * 60 * 1000);
    }

    /**
     * Calcula el tiempo de advertencia dinámicamente basado en la duración de la sesión
     */
    calculateDynamicWarningTime() {
        const sessionMinutes = this.config.sessionTimeoutMinutes;
        
        if (sessionMinutes <= 5) {
            // Para sesiones de 5 minutos o menos: advertir 1 minuto antes
            this.config.warningMinutes = 1;
        } else if (sessionMinutes <= 10) {
            // Para sesiones de 6-10 minutos: advertir 2 minutos antes
            this.config.warningMinutes = 2;
        } else if (sessionMinutes <= 20) {
            // Para sesiones de 11-20 minutos: advertir 3 minutos antes
            this.config.warningMinutes = 3;
        } else if (sessionMinutes <= 30) {
            // Para sesiones de 21-30 minutos: advertir 5 minutos antes
            this.config.warningMinutes = 5;
        } else {
            // Para sesiones más largas: advertir 10 minutos antes
            this.config.warningMinutes = 10;
        }

        // Salvaguarda: asegurar que el tiempo de advertencia sea menor al total de sesión
        if (this.config.warningMinutes >= sessionMinutes) {
            this.config.warningMinutes = Math.max(1, Math.floor(sessionMinutes - 1));
        }
    }

    /**
     * Ajusta la frecuencia de verificación según la duración de la sesión
     */
    adjustCheckInterval() {
        const sessionMinutes = this.config.sessionTimeoutMinutes;
        
        if (sessionMinutes <= 5) {
            // Para sesiones muy cortas: verificar cada 30 segundos
            this.config.checkInterval = 30000;
        } else if (sessionMinutes <= 10) {
            // Para sesiones cortas: verificar cada 45 segundos
            this.config.checkInterval = 45000;
        } else {
            // Para sesiones normales: verificar cada minuto
            this.config.checkInterval = 60000;
        }
    }

    /**
     * Crea el modal de advertencia de sesión si no existe
     */
    createSessionModal() {
        if (document.getElementById('sessionModal')) {
            return; // Ya existe
        }

        // Definir textos usando I18N o fallbacks
        const title = 'Sesión a punto de expirar';
        const bodyText = 'Tu sesión expirará en <strong id="sessionCountdown">5:00</strong> minutos.';
        const questionText = '¿Deseas mantener tu sesión activa?';
        const keepAliveText = 'Seguir conectado';
        const logoutText = 'Cerrar sesión';

        const modalHtml = `
            <div class="modal fade" data-bs-backdrop="static" data-bs-keyboard="false" id="sessionModal" tabindex="-1" aria-labelledby="sessionModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header bg-warning text-dark">
                            <h5 class="modal-title" id="sessionModalLabel">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                ${title}
                            </h5>
                        </div>
                        <div class="modal-body">
                            <p class="mb-3">${bodyText}</p>
                            <p class="mb-0 text-muted">${questionText}</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" id="logoutNow" class="btn btn-outline-danger">${logoutText}</button>
                            <button type="button" id="keepSessionAlive" class="btn btn-success">
                                <i class="bi bi-arrow-clockwise me-1"></i>
                                ${keepAliveText}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHtml);
    }

    /**
     * Configura los event listeners
     */
    setupEventListeners() {
        // Eventos que resetean el timer de sesión
        const resetEvents = ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart', 'click', 'keydown'];
        resetEvents.forEach(event => {
            document.addEventListener(event, () => this.resetSessionTimer(), true);
        });

        // Botón para mantener sesión activa
        document.addEventListener('click', (e) => {
            if (e.target.id === 'keepSessionAlive' || e.target.closest('#keepSessionAlive')) {
                this.keepSessionAlive();
            }
            
            if (e.target.id === 'logoutNow' || e.target.closest('#logoutNow')) {
                this.logout();
            }
        });

        // Detectar cuando la ventana pierde/gana foco
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                this.checkSessionStatus();
            }
        });

        window.addEventListener('focus', () => {
            this.checkSessionStatus();
        });
    }

    /**
     * Inicia el timer de sesión
     */
    startSessionTimer() {
        this.resetSessionTimer();
    }

    /**
     * Resetea el timer de sesión
     */
    resetSessionTimer(force = false) {
        // Si el modal de advertencia está visible, no reiniciar automáticamente por actividad
        if (this.isWarningShown && !force) {
            return;
        }

        // Limpiar timers existentes
        this.clearTimers();
        this.isWarningShown = false;

        // Ocultar modal si está visible
        const modal = bootstrap.Modal.getInstance(document.getElementById('sessionModal'));
        if (modal) {
            modal.hide();
        }

        // Configurar timer de advertencia
        this.warningTimer = setTimeout(() => {
            this.showWarning();
        }, this.config.warningTimeMs);

        // Configurar timer de logout automático
        this.sessionTimeout = setTimeout(() => {
            this.logout();
        }, this.config.sessionTimeoutMs);

        // Timer de sesión reseteado
    }

    /**
     * Muestra la advertencia de expiración de sesión
     */
    showWarning() {
        if (this.isWarningShown) return;
        
        this.isWarningShown = true;
        const modal = new bootstrap.Modal(document.getElementById('sessionModal'));
        modal.show();
        
        // Iniciar countdown
        this.startCountdown();
        
        // Mostrando advertencia de expiración de sesión
    }

    /**
     * Inicia el countdown en el modal
     */
    startCountdown() {
        const countdownElement = document.getElementById('sessionCountdown');
        let timeLeft = this.config.warningMinutes * 60; // en segundos

        const updateCountdown = () => {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            countdownElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft <= 0) {
                this.logout();
                return;
            }
            
            timeLeft--;
            setTimeout(updateCountdown, 1000);
        };

        updateCountdown();
    }

    /**
     * Mantiene la sesión activa
     */
    async keepSessionAlive() {
        try {
            const response = await fetch(this.config.keepAliveUrl, {
                method: 'GET',
                credentials: 'same-origin'
            });
            if (response.ok) {
                // Reiniciar explícitamente el timer aunque el modal esté visible
                this.resetSessionTimer(true);
                // Sesión mantenida activa
                // Ocultar modal si Bootstrap está disponible
                if (window.bootstrap && typeof window.bootstrap.Modal === 'function') {
                    const modal = window.bootstrap.Modal.getInstance(document.getElementById('sessionModal'));
                    if (modal) modal.hide();
                }
            } else {
                // Si el servidor indica no autorizado, forzar logout
                if (response.status === 401) {
                    // Sesión inválida detectada durante keep-alive
                    this.logout();
                } else {
                    // Keep-alive respondió con estado no esperado
                }
            }
        } catch (error) {
            // No forzar logout por errores de red esporádicos
            console.error('Error de red en keep-alive:', error);
            // Intentar verificación de sesión para confirmar estado
            this.checkSessionStatus();
        }
    }

    /**
     * Verifica el estado de la sesión en el servidor
     */
    async checkSessionStatus() {
        try {
            const response = await fetch(this.config.checkUrl, {
                method: 'GET',
                credentials: 'same-origin'
            });
            if (!response.ok) {
                // Solo forzar logout en estados claramente de sesión inválida
                if (response.status === 401 || response.status === 403) {
                    this.logout();
                } else {
                    // No cerrar sesión por errores transitorios del servidor o red
                    console.warn('Verificación de sesión no OK:', response.status);
                }
                return;
            }
            let data = null;
            try {
                data = await response.json();
            } catch (e) {
                // Evitar logout si la respuesta no es JSON pero el estado fue OK
                console.warn('Respuesta de verificación no JSON:', e);
                return;
            }
            if (!data) {
                // Sin datos, asumir válido y reintentar en el siguiente ciclo
                return;
            }
            if (data.authenticated === false || data.code === 'SESSION_EXPIRED') {
                // Sesión no autenticada/expirada
                this.logout();
                return;
            }
            // Ajustar dinámicamente el tiempo de sesión si el servidor lo indica
            if (typeof data.session_timeout_minutes === 'number' && data.session_timeout_minutes > 0) {
                this.config.sessionTimeoutMinutes = data.session_timeout_minutes;
                this.calculateDynamicWarningTime();
                this.adjustCheckInterval();
                this.config.sessionTimeoutMs = this.config.sessionTimeoutMinutes * 60 * 1000;
                this.config.warningTimeMs = this.config.sessionTimeoutMs - (this.config.warningMinutes * 60 * 1000);
                // Reiniciar timers para aplicar la nueva configuración inmediatamente
                this.resetSessionTimer(true);
            }
        } catch (error) {
            // Evitar forzar logout por fallas de red temporales
            console.error('Error de red al verificar sesión:', error);
        }
    }

    /**
     * Inicia verificación periódica de sesión
     */
    startPeriodicCheck() {
        this.checkTimer = setInterval(() => {
            this.checkSessionStatus();
        }, this.config.checkInterval);
    }

    /**
     * Cierra la sesión y redirige
     */
    logout() {
        this.clearTimers();
        // Cerrando sesión
        
        const logoutMsg = 'Cerrando sesión...';
        
        // Mostrar mensaje de carga
        document.body.innerHTML = `
            <div class="d-flex justify-content-center align-items-center vh-100">
                <div class="text-center">
                    <div class="spinner-border text-primary mb-3" role="status">
                        <span class="visually-hidden">${logoutMsg}</span>
                    </div>
                    <p>${logoutMsg}</p>
                </div>
            </div>
        `;
        
        // Redirigir después de un breve delay
        setTimeout(() => {
            window.location.href = this.config.logoutUrl;
        }, 1000);
    }

    /**
     * Limpia todos los timers
     */
    clearTimers() {
        if (this.sessionTimeout) {
            clearTimeout(this.sessionTimeout);
            this.sessionTimeout = null;
        }
        
        if (this.warningTimer) {
            clearTimeout(this.warningTimer);
            this.warningTimer = null;
        }
        
        if (this.checkTimer) {
            clearInterval(this.checkTimer);
            this.checkTimer = null;
        }
    }

    /**
     * Destruye el gestor de sesiones
     */
    destroy() {
        this.clearTimers();
        // SessionManager destruido
    }
}

// Inicializar automáticamente cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    // Solo inicializar si no estamos en la página de login
    if (!window.location.pathname.includes('login.php') && 
        !window.location.pathname.includes('password-recovery.php')) {
        window.sessionManager = new SessionManager();
    }
});

// Limpiar al salir de la página
window.addEventListener('beforeunload', function() {
    if (window.sessionManager) {
        window.sessionManager.destroy();
    }
});
