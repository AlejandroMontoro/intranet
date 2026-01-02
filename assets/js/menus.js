// Protección contra carga múltiple del script usando IIFE
(function() {
    'use strict';

    // Normalizar BASE_URL para asegurar barra final y evitar rutas incorrectas
    if (typeof window !== 'undefined') {
        var __baseRaw = window.BASE_URL || '/';
        window.BASE_URL = __baseRaw.endsWith('/') ? __baseRaw : (__baseRaw + '/');
    }

// Solo ejecutar cargarTablaMenus si estamos en la página de gestión de menús
if (document.getElementById('tablaMenus')) {
    cargarTablaMenus();
}

function cargarTablaMenus() {
    standardFetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
        method: 'POST',
        body: new URLSearchParams({accion: 'obtener'})
    })
    .then(response => {
        const menus = Array.isArray(response.data) ? response.data : [];
        
        // Organizar menús jerárquicamente
        const menusJerarquicos = organizarMenusJerarquicamente(menus);
        const H = (window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.table && MESSAGES.configuracion.menus.table.headers) || {};
        
        let html = `
            <table class="table table-bordered table-hover table-sm align-middle" id="tablaMenusTable">
                <thead>
                    <tr>
                        <th>${H.id || '#'}</th>
                        <th><i class="bi bi-diagram-3"></i> ${H.estructura || 'Estructura Jerárquica'}</th>
                        <th><i class="bi bi-ui-checks"></i> ${H.orden || 'Orden'}</th>
                        <th><i class="bi bi-menu-app"></i> ${H.tipo || 'Tipo'}</th>
                        <th><i class="bi bi-link"></i> ${H.url || 'URL'}</th>
                        <th><i class="bi bi-palette"></i> ${H.icono || 'Icono'}</th>
                        <th><i class="bi bi-toggle-on"></i> ${H.estatus || 'Estatus'}</th>
                        <th><i class="bi bi-gear"></i> ${H.acciones || 'Acciones'}</th>
                    </tr>
                </thead>
                <tbody>
                    ${generarFilasJerarquicas(menusJerarquicos)}
                </tbody>
            </table>
        `;
        const tablaMenusDiv = document.getElementById('tablaMenus');
        if (tablaMenusDiv) {
            tablaMenusDiv.innerHTML = html;
            
            // Inicializar tooltips de Bootstrap (si está disponible)
            if (window.bootstrap && typeof bootstrap.Tooltip === 'function') {
                const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                tooltipTriggerList.map(function (tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl, {
                        html: true,
                        trigger: 'hover focus'
                    });
                });
            }
            
            // Inicializar DataTable usando función centralizada
            if (typeof initDataTable !== 'undefined') {
                initDataTable('#tablaMenusTable', {
                    columnDefs: [
                        { targets: -1, orderable: false, className: 'no-sort text-center' }
                    ],
                    order: [[0, 'desc']]
                });
            }
        }
    })
    .catch(error => {
        console.error('Error al cargar menús:', error);
        const tablaMenusDiv = document.getElementById('tablaMenus');
        if (tablaMenusDiv) {
            const errorMessage = error && error.message ? ('Error al cargar los menús: ' + error.message) : 'Error al cargar los menús';
            tablaMenusDiv.innerHTML = `
                <div class="alert alert-danger">${errorMessage}</div>
            `;
        }
    });
}

function abrirModal(id = null) {
    const formData = new FormData();
    formData.append('accion', 'obtener');
    standardFetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
        method: 'POST',
        body: formData
    })
    .then(resp => {
        const menusPadre = (resp && Array.isArray(resp.data)) ? resp.data : [];

        if (id) {
            const formDataById = new FormData();
            formDataById.append('accion', 'obtener');
            formDataById.append('id', id);

            standardFetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
                method: 'POST',
                body: formDataById
            })
            .then(response => {
                 const menuData = (response && response.success) ? response.data : {};
                 renderModal(menuData, menusPadre);
                 inicializarSelectorIconos();
             });
         } else {
             renderModal({}, menusPadre);
             inicializarSelectorIconos();
         }
    });
}

function renderModal(menu = {}, menusPadre = []) {
    const modalContent = document.getElementById('modalContent');
    if (!modalContent) return;
    
    // Filtrar solo menús principales para el selector de menú padre
    const hijosMap = {};
    menusPadre.forEach(m => {
        const pid = m.menu_padre_id;
        if (pid && pid !== 0) {
            if (!hijosMap[pid]) hijosMap[pid] = [];
            hijosMap[pid].push(m);
        }
    });
    const raices = menusPadre.filter(m => !m.menu_padre_id || m.menu_padre_id === 0);
    const listaOrdenada = [];
    const recorrer = (nodo, nivel) => {
        listaOrdenada.push(Object.assign({}, nodo, { nivel }));
        const hijos = hijosMap[nodo.id] || [];
        hijos.forEach(h => recorrer(h, nivel + 1));
    };
    raices.forEach(r => recorrer(r, 0));
    
    modalContent.innerHTML = `
        <div class="modal-header" data-bs-backdrop="static" data-bs-keyboard="false">
            <h5 class="modal-title" id="modalMenuTitle">${menu.id ? '<i class=\'bi bi-pencil\'></i> Editar' : '<i class=\'bi bi-plus-circle\'></i> Agregar'} Menú</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form onsubmit="guardarMenu(event)">
            <input type="hidden" name="id" value="${menu.id || ''}">
            <div class="modal-body">
                <div id="alertMenu" class="alert d-none" role="alert"></div>
                
                <!-- Layout compacto en grid: dos columnas en desktop -->
                <div class="container-fluid">
                    <div class="row g-3">
                        <!-- Columna izquierda -->
                        <div class="col-12 col-md-6">
                            <!-- Nombre del menú con validación en tiempo real -->
                            <div class="mb-2">
                                <label class="form-label">Nombre <span class="text-danger">*</span></label>
                                <input type="text" name="nombre_menu" class="form-control" value="${menu.nombre_menu || ''}" required maxlength="50" 
                                       oninput="validarNombreMenu(this); actualizarVistaPreviaMenu()" 
                                       onblur="validarNombreMenu(this)">
                                <div id="nombreMenuFeedback" class="invalid-feedback"></div>
                                <div id="nombreMenuValid" class="valid-feedback">Nombre disponible</div>
                            </div>

                            <!-- URL -->
                            <div class="mb-2">
                                <label class="form-label">URL</label>
                                <input type="text" name="data_url" class="form-control" value="${menu.data_url || ''}" 
                                       placeholder="./views/archivo.php" oninput="actualizarVistaPreviaMenu()">
                                <div class="form-text">Ruta relativa al archivo de la vista</div>
                            </div>
                        </div>

                        <!-- Columna derecha -->
                        <div class="col-12 col-md-6">
                            <!-- Checkbox Es submenú y Menú Padre -->
                            <div class="mb-2">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="es_submenu" id="submenuCheck" value="1" 
                                           ${menu.es_submenu ? 'checked' : ''} 
                                           onchange="toggleMenuPadre(); actualizarVistaPreviaMenu(); sugerirProximoOrden()">
                                    <label class="form-check-label" for="submenuCheck">
                                        <i class="bi bi-diagram-2"></i> ${(window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.form && MESSAGES.configuracion.menus.form.esSubmenuLabel) || '¿Es submenú?'}
                                    </label>
                                </div>
                                <div id="menuPadreContainer">
                                    <label class="form-label">Menú Padre <span id="menuPadreRequired" class="text-danger d-none">*</span></label>
                                    <select name="menu_padre_id" class="form-select" id="menuPadreSelect" 
                                            onchange="validarMenuPadre(); actualizarVistaPreviaMenu(); sugerirProximoOrden()" 
                                            data-current-parent="${menu.menu_padre_id || ''}" 
                                            ${!menu.es_submenu ? 'disabled' : ''}>
                                        <option value="">${(window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.modal && MESSAGES.configuracion.menus.modal.menuPadreSelectPlaceholder) || '-- Seleccione un menú padre --'}</option>
                                        ${listaOrdenada
                                            .filter(m => String(m.id) !== String(menu.id))
                                            .map(m => `
                                            <option value="${m.id}" ${String(menu.menu_padre_id) === String(m.id) ? 'selected' : ''}>
                                                ${'&nbsp;'.repeat(m.nivel * 4)}${m.nombre_menu}
                                            </option>
                                        `).join('')}
                                    </select>
                                    <div id="menuPadreFeedback" class="invalid-feedback"></div>
                                    <div class="form-text">${(window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.form && MESSAGES.configuracion.menus.form.menusActivosDisponibles) || 'Menús activos disponibles'}</div>
                                </div>
                            </div>

                            <!-- Orden con validación por tipo -->
                            <div class="mb-2">
                                <label class="form-label">Orden <span class="text-danger">*</span></label>
                                <input type="number" name="orden" class="form-control" value="${menu.orden || ''}" required min="1" max="999"
                                       oninput="validarOrdenMenu(this); actualizarVistaPreviaMenu()" 
                                       onblur="validarOrdenMenu(this)">
                                <div id="ordenMenuFeedback" class="invalid-feedback"></div>
                                <div id="ordenMenuValid" class="valid-feedback">Orden disponible</div>
                                <div class="form-text" id="ordenHelp">${(window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.validaciones && MESSAGES.configuracion.menus.validaciones.ordenUnicoGeneric) || 'El orden debe ser único dentro del mismo tipo de menú'}</div>
                            </div>

                            <!-- Icono -->
                            <div class="mb-2">
                                <label class="form-label">Icono</label>
                                <div class="input-group">
                                    <input type="text" name="icono" class="form-control" value="${menu.icono || ''}" 
                                           placeholder="bi bi-house" oninput="actualizarVistaPreviaMenu()">
                                    <button type="button" class="btn btn-outline-secondary" onclick="mostrarSelectorIconos()">
                                        <i class="bi bi-grid-3x3-gap"></i> Seleccionar
                                    </button>
                                </div>
                                <div id="iconoPreview" class="mt-2"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Selector de Iconos (colapsable, fuera del flujo principal) -->
                <div id="selectorIconos" class="mt-2 d-none">
                    <div class="card">
                        <div class="card-header py-2">
                            <h6 class="mb-0">Seleccionar Icono</h6>
                        </div>
                        <div class="card-body" style="max-height: 260px; overflow-y: auto;">
                            <div class="row g-2" id="iconosGrid">
                                ${generarIconosComunes()}
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Vista previa simplificada -->
                <div class="card mt-2" id="vistaPreviaMenu" style="display: none;">
                    <div class="card-header bg-primary text-white py-2">
                        <h6 class="mb-0"><i class="bi bi-eye me-2"></i>${(window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.modal && MESSAGES.configuracion.menus.modal.preview && MESSAGES.configuracion.menus.modal.preview.title) || 'Vista previa'}</h6>
                    </div>
                    <div class="card-body p-0">
                        <!-- Simulación del menú lateral -->
                        <div class="preview-sidebar-menu" style="background-color: #f8f9fa; padding: 8px 16px; color: #495057; border: 1px solid #dee2e6; border-top: none; border-radius: 0 0 0.375rem 0.375rem;">
                            <div class="d-flex align-items-center">
                                <i id="preview-menu-icon" class="bi bi-circle me-2" style="font-size: 16px;"></i>
                                <span id="preview-menu-text" style="font-size: 14px;">${(window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.modal && MESSAGES.configuracion.menus.modal.preview && MESSAGES.configuracion.menus.modal.preview.nombreDefault) || 'Nombre del menú'}</span>
                                <i id="preview-submenu-indicator" class="bi bi-chevron-right ms-auto" style="font-size: 12px; display: none;"></i>
                            </div>
                            <div id="preview-parent-info" class="mt-1" style="font-size: 12px; color: #6c757d; display: none;">
                                <i class="bi bi-arrow-return-right me-1"></i>
                                <span>${(window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.modal && MESSAGES.configuracion.menus.modal.preview && MESSAGES.configuracion.menus.modal.preview.submenuDePrefix) || 'Submenú de:'} <span id="preview-parent-name"></span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary" id="btnGuardarMenu">
                    <i class="bi bi-save"></i> ${(window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.modal && MESSAGES.configuracion.menus.modal.btnGuardar) || (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.accionGuardar) || 'Guardar'}
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> ${(window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.modal && MESSAGES.configuracion.menus.modal.btnCancelar) || (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.accionCancelar) || 'Cancelar'}
                </button>
            </div>
        </form>
    `;
    
    // Mostrar modal con Bootstrap nativo
    const modalElement = document.getElementById('modalMenu');
    if (modalElement) {
        const modal = new bootstrap.Modal(modalElement, {
            backdrop: 'static',
            keyboard: false
        });
        modal.show();
        
        // Inicializar estado del modal
        setTimeout(() => {
            toggleMenuPadre();
            actualizarVistaPreviaMenu();
            // Sugerir orden al abrir si se está creando o el campo está vacío
            const ordenInputInit = document.querySelector('input[name="orden"]');
            if (ordenInputInit && (!menu.id || !ordenInputInit.value)) {
                sugerirProximoOrden();
            }
            // Marcar cuando el usuario edita manualmente el orden para no sobrescribir
            if (ordenInputInit) {
                // Al iniciar el modal, consideramos que el usuario aún NO ha editado en esta sesión
                ordenInputInit.dataset.userEdited = 'false';
                ordenInputInit.addEventListener('input', () => {
                    ordenInputInit.dataset.userEdited = 'true';
                    ordenInputInit.dataset.autoSuggested = 'false';
                });
            }
            
            // Si es edición, validar campos existentes
            if (menu.id) {
                const nombreInput = document.querySelector('input[name="nombre_menu"]');
                const ordenInput = document.querySelector('input[name="orden"]');
                if (nombreInput) validarNombreMenu(nombreInput);
                if (ordenInput) validarOrdenMenu(ordenInput);
            }
        }, 100);
    }
}

// Helper: obtener el select de Menú Padre (soporta modal y vista estática)
/**
 * Internal helper: obtiene el `select` de menú padre.
 * Compatibilidad: funciona tanto dentro del modal como en vistas estáticas.
 */
function getMenuPadreSelect() {
    return document.getElementById('menuPadreSelect') || document.getElementById('menuPadre');
}

/**
 * Internal helper: detecta si el formulario está marcado como submenú.
 * Compatibilidad: soporta modal y posibles vistas estáticas.
 */
function isSubmenu() {
    const submenuCheck = document.getElementById('submenuCheck');
    if (submenuCheck) return !!submenuCheck.checked;
    const tipoMenu = document.getElementById('tipoMenu');
    return tipoMenu ? tipoMenu.value === 'submenu' : false;
}

/**
 * Internal UI: habilita/deshabilita el selector de menú padre según `es_submenu`.
 * También actualiza el texto de ayuda y revalida el orden.
 */
function toggleMenuPadre() {
    const menuPadreSelect = getMenuPadreSelect();
    const menuPadreRequired = document.getElementById('menuPadreRequired');
    const ordenHelp = document.getElementById('ordenHelp');
    
    if (!menuPadreSelect) return;
    
    const esSubmenu = isSubmenu();
    
    // Habilitar/deshabilitar selector de menú padre
    menuPadreSelect.disabled = !esSubmenu;
    
    // Mostrar/ocultar indicador de campo requerido
    if (menuPadreRequired) {
        if (esSubmenu) {
            menuPadreRequired.classList.remove('d-none');
            // Cargar menús padre cuando se habilita
            cargarMenusPadre();
        } else {
            menuPadreRequired.classList.add('d-none');
            // Limpiar selección si no es submenú
            menuPadreSelect.value = '';
            // Limpiar opciones excepto la primera
            menuPadreSelect.innerHTML = `<option value="">${(window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.modal && MESSAGES.configuracion.menus.modal.menuPadreSelectPlaceholder) || '-- Seleccione un menú padre --'}</option>`;
        }
    }
    
    // Actualizar texto de ayuda para el orden
    if (ordenHelp) {
        if (esSubmenu) {
            ordenHelp.textContent = (window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.validaciones && MESSAGES.configuracion.menus.validaciones.ordenUnicoSubmenusPadre) || 'El orden debe ser único entre submenús del mismo menú padre';
        } else {
            ordenHelp.textContent = (window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.validaciones && MESSAGES.configuracion.menus.validaciones.ordenUnicoPrincipales) || 'El orden debe ser único entre menús principales';
        }
    }
    
    // Validar menú padre si es necesario
    validarMenuPadre();
    
    // Revalidar orden con el nuevo contexto
    const ordenInput = document.querySelector('input[name="orden"]');
    if (ordenInput && ordenInput.value) {
        validarOrdenMenu(ordenInput);
    }
    // Intentar sugerir orden si el campo aún está vacío
    if (ordenInput && !ordenInput.value) {
        sugerirProximoOrden();
    }
}

// Función para cargar menús padre disponibles
function cargarMenusPadre() {
    const menuPadreSelect = getMenuPadreSelect();
    if (!menuPadreSelect) return;
    
    // Obtener el ID del menú actual (si estamos editando)
    const menuActualId = document.querySelector('input[name="id"]').value;
    // Obtener el padre actual si existe (establecido en renderModal)
    const padreActualAttr = menuPadreSelect.getAttribute('data-current-parent');
    const padreActualId = padreActualAttr ? String(padreActualAttr) : '';
    
    // Hacer petición para obtener todos los menús
    const formData = new FormData();
    formData.append('accion', 'obtener');
    
    standardFetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
        method: 'POST',
        body: formData
    })
    .then(data => {
        if (data.success && data.data) {
            const todos = data.data.slice();
            const hijosMap = {};
            todos.forEach(m => {
                const pid = m.menu_padre_id;
                if (pid && pid !== 0) {
                    if (!hijosMap[pid]) hijosMap[pid] = [];
                    hijosMap[pid].push(m);
                }
            });
            const raices = todos.filter(m => !m.menu_padre_id || m.menu_padre_id === 0);
            const lista = [];
            const recorrer = (nodo, nivel) => {
                lista.push(Object.assign({}, nodo, { nivel }));
                const hijos = hijosMap[nodo.id] || [];
                hijos.forEach(h => recorrer(h, nivel + 1));
            };
            raices.forEach(r => recorrer(r, 0));
            const excluirIds = new Set([String(menuActualId || '')]);
            if (menuActualId) {
                const recolectarDesc = (id) => {
                    const hijos = hijosMap[id] || [];
                    hijos.forEach(h => {
                        excluirIds.add(String(h.id));
                        recolectarDesc(h.id);
                    });
                };
                recolectarDesc(parseInt(menuActualId, 10));
            }
            menuPadreSelect.innerHTML = `<option value="">${(window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.modal && MESSAGES.configuracion.menus.modal.menuPadreSelectPlaceholder) || '-- Seleccione un menú padre --'}</option>`;
            lista
                .filter(m => !excluirIds.has(String(m.id)))
                .forEach(menu => {
                    const option = document.createElement('option');
                    option.value = menu.id;
                    option.innerHTML = `${'&nbsp;'.repeat(menu.nivel * 4)}${menu.nombre_menu}`;
                    menuPadreSelect.appendChild(option);
                });
            
            // Si existe un padre actual y está entre las opciones, seleccionarlo
            if (padreActualId) {
                const exists = Array.from(menuPadreSelect.options).some(opt => String(opt.value) === padreActualId);
                if (exists) {
                    menuPadreSelect.value = padreActualId;
                }
            }

            // Si no hay menús principales disponibles
            if (menuPadreSelect.options.length === 1) {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = 'No hay menús disponibles';
                option.disabled = true;
                menuPadreSelect.appendChild(option);
            }

            // Validar estado después de cargar y (posible) seleccionar
            validarMenuPadre();
        }
    })
    .catch(error => {
        console.error('Error cargando menús padre:', error);
        // En caso de error, mostrar mensaje
        menuPadreSelect.innerHTML = `<option value="">${error && error.message ? error.message : 'Error cargando menús padre'}</option>`;
    });
}

/**
 * Validación en tiempo real del nombre del menú.
 * Realiza verificación de duplicados vía servidor y aplica estilos de feedback.
 */
function validarNombreMenu(input) {
    const nombre = input.value.trim();
    const menuId = document.querySelector('input[name="id"]').value;
    
    // Limpiar estados previos
    input.classList.remove('is-valid', 'is-invalid');
    
    if (!nombre) {
        return;
    }
    
    // Validar longitud
    if (nombre.length < 2) {
        mostrarErrorCampo(input, 'nombreMenuFeedback', 'El nombre debe tener al menos 2 caracteres');
        return;
    }
    
    // Verificar duplicados en el servidor
    const formData = new FormData();
    formData.append('accion', 'validar_nombre');
    formData.append('nombre_menu', nombre);
    if (menuId) formData.append('id', menuId);
    
    standardFetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
        method: 'POST',
        body: formData
    })
    .then(data => {
        if (data.success) {
            // Si la respuesta es exitosa, verificar si está disponible
            if (data.data && data.data.disponible) {
                mostrarExitoCampo(input, 'nombreMenuValid');
            } else {
                mostrarErrorCampo(input, 'nombreMenuFeedback', 'Ya existe un menú con este nombre');
            }
        } else {
            // Si la respuesta es de error, mostrar el mensaje de error
            mostrarErrorCampo(input, 'nombreMenuFeedback', data.message || 'Ya existe un menú con este nombre');
        }
    })
    .catch(error => {
        console.error('Error validando nombre:', error);
    });
}

/**
 * Validación en tiempo real del orden del menú.
 * Considera contexto de submenú/menú principal y padre seleccionado.
 */
function validarOrdenMenu(input) {
    const orden = parseInt(input.value);
    const menuId = document.querySelector('input[name="id"]').value;
    const esSubmenu = isSubmenu();
    const menuPadreSelect = getMenuPadreSelect();
    const menuPadreId = menuPadreSelect ? menuPadreSelect.value : '';
    
    // Limpiar estados previos
    input.classList.remove('is-valid', 'is-invalid');
    
    if (!orden || orden < 1) {
        return;
    }
    
    // Verificar duplicados en el servidor
    const formData = new FormData();
    formData.append('accion', 'validar_orden');
    formData.append('orden', orden);
    formData.append('es_submenu', esSubmenu ? '1' : '0');
    if (esSubmenu && menuPadreId) {
        formData.append('menu_padre_id', menuPadreId);
    }
    if (menuId) formData.append('id', menuId);
    
    standardFetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
        method: 'POST',
        body: formData
    })
    .then(data => {
        if (data.success) {
            // Si la respuesta es exitosa, verificar si está disponible
            if (data.data && data.data.disponible) {
                mostrarExitoCampo(input, 'ordenMenuValid');
            } else {
                const tipoMenu = esSubmenu ? ((window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.validaciones && MESSAGES.configuracion.menus.validaciones.ordenUnicoSubmenusPadre) || 'submenús del mismo menú padre') : ((window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.validaciones && MESSAGES.configuracion.menus.validaciones.ordenUnicoPrincipales) || 'menús principales');
                mostrarErrorCampo(input, 'ordenMenuFeedback', `Ya existe un menú con el orden ${orden} en ${tipoMenu}`);
            }
        } else {
            // Si la respuesta es de error, mostrar el mensaje de error
            mostrarErrorCampo(input, 'ordenMenuFeedback', data.message || 'Ya existe un menú con este orden');
        }
    })
    .catch(error => {
        console.error('Error validando orden:', error);
    });
}

// Sugerencia automática del próximo número de orden
// Calcula el máximo orden en el contexto actual y propone max+1 sin sobrescribir
function sugerirProximoOrden() {
    const ordenInput = document.querySelector('input[name="orden"]');
    if (!ordenInput) return;

    const esSubmenu = isSubmenu();
    const menuPadreSelect = getMenuPadreSelect();
    const menuPadreId = menuPadreSelect ? menuPadreSelect.value : '';

    // Para submenú sin padre seleccionado, no sugerir aún
    if (esSubmenu && !menuPadreId) {
        const ordenHelp = document.getElementById('ordenHelp');
        if (ordenHelp) {
            const base = (window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.validaciones && MESSAGES.configuracion.menus.validaciones.ordenUnicoSubmenusPadre) || 'El orden debe ser único entre submenús del mismo menú padre';
            ordenHelp.textContent = `${base} · Seleccione un menú padre para sugerir`;
        }
        return;
    }

    const fd = new FormData();
    fd.append('accion', 'sugerir_orden');
    if (esSubmenu && menuPadreId) {
        fd.append('menu_padre_id', menuPadreId);
    }

    standardFetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
        method: 'POST',
        body: fd
    })
    .then(resp => {
        if (!resp || resp.success !== true) return;
        const sugeridoRaw = resp.data && resp.data.next_order ? parseInt(resp.data.next_order, 10) : 1;
        const sugerido = isNaN(sugeridoRaw) ? 1 : sugeridoRaw;

        // Actualizar ayuda con sugerencia siempre
        const ordenHelp = document.getElementById('ordenHelp');
        if (ordenHelp) {
            const base = isSubmenu() ?
                ((window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.validaciones && MESSAGES.configuracion.menus.validaciones.ordenUnicoSubmenusPadre) || 'El orden debe ser único entre submenús del mismo menú padre') :
                ((window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.validaciones && MESSAGES.configuracion.menus.validaciones.ordenUnicoPrincipales) || 'El orden debe ser único entre menús principales');
            ordenHelp.textContent = `${base} · Valor sugerido: ${sugerido} (puedes cambiarlo)`;
        }

        // Actualizar el input si el usuario NO ha editado en esta sesión
        const userEdited = ordenInput.dataset.userEdited === 'true';
        if (!userEdited) {
            ordenInput.value = String(sugerido);
            ordenInput.dataset.autoSuggested = 'true';
            // Validar inmediatamente para marcar estado visual
            validarOrdenMenu(ordenInput);
        }
    })
    .catch(error => {
        console.error('Error sugiriendo orden:', error);
    });
}

// Limpieza: sin debounce; mantener comportamiento stock de sugerirProximoOrden

// Nueva función para validar menú padre
/**
 * Validación del selector de menú padre cuando `es_submenu` está activo.
 * Aplica feedback visual y mensajes en el `invalid-feedback` correspondiente.
 */
function validarMenuPadre() {
    const menuPadreSelect = getMenuPadreSelect();
    
    if (!menuPadreSelect) return;
    
    // Limpiar estados previos
    menuPadreSelect.classList.remove('is-valid', 'is-invalid');
    
    const esSubmenu = isSubmenu();
    const menuPadreId = menuPadreSelect.value;
    
    if (esSubmenu) {
        if (!menuPadreId) {
            mostrarErrorCampo(menuPadreSelect, 'menuPadreFeedback', (window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.validaciones && MESSAGES.configuracion.menus.validaciones.debeSeleccionarPadreSubmenu) || 'Debe seleccionar un menú padre para los submenús');
        } else {
            menuPadreSelect.classList.add('is-valid');
        }
    } else {
        // Si no es submenú, limpiar cualquier error
        menuPadreSelect.classList.remove('is-invalid');
    }
}

/**
 * Internal UI helper: marca campo con error y actualiza `invalid-feedback`.
 * Nota: existe una versión global similar en `modal-handler.js`.
 */
function mostrarErrorCampo(input, feedbackId, mensaje) {
    input.classList.remove('is-valid');
    input.classList.add('is-invalid');
    const feedback = document.getElementById(feedbackId);
    if (feedback) {
        feedback.textContent = mensaje;
    }
}

/** Internal UI helper: marca campo como válido (estado de éxito). */
function mostrarExitoCampo(input, validId) {
    input.classList.remove('is-invalid');
    input.classList.add('is-valid');
}

/**
 * Vista previa del menú en el modal.
 * Actualiza icono, texto y sección de padre de forma tolerante si faltan elementos.
 */
function actualizarVistaPreviaMenu() {
    // Inputs: soportar modal y vista estática
    const nombreInput = document.querySelector('input[name="nombre_menu"]') || document.getElementById('nombreMenu');
    const iconoInput = document.querySelector('input[name="icono"]') || document.getElementById('iconoMenu');
    const menuPadreSelect = getMenuPadreSelect();
    const esSubmenu = isSubmenu();
    
    const nombre = nombreInput?.value?.trim() || '';
    const icono = iconoInput?.value?.trim() || '';
    const menuPadreText = menuPadreSelect?.options[menuPadreSelect.selectedIndex]?.text || '';

    // Previews: compatibilidad con IDs de modal y vista
    const previewDiv = document.getElementById('vistaPreviaMenu') || document.getElementById('menuPreviewContainer');
    const previewIcon = document.getElementById('preview-menu-icon') || document.getElementById('previewIcon');
    const previewText = document.getElementById('preview-menu-text') || document.getElementById('previewText');
    const previewSubmenuIndicator = document.getElementById('preview-submenu-indicator') || document.getElementById('previewSubmenuIndicator');
    const previewParentInfo = document.getElementById('preview-parent-info') || document.getElementById('previewSubmenuContainer');
    const previewParentName = document.getElementById('preview-parent-name') || document.getElementById('previewParentName');

    if (!previewDiv) return;

    // Mostrar/Ocultar la vista previa según haya nombre
    if (!nombre) {
        previewDiv.style.display = 'none';
        return;
    }
    previewDiv.style.display = 'block';

    // Actualizar icono
    if (previewIcon) {
        const baseIcon = icono || 'bi bi-circle';
        previewIcon.className = baseIcon + ' me-2';
        // Ajuste opcional de tamaño si el elemento lo soporta
        if (previewIcon.style) {
            previewIcon.style.fontSize = '16px';
        }
    }

    // Actualizar texto del menú
    if (previewText) {
        previewText.textContent = nombre;
    }

    // Manejo de indicador y texto de padre
    if (esSubmenu) {
        if (previewSubmenuIndicator) previewSubmenuIndicator.style.display = 'none';
        if (previewParentInfo) {
            const hasParent = !!menuPadreText && menuPadreText !== ((window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.modal && MESSAGES.configuracion.menus.modal.menuPadreSelectPlaceholder) || '-- Seleccione un menú padre --') && menuPadreText !== ((window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.modal && MESSAGES.configuracion.menus.modal.menuPadreSin) || 'Sin menú padre');
            previewParentInfo.style.display = 'block';
            if (previewParentName) {
                previewParentName.textContent = hasParent ? menuPadreText : ((window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.modal && MESSAGES.configuracion.menus.modal.menuPadreSelectPlaceholder) || 'Seleccione un menú padre');
            }
        }
    } else {
        if (previewSubmenuIndicator) previewSubmenuIndicator.style.display = 'inline';
        if (previewParentInfo) previewParentInfo.style.display = 'none';
    }

    // Vista previa del icono auxiliar (selector de iconos)
    const iconoPreviewInline = document.getElementById('previewIcono') || document.getElementById('iconoPreview');
    if (iconoPreviewInline) {
        iconoPreviewInline.innerHTML = icono ? `<i class="${icono}" style="font-size:1.5rem;"></i>` : '';
    }
}


function guardarMenu(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    // Robustez: asegurar que el ID se incluya siempre en el envío
    const hiddenIdInput = document.querySelector('input[name="id"]');
    const currentId = hiddenIdInput && hiddenIdInput.value ? hiddenIdInput.value : '';
    if (currentId) {
        formData.set('id', currentId);
    }
    // Normalizar envío del checkbox de submenú (browser envía "on" por defecto)
    const submenuCheck = document.getElementById('submenuCheck');
    const esSubmenu = submenuCheck && submenuCheck.checked ? '1' : '0';
    formData.set('es_submenu', esSubmenu);
    formData.append('accion', 'guardar');

    standardFetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
        method: 'POST',
        body: formData
    })
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('modalMenu')).hide();
            cargarTablaMenus();
            ModalHandler.success(data.message || 'Guardado correctamente');
        } else if (data.requires_confirmation) {
            // Mostrar modal de confirmación para duplicados en edición
            mostrarConfirmacionDuplicado(data.message, formData);
        } else {
            // Manejo específico de errores
            let errorMessage = data.message || 'Error desconocido.';
            let errorType = 'error';
            
            // Personalizar mensaje según el tipo de error
            if (data.message) {
                if (data.code === 'DUPLICATE_ORDER' || data.message.includes('orden')) {
                    errorType = 'warning';
                    // Si no hay ID presente, es posible que el envío se haya tratado como creación
                    const sentId = formData.get('id');
                    const idHint = sentId ? '' : '\n\nNota: Detectamos que no se envió el identificador del menú. Si estabas editando, reabre el modal desde el ícono de editar y vuelve a intentar.';
                    errorMessage = (data.message || 'Conflicto de orden') + '\n\nSugerencia: Verifique el orden asignado y elija un número diferente para este nivel jerárquico.' + idHint;
                } else if (data.message.includes('referencia circular')) {
                    errorType = 'warning';
                    errorMessage = data.message + '\n\nSugerencia: Un menú no puede ser padre de sí mismo ni crear ciclos en la jerarquía.';
                } else if (data.message.includes('ya existe')) {
                    errorType = 'warning';
                    errorMessage = data.message + '\n\nSugerencia: Elija un nombre diferente para el menú.';
                }
            }
            
            if (errorType === 'warning') {
                ModalHandler.warning(errorMessage);
            } else {
                ModalHandler.error(errorMessage);
            }
        }
    })
    .catch(error => {
        ModalHandler.error((error && error.message) || (window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.guardar && MESSAGES.configuracion.menus.guardar.errorGeneric) || (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.unknownError) || 'Error');
    });
}

function mostrarConfirmacionDuplicado(mensaje, formDataOriginal) {
    ModalHandler.customConfirm(
        'Nombre Duplicado Detectado',
        mensaje + '\n\n¿Deseas continuar con la edición de todas formas?',
        'Continuar',  // Texto del botón de confirmación
        'Cancelar',   // Texto del botón de cancelar
        'warning',    // Tipo de modal
        () => {
            // Usuario confirmó, agregar flag de confirmación y reenviar
            formDataOriginal.append('confirmar_duplicado', 'true');
            
            standardFetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
                method: 'POST',
                body: formDataOriginal
            })
            .then(data => {
                if (data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('modalMenu')).hide();
                    cargarTablaMenus();
                    ModalHandler.success(data.message || 'Menú actualizado correctamente');
                } else {
                    ModalHandler.error(data.message || (window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.guardar && MESSAGES.configuracion.menus.guardar.errorGeneric) || (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.unknownError) || 'Error');
                }
            })
            .catch(error => {
                ModalHandler.error((error && error.message) || (window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.guardar && MESSAGES.configuracion.menus.guardar.errorGeneric) || (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.unknownError) || 'Error');
            });
        },
        () => {
            // Usuario canceló, no hacer nada
        }
    );
}

function eliminarMenu(id) {
    if (typeof ModalHandler !== 'undefined') {
        ModalHandler.confirm(
            MESSAGES.menus.eliminar.confirmTitle, 
            MESSAGES.menus.eliminar.confirmBody, 
            'warning', 
            function() {
                const formData = new FormData();
                formData.append('accion', 'eliminar');
                formData.append('id', id);

                standardFetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
                    method: 'POST',
                    body: formData
                })
                .then(data => {
                    if (data.success) {
                        cargarTablaMenus();
                        ModalHandler.success(data.message || MESSAGES.menus.eliminar.success);
                    } else {
                        // Manejo específico de errores
                        let errorMessage = data.message || MESSAGES.menus.eliminar.error;
                        let errorType = 'error';
                        
                        // Personalizar mensaje según el tipo de error
                        if (data.message && data.message.includes('submenús asociados')) {
                            errorType = 'warning';
                            errorMessage = data.message + '\n\n' + MESSAGES.menus.eliminar.submenusWarningSuffix;
                        }
                        
                        if (errorType === 'warning') {
                            ModalHandler.warning(errorMessage);
                        } else {
                            ModalHandler.error(errorMessage);
                        }
                    }
                })
                .catch(error => {
                    console.error('Error al eliminar menú:', error);
                    const msg = (error && error.message) ? error.message : MESSAGES.menus.eliminar.error;
                    ModalHandler.error(msg);
                });
            }
        );
    }
}

// Funciones para el selector de iconos
/**
 * Inicializa el selector de iconos en el modal.
 * Pinta el grid con iconos comunes y sincroniza la vista previa.
 */
function inicializarSelectorIconos() {
    // Inicializar el grid de iconos (buscar tanto gridIconos como iconosGrid)
    let gridIconos = document.getElementById('gridIconos') || document.getElementById('iconosGrid');
    if (gridIconos) {
        gridIconos.innerHTML = generarIconosComunes();
    }
    
    // Ocultar el selector de iconos
    const selectorIconos = document.getElementById('selectorIconos');
    if (selectorIconos) {
        selectorIconos.classList.add('d-none');
    }
    
    // Agregar evento para actualizar vista previa del icono
    const inputIcono = document.querySelector('input[name="icono"]') || document.getElementById('iconoMenu');
    if (inputIcono) {
        inputIcono.addEventListener('input', actualizarVistaPreviaIcono);
        actualizarVistaPreviaIcono(); // Actualizar vista previa inicial
    }
}

// La vista previa de iconos se gestiona con `actualizarVistaPreviaIcono()`.

/**
 * Actualiza la vista previa del icono según el contenido del input `icono`.
 * Compatibilidad: soporta IDs de modal y posibles vistas estáticas.
 */
function actualizarVistaPreviaIcono() {
    const inputIcono = document.querySelector('input[name="icono"]') || document.getElementById('iconoMenu');
    const previewIcono = document.getElementById('iconoPreview') || document.getElementById('previewIcono');
    
    if (inputIcono && previewIcono) {
        const icono = inputIcono.value.trim();
        if (icono) {
            previewIcono.innerHTML = `<i class="${icono}" style="font-size: 1.2rem;"></i>`;
        } else {
            previewIcono.innerHTML = '<span class="text-muted">Sin icono</span>';
        }
    }
}

/**
 * Devuelve un grid HTML con un conjunto de iconos frecuentes.
 * Se usa dentro del modal para facilitar selección visual.
 */
function generarIconosComunes() {
    const iconosComunes = [
        'bi bi-house', 'bi bi-house-fill', 'bi bi-speedometer2', 'bi bi-grid',
        'bi bi-people', 'bi bi-people-fill', 'bi bi-person', 'bi bi-person-fill',
        'bi bi-gear', 'bi bi-gear-fill', 'bi bi-list', 'bi bi-list-ul',
        'bi bi-folder', 'bi bi-folder-fill', 'bi bi-file-text', 'bi bi-file-text-fill',
        'bi bi-graph-up', 'bi bi-bar-chart', 'bi bi-pie-chart', 'bi bi-clipboard-data',
        'bi bi-calendar', 'bi bi-calendar-fill', 'bi bi-clock', 'bi bi-clock-fill',
        'bi bi-envelope', 'bi bi-envelope-fill', 'bi bi-telephone', 'bi bi-telephone-fill',
        'bi bi-shield', 'bi bi-shield-fill', 'bi bi-lock', 'bi bi-lock-fill',
        'bi bi-key', 'bi bi-key-fill', 'bi bi-eye', 'bi bi-eye-fill',
        'bi bi-plus-circle', 'bi bi-plus-circle-fill', 'bi bi-pencil', 'bi bi-pencil-fill',
        'bi bi-trash', 'bi bi-trash-fill', 'bi bi-search', 'bi bi-filter',
        'bi bi-download', 'bi bi-upload', 'bi bi-cloud', 'bi bi-cloud-fill',
        'bi bi-star', 'bi bi-star-fill', 'bi bi-heart', 'bi bi-heart-fill',
        'bi bi-bookmark', 'bi bi-bookmark-fill', 'bi bi-tag', 'bi bi-tag-fill',
        'bi bi-cart', 'bi bi-cart-fill', 'bi bi-credit-card', 'bi bi-wallet',
        'bi bi-building', 'bi bi-shop', 'bi bi-bank', 'bi bi-hospital'
    ];
    
    return iconosComunes.map(icono => `
        <div class="col-3 col-md-2">
            <button type="button" class="btn btn-outline-secondary btn-sm w-100 p-2" 
                    onclick="seleccionarIcono('${icono}')" 
                    title="${icono}">
                <i class="${icono}" style="font-size: 1.2rem;"></i>
            </button>
        </div>
    `).join('');
}

/**
 * Alterna la visibilidad del selector de iconos en el modal.
 */
function mostrarSelectorIconos() {
    const selector = document.getElementById('selectorIconos');
    if (selector) {
        selector.classList.toggle('d-none');
    }
}

/**
 * Maneja la selección de un icono desde el grid y actualiza vista previa.
 */
function seleccionarIcono(icono) {
    const inputIcono = document.querySelector('input[name="icono"]') || document.getElementById('iconoMenu');
    if (inputIcono) {
        inputIcono.value = icono;
        actualizarVistaPreviaIcono();
        
        // Ocultar el selector
        const selector = document.getElementById('selectorIconos');
        if (selector) {
            selector.classList.add('d-none');
        }
        
        // También actualizar la vista previa del menú si existe
        if (typeof actualizarVistaPreviaMenu === 'function') {
            actualizarVistaPreviaMenu();
        }
    }
}

// Exponer funciones globalmente para que puedan ser llamadas desde HTML
window.abrirModal = abrirModal;
window.eliminarMenu = eliminarMenu;
window.guardarMenu = guardarMenu;
// Funciones para visualización jerárquica
function organizarMenusJerarquicamente(menus) {
    // Separar menús principales y submenús
    const menusPrincipales = menus.filter(menu => !menu.menu_padre_id);
    const submenus = menus.filter(menu => menu.menu_padre_id);
    
    // Ordenar menús principales por orden
    menusPrincipales.sort((a, b) => parseInt(a.orden) - parseInt(b.orden));
    
    // Función recursiva para agregar submenús
    function agregarSubmenus(menuPadre, nivel = 0) {
        const resultado = [{...menuPadre, nivel}];
        
        // Buscar submenús de este menú padre
        const submenusPadre = submenus
            .filter(submenu => parseInt(submenu.menu_padre_id) === parseInt(menuPadre.id))
            .sort((a, b) => parseInt(a.orden) - parseInt(b.orden));
        
        // Agregar cada submenú y sus posibles sub-submenús
        submenusPadre.forEach(submenu => {
            resultado.push(...agregarSubmenus(submenu, nivel + 1));
        });
        
        return resultado;
    }
    
    // Construir la estructura jerárquica completa
    let menusJerarquicos = [];
    menusPrincipales.forEach(menuPrincipal => {
        menusJerarquicos.push(...agregarSubmenus(menuPrincipal));
    });
    
    return menusJerarquicos;
}

function generarFilasJerarquicas(menusJerarquicos) {
    // Función para generar la ruta completa (breadcrumb) de un menú
    function generarRutaCompleta(menuActual, todosLosMenus) {
        const ruta = [];
        let menuTemp = menuActual;
        
        // Construir la ruta desde el menú actual hasta la raíz
        while (menuTemp) {
            ruta.unshift(menuTemp.nombre_menu);
            if (menuTemp.menu_padre_id) {
                menuTemp = todosLosMenus.find(m => m.id === menuTemp.menu_padre_id);
            } else {
                menuTemp = null;
            }
        }
        
        return ruta;
    }
    
    // Función para generar colores distintivos por nivel
    function obtenerColorPorNivel(nivel) {
        const colores = [
            { bg: 'bg-primary', text: 'text-primary', border: 'border-primary' },      // Nivel 0 - Azul principal
            { bg: 'bg-success', text: 'text-success', border: 'border-success' },      // Nivel 1 - Verde
            { bg: 'bg-info', text: 'text-info', border: 'border-info' },              // Nivel 2 - Azul claro
            { bg: 'bg-warning', text: 'text-warning', border: 'border-warning' },     // Nivel 3 - Amarillo
            { bg: 'bg-secondary', text: 'text-secondary', border: 'border-secondary' } // Nivel 4+ - Gris
        ];
        return colores[Math.min(nivel, colores.length - 1)];
    }
    
    return menusJerarquicos.map((menu, index) => {
        const rutaCompleta = generarRutaCompleta(menu, menusJerarquicos);
        const breadcrumb = rutaCompleta.join(' → ');
        const colores = obtenerColorPorNivel(menu.nivel);
        
        // Indentación visual mejorada
        const indentacion = '&nbsp;'.repeat(menu.nivel * 6);
        
        // Iconos jerárquicos con color
        let iconoJerarquia = '';
        if (menu.nivel === 0) {
            iconoJerarquia = `<i class="bi bi-circle-fill ${colores.text} me-2" style="font-size: 0.6rem;"></i>`;
        } else if (menu.nivel === 1) {
            iconoJerarquia = `<i class="bi bi-dash ${colores.text} me-2"></i>`;
        } else if (menu.nivel === 2) {
            iconoJerarquia = `<span class="${colores.text} me-2" style="font-size: 0.8rem;">└─</span>`;
        } else {
            iconoJerarquia = `<span class="${colores.text} me-2" style="font-size: 0.8rem;">└──</span>`;
        }
        
        // Badge de tipo con más color
        const BADGES = (window.MESSAGES && MESSAGES.configuracion && MESSAGES.configuracion.menus && MESSAGES.configuracion.menus.badges) || (window.MESSAGES && MESSAGES.menuRoles && MESSAGES.menuRoles.badges) || {};
        const principalText = BADGES.principal || 'Principal';
        const submenuText = BADGES.submenu || 'Submenú';
        const tipoMenu = menu.nivel === 0 ? 
            `<small class="badge ${colores.bg} text-white px-2 py-1" style="font-size: 0.7rem;">${principalText}</small>` : 
            `<small class="badge ${colores.bg} text-white px-2 py-1" style="font-size: 0.7rem;">${submenuText} Nv.${menu.nivel + 1}</small>`;
        
        // Clase de fila sin bordes grotescos
        const claseFilaJerarquia = menu.nivel > 0 ? 'table-light' : '';
        
        // Tooltip con información completa
        const tooltipInfo = `Ruta: ${breadcrumb}\\nNivel: ${menu.nivel + 1}\\nOrden: ${menu.orden}\\nTipo: ${menu.nivel === 0 ? 'Menú Principal' : 'Submenú'}`;
        
        return `
            <tr class="${claseFilaJerarquia}" data-bs-toggle="tooltip" data-bs-placement="left" title="${tooltipInfo}">
                <td class="text-center">
                    <small class="badge ${colores.bg} text-white rounded-pill" style="font-size: 0.7rem;">${index + 1}</small>
                </td>
                <td style="padding-left: ${menu.nivel * 15 + 10}px;">
                    ${iconoJerarquia}
                    ${menu.icono ? `<i class='${menu.icono} me-2'></i>` : ''}
                    <span class="fw-medium">${menu.nombre_menu}</span>
                    ${menu.nivel > 0 ? `<br><small class="text-muted" style="font-size: 0.75rem;"><i class="bi bi-signpost me-1"></i>${breadcrumb}</small>` : ''}
                </td>
                <td class="text-center">
                    <small class="text-muted">${menu.orden}</small>
                </td>
                <td class="text-center">${tipoMenu}</td>
                <td>
                    ${menu.data_url ? 
                        `<small class="text-truncate d-inline-block" style="max-width: 150px;" title="${menu.data_url}">${menu.data_url}</small>` : 
                        '<span class="text-muted">-</span>'
                    }
                </td>
                <td class="text-center">
                    ${menu.icono ? `<i class='${menu.icono}'></i>` : '<span class="text-muted">-</span>'}
                </td>
                <td class="text-center">
                    <span class="d-inline-flex align-items-center">
                        ${(function(){
                            const EST = (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.estatus) || {};
                            const activoText = EST.activo || 'Activo';
                            const desactivadoText = EST.desactivado || 'Desactivado';
                            const isActive = menu.estatus === 'A';
                            return `<span class="status-dot ${isActive ? 'status-dot--active' : 'status-dot--disabled'}" title="${isActive ? activoText : desactivadoText}"></span>` +
                                   `<span class="status-dot__label ${isActive ? 'text-success' : 'text-warning'} fw-semibold small">${isActive ? activoText : desactivadoText}</span>`;
                        })()}
                    </span>
                </td>
                <td>
                    <div class="d-flex gap-1 justify-content-center">
                        <i class="bi bi-pencil text-primary cursor-pointer action-icon" 
                           onclick="abrirModal(${menu.id})" 
                           data-bs-toggle="tooltip" 
                           title="Editar ${menu.nombre_menu}"></i>
                        <i class="bi bi-trash text-danger cursor-pointer action-icon" 
                           onclick="eliminarMenu(${menu.id})" 
                           data-bs-toggle="tooltip" 
                           title="Eliminar ${menu.nombre_menu}"></i>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

// Exponer funciones al scope global para uso en HTML
window.mostrarSelectorIconos = mostrarSelectorIconos;
window.seleccionarIcono = seleccionarIcono;
window.actualizarVistaPreviaMenu = actualizarVistaPreviaMenu;
window.toggleMenuPadre = toggleMenuPadre;
window.validarNombreMenu = validarNombreMenu;
window.validarOrdenMenu = validarOrdenMenu;
window.validarMenuPadre = validarMenuPadre;
window.sugerirProximoOrden = sugerirProximoOrden;
window.abrirModal = abrirModal;
window.guardarMenu = guardarMenu;
window.eliminarMenu = eliminarMenu;

})(); // Fin de la IIFE
