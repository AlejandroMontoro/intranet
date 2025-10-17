// Protección contra carga múltiple del script usando IIFE
(function() {
    'use strict';

// Solo ejecutar cargarTablaMenus si estamos en la página de gestión de menús
if (document.getElementById('tablaMenus')) {
    cargarTablaMenus();
}

function cargarTablaMenus() {
    fetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
        method: 'POST',
        body: new URLSearchParams({accion: 'obtener'}),
        credentials: 'include'
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(response => {
        const menus = Array.isArray(response.data) ? response.data : [];
        
        // Organizar menús jerárquicamente
        const menusJerarquicos = organizarMenusJerarquicamente(menus);
        
        let html = `
            <table class="table table-bordered table-hover table-sm align-middle" id="tablaMenusTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><i class="bi bi-diagram-3"></i> Estructura Jerárquica</th>
                        <th><i class="bi bi-ui-checks"></i> Orden</th>
                        <th><i class="bi bi-menu-app"></i> Tipo</th>
                        <th><i class="bi bi-link"></i> URL</th>
                        <th><i class="bi bi-palette"></i> Icono</th>
                        <th><i class="bi bi-toggle-on"></i> Estado</th>
                        <th><i class="bi bi-gear"></i> Acciones</th>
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
            
            // Inicializar tooltips de Bootstrap
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl, {
                    html: true,
                    trigger: 'hover focus'
                });
            });
            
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
            const errorMessage = error.message.includes('JSON') ? 
                'Error en la respuesta del servidor' : 
                'Error al cargar los menús: ' + error.message;
            tablaMenusDiv.innerHTML = `
                <div class="alert alert-danger">${errorMessage}</div>
            `;
        }
    });
}

function abrirModal(id = null) {
    const formData = new FormData();
    formData.append('accion', 'obtener');
    fetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        // Siempre intentar parsear la respuesta JSON, incluso en errores HTTP
        return response.json().then(data => {
            return { data, status: response.status, ok: response.ok };
        });
    })
    .then(response => {
        // Verificar que la respuesta sea exitosa y que data sea un array
        const menusPadre = (response.data && response.data.success && Array.isArray(response.data.data)) 
            ? response.data.data 
            : (Array.isArray(response.data) ? response.data : []);

        if (id) {
            const formDataById = new FormData();
            formDataById.append('accion', 'obtener');
            formDataById.append('id', id);

            fetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
                method: 'POST',
                body: formDataById
            })
            .then(res => res.json())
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
    const menusPrincipales = menusPadre.filter(m => !m.es_submenu || m.menu_padre_id === null || m.menu_padre_id === 0);
    
    modalContent.innerHTML = `
        <div class="modal-header" data-bs-backdrop="static" data-bs-keyboard="false">
            <h5 class="modal-title" id="modalMenuTitle">${menu.id ? '<i class=\'bi bi-pencil-square\'></i> Editar' : '<i class=\'bi bi-plus-circle\'></i> Agregar'} Menú</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form onsubmit="guardarMenu(event)">
            <input type="hidden" name="id" value="${menu.id || ''}">
            <div class="modal-body">
                <div id="alertMenu" class="alert d-none" role="alert"></div>
                
                <!-- Nombre del menú con validación en tiempo real -->
                <div class="mb-3">
                    <label class="form-label">Nombre <span class="text-danger">*</span></label>
                    <input type="text" name="nombre_menu" class="form-control" value="${menu.nombre_menu || ''}" required maxlength="50" 
                           oninput="validarNombreMenu(this); actualizarVistaPreviaMenu()" 
                           onblur="validarNombreMenu(this)">
                    <div id="nombreMenuFeedback" class="invalid-feedback"></div>
                    <div id="nombreMenuValid" class="valid-feedback">Nombre disponible</div>
                </div>
                
                <!-- Checkbox Es submenú -->
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="es_submenu" id="submenuCheck" 
                           ${menu.es_submenu ? 'checked' : ''} 
                           onchange="toggleMenuPadre(); actualizarVistaPreviaMenu()">
                    <label class="form-check-label" for="submenuCheck">
                        <i class="bi bi-diagram-2"></i> ¿Es submenú?
                    </label>
                    <div class="form-text">Si está marcado, debe seleccionar un menú padre</div>
                </div>
                
                <!-- Menú Padre (habilitado solo si es submenú) -->
                <div class="mb-3" id="menuPadreContainer">
                    <label class="form-label">Menú Padre <span id="menuPadreRequired" class="text-danger d-none">*</span></label>
                    <select name="menu_padre_id" class="form-select" id="menuPadreSelect" 
                            onchange="validarMenuPadre(); actualizarVistaPreviaMenu()" 
                            ${!menu.es_submenu ? 'disabled' : ''}>
                        <option value="">-- Seleccione un menú padre --</option>
                        ${menusPrincipales.map(m => `
                            <option value="${m.id}" ${String(menu.menu_padre_id) === String(m.id) ? 'selected' : ''}>
                                <i class="${m.icono || 'bi bi-folder'}"></i> ${m.nombre_menu}
                            </option>
                        `).join('')}
                    </select>
                    <div id="menuPadreFeedback" class="invalid-feedback"></div>
                    <div class="form-text">Solo se muestran menús principales activos</div>
                </div>
                
                <!-- Orden con validación por tipo -->
                <div class="mb-3">
                    <label class="form-label">Orden <span class="text-danger">*</span></label>
                    <input type="number" name="orden" class="form-control" value="${menu.orden || ''}" required min="1" max="999"
                           oninput="validarOrdenMenu(this); actualizarVistaPreviaMenu()" 
                           onblur="validarOrdenMenu(this)">
                    <div id="ordenMenuFeedback" class="invalid-feedback"></div>
                    <div id="ordenMenuValid" class="valid-feedback">Orden disponible</div>
                    <div class="form-text" id="ordenHelp">El orden debe ser único dentro del mismo tipo de menú</div>
                </div>
                
                <!-- URL -->
                <div class="mb-3">
                    <label class="form-label">URL</label>
                    <input type="text" name="data_url" class="form-control" value="${menu.data_url || ''}" 
                           placeholder="./views/archivo.php" oninput="actualizarVistaPreviaMenu()">
                    <div class="form-text">Ruta relativa al archivo de la vista</div>
                </div>
                
                <!-- Icono -->
                <div class="mb-3">
                    <label class="form-label">Icono <i class="bi bi-info-circle" title="Selecciona un icono o escribe la clase manualmente"></i></label>
                    <div class="input-group">
                        <input type="text" name="icono" class="form-control" value="${menu.icono || ''}" 
                               placeholder="bi bi-house" oninput="actualizarVistaPreviaMenu()">
                        <button type="button" class="btn btn-outline-secondary" onclick="mostrarSelectorIconos()">
                            <i class="bi bi-grid-3x3-gap"></i> Seleccionar
                        </button>
                    </div>
                    <div id="iconoPreview" class="mt-2"></div>
                    <div id="selectorIconos" class="mt-3 d-none">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">Seleccionar Icono</h6>
                            </div>
                            <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                                <div class="row g-2" id="iconosGrid">
                                    ${generarIconosComunes()}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Vista previa simplificada -->
                <div class="card mt-3" id="vistaPreviaMenu" style="display: none;">
                    <div class="card-header bg-primary text-white py-2">
                        <h6 class="mb-0"><i class="bi bi-eye me-2"></i>Vista previa del menú</h6>
                    </div>
                    <div class="card-body p-0">
                        <!-- Simulación del menú lateral -->
                        <div class="preview-sidebar-menu" style="background-color: #f8f9fa; padding: 8px 16px; color: #495057; border: 1px solid #dee2e6; border-top: none; border-radius: 0 0 0.375rem 0.375rem;">
                            <div class="d-flex align-items-center">
                                <i id="preview-menu-icon" class="bi bi-circle me-2" style="font-size: 16px;"></i>
                                <span id="preview-menu-text" style="font-size: 14px;">Nombre del menú</span>
                                <i id="preview-submenu-indicator" class="bi bi-chevron-right ms-auto" style="font-size: 12px; display: none;"></i>
                            </div>
                            <div id="preview-parent-info" class="mt-1" style="font-size: 12px; color: #6c757d; display: none;">
                                <i class="bi bi-arrow-return-right me-1"></i>
                                <span>Submenú de: <span id="preview-parent-name"></span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary" id="btnGuardarMenu">
                    <i class="bi bi-save"></i> Guardar
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Cancelar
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

// Nueva función para manejar el toggle del menú padre
function toggleMenuPadre() {
    const submenuCheck = document.getElementById('submenuCheck');
    const menuPadreSelect = document.getElementById('menuPadreSelect');
    const menuPadreRequired = document.getElementById('menuPadreRequired');
    const ordenHelp = document.getElementById('ordenHelp');
    
    if (!submenuCheck || !menuPadreSelect) return;
    
    const esSubmenu = submenuCheck.checked;
    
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
            menuPadreSelect.innerHTML = '<option value="">-- Seleccione un menú padre --</option>';
        }
    }
    
    // Actualizar texto de ayuda para el orden
    if (ordenHelp) {
        if (esSubmenu) {
            ordenHelp.textContent = 'El orden debe ser único entre submenús del mismo menú padre';
        } else {
            ordenHelp.textContent = 'El orden debe ser único entre menús principales';
        }
    }
    
    // Validar menú padre si es necesario
    validarMenuPadre();
    
    // Revalidar orden con el nuevo contexto
    const ordenInput = document.querySelector('input[name="orden"]');
    if (ordenInput && ordenInput.value) {
        validarOrdenMenu(ordenInput);
    }
}

// Función para cargar menús padre disponibles
function cargarMenusPadre() {
    const menuPadreSelect = document.getElementById('menuPadreSelect');
    if (!menuPadreSelect) return;
    
    // Obtener el ID del menú actual (si estamos editando)
    const menuActualId = document.querySelector('input[name="id"]').value;
    
    // Hacer petición para obtener todos los menús
    const formData = new FormData();
    formData.append('accion', 'obtener');
    
    fetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.data) {
            // Filtrar solo menús principales (que no son submenús)
            const menusPrincipales = data.data.filter(menu => 
                (!menu.es_submenu || menu.menu_padre_id === null || menu.menu_padre_id === 0) &&
                menu.id != menuActualId // Excluir el menú actual para evitar auto-referencia
            );
            
            // Limpiar opciones actuales
            menuPadreSelect.innerHTML = '<option value="">-- Seleccione un menú padre --</option>';
            
            // Agregar opciones de menús principales
            menusPrincipales.forEach(menu => {
                const option = document.createElement('option');
                option.value = menu.id;
                option.textContent = menu.nombre_menu;
                menuPadreSelect.appendChild(option);
            });
            
            // Si no hay menús principales disponibles
            if (menusPrincipales.length === 0) {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = 'No hay menús principales disponibles';
                option.disabled = true;
                menuPadreSelect.appendChild(option);
            }
        }
    })
    .catch(error => {
        console.error('Error cargando menús padre:', error);
        // En caso de error, mostrar mensaje
        menuPadreSelect.innerHTML = '<option value="">Error cargando menús padre</option>';
    });
}

// Nueva función para validar nombre de menú en tiempo real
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
    
    fetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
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

// Nueva función para validar orden de menú
function validarOrdenMenu(input) {
    const orden = parseInt(input.value);
    const menuId = document.querySelector('input[name="id"]').value;
    const esSubmenu = document.getElementById('submenuCheck').checked;
    const menuPadreId = document.getElementById('menuPadreSelect').value;
    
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
    
    fetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Si la respuesta es exitosa, verificar si está disponible
            if (data.data && data.data.disponible) {
                mostrarExitoCampo(input, 'ordenMenuValid');
            } else {
                const tipoMenu = esSubmenu ? 'submenús del mismo menú padre' : 'menús principales';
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

// Nueva función para validar menú padre
function validarMenuPadre() {
    const submenuCheck = document.getElementById('submenuCheck');
    const menuPadreSelect = document.getElementById('menuPadreSelect');
    
    if (!submenuCheck || !menuPadreSelect) return;
    
    // Limpiar estados previos
    menuPadreSelect.classList.remove('is-valid', 'is-invalid');
    
    const esSubmenu = submenuCheck.checked;
    const menuPadreId = menuPadreSelect.value;
    
    if (esSubmenu) {
        if (!menuPadreId) {
            mostrarErrorCampo(menuPadreSelect, 'menuPadreFeedback', 'Debe seleccionar un menú padre para los submenús');
        } else {
            menuPadreSelect.classList.add('is-valid');
        }
    } else {
        // Si no es submenú, limpiar cualquier error
        menuPadreSelect.classList.remove('is-invalid');
    }
}

// Funciones auxiliares para mostrar estados de validación
function mostrarErrorCampo(input, feedbackId, mensaje) {
    input.classList.remove('is-valid');
    input.classList.add('is-invalid');
    const feedback = document.getElementById(feedbackId);
    if (feedback) {
        feedback.textContent = mensaje;
    }
}

function mostrarExitoCampo(input, validId) {
    input.classList.remove('is-invalid');
    input.classList.add('is-valid');
}

function actualizarVistaPreviaMenu() {
    // Obtener elementos del formulario usando los nombres correctos de renderModal
    const nombreInput = document.querySelector('input[name="nombre_menu"]');
    const submenuCheck = document.getElementById('submenuCheck');
    const iconoInput = document.querySelector('input[name="icono"]');
    const menuPadreSelect = document.getElementById('menuPadreSelect');
    
    const nombre = nombreInput?.value?.trim() || '';
    const esSubmenu = submenuCheck?.checked || false;
    const icono = iconoInput?.value?.trim() || '';
    const menuPadreText = menuPadreSelect?.options[menuPadreSelect.selectedIndex]?.text || '';
    
    // Elementos de la nueva vista previa
    const previewDiv = document.getElementById('vistaPreviaMenu');
    const previewIcon = document.getElementById('preview-menu-icon');
    const previewText = document.getElementById('preview-menu-text');
    const previewSubmenuIndicator = document.getElementById('preview-submenu-indicator');
    const previewParentInfo = document.getElementById('preview-parent-info');
    const previewParentName = document.getElementById('preview-parent-name');
    
    if (!previewDiv) return;
    
    // Mostrar vista previa solo si hay nombre
    if (nombre) {
        previewDiv.style.display = 'block';
        
        // Actualizar icono
        if (previewIcon) {
            previewIcon.className = (icono || 'bi bi-circle') + ' me-2';
            previewIcon.style.fontSize = '16px';
        }
        
        // Actualizar texto del menú
        if (previewText) {
            previewText.textContent = nombre;
        }
        
        // Manejar indicador de submenú y información del padre
        if (esSubmenu) {
            // Es un submenú - no mostrar indicador de chevron
            if (previewSubmenuIndicator) {
                previewSubmenuIndicator.style.display = 'none';
            }
            
            // Mostrar información del menú padre si está seleccionado
            if (menuPadreText && menuPadreText !== '-- Seleccione un menú padre --' && previewParentInfo && previewParentName) {
                previewParentInfo.style.display = 'block';
                previewParentName.textContent = menuPadreText;
            } else if (previewParentInfo) {
                previewParentInfo.style.display = 'none';
            }
        } else {
            // Es un menú principal - mostrar indicador de que puede tener submenús
            if (previewSubmenuIndicator) {
                previewSubmenuIndicator.style.display = 'inline';
            }
            
            // Ocultar información del menú padre
            if (previewParentInfo) {
                previewParentInfo.style.display = 'none';
            }
        }
        
        // Actualizar también el preview del icono en el selector si existe
        const iconoPreviewDiv = document.getElementById('iconoPreview');
        if (iconoPreviewDiv) {
            if (icono) {
                iconoPreviewDiv.innerHTML = `<i class="${icono}" style="font-size:1.5rem;"></i>`;
            } else {
                iconoPreviewDiv.innerHTML = '';
            }
        }
        
    } else {
        previewDiv.style.display = 'none';
    }
}


function guardarMenu(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('accion', 'guardar');

    fetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        // Siempre intentar parsear la respuesta JSON, incluso en errores HTTP
        return response.json().then(data => {
            return { data, status: response.status, ok: response.ok };
        });
    })
    .then(result => {
        const { data, status, ok } = result;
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
                if (data.message.includes('orden ya existe')) {
                    errorType = 'warning';
                    errorMessage = data.message + '\n\nSugerencia: Verifique el orden asignado y elija un número diferente para este nivel jerárquico.';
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
        ModalHandler.error('Error al guardar el menú.');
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
            
            fetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
                method: 'POST',
                body: formDataOriginal
            })
            .then(response => {
                // Siempre intentar parsear la respuesta JSON, incluso en errores HTTP
                return response.json().then(data => {
                    return { data, status: response.status, ok: response.ok };
                });
            })
            .then(result => {
                const { data, status, ok } = result;
                if (data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('modalMenu')).hide();
                    cargarTablaMenus();
                    ModalHandler.success(data.message || 'Menú actualizado correctamente');
                } else {
                    ModalHandler.error(data.message || 'Error al guardar el menú.');
                }
            })
            .catch(error => {
                ModalHandler.error('Error al guardar el menú.');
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
            'Confirmar Eliminación', 
            '¿Estás seguro de que deseas eliminar este menú?<br><small class="text-muted">Esta acción no se puede deshacer.</small>', 
            'warning', 
            function() {
                const formData = new FormData();
                formData.append('accion', 'eliminar');
                formData.append('id', id);

                fetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
                    method: 'POST',
                    body: formData,
                    credentials: 'include'
                })
                .then(response => {
                    // Siempre intentar parsear la respuesta JSON, incluso en errores HTTP
                    return response.json().then(data => {
                        return { data, status: response.status, ok: response.ok };
                    });
                })
                .then(result => {
                    const { data, status, ok } = result;
                    
                    if (data.success) {
                        cargarTablaMenus();
                        if (typeof ModalHandler !== 'undefined') {
                            ModalHandler.success(data.message || 'Menú eliminado correctamente');
                        } else {
                            alert(data.message || 'Menú eliminado correctamente');
                        }
                    } else {
                        // Manejo específico de errores
                        let errorMessage = data.message || 'Error al eliminar el menú';
                        let errorType = 'error';
                        
                        // Personalizar mensaje según el tipo de error
                        if (data.message && data.message.includes('submenús asociados')) {
                            errorType = 'warning';
                            errorMessage = data.message + '\n\nSugerencia: Elimine primero todos los submenús antes de eliminar el menú principal.';
                        }
                        
                        if (typeof ModalHandler !== 'undefined') {
                            if (errorType === 'warning') {
                                ModalHandler.warning(errorMessage);
                            } else {
                                ModalHandler.error(errorMessage);
                            }
                        } else {
                            alert(errorMessage);
                        }
                    }
                })
                .catch(error => {
                    console.error('Error al eliminar menú:', error);
                    if (typeof ModalHandler !== 'undefined') {
                        ModalHandler.error('Error al eliminar el menú: ' + error.message);
                    } else {
                        alert('Error al eliminar el menú: ' + error.message);
                    }
                });
            }
        );
    } else {
        // Fallback simple
        if (confirm('¿Estás seguro de que deseas eliminar este menú?')) {
            const formData = new FormData();
            formData.append('accion', 'eliminar');
            formData.append('id', id);

            fetch(window.BASE_URL + 'controllers/GestionMenusController.php', {
                method: 'POST',
                body: formData,
                credentials: 'include'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    cargarTablaMenus();
                    alert(data.message || 'Menú eliminado correctamente');
                } else {
                    alert(data.message || 'Error al eliminar el menú');
                }
            })
            .catch(error => {
                console.error('Error al eliminar menú:', error);
                alert('Error al eliminar el menú');
            });
        }
    }
}

// Funciones para el selector de iconos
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

function actualizarVistaPrevia() {
    const inputIcono = document.getElementById('iconoMenu');
    const previewIcono = document.getElementById('previewIcono');
    
    if (inputIcono && previewIcono) {
        const icono = inputIcono.value.trim();
        if (icono) {
            previewIcono.innerHTML = `<i class="${icono}" style="font-size: 1.2rem;"></i>`;
        } else {
            previewIcono.innerHTML = '<span class="text-muted">Sin icono</span>';
        }
    }
}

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

function mostrarSelectorIconos() {
    const selector = document.getElementById('selectorIconos');
    if (selector) {
        selector.classList.toggle('d-none');
    }
}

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
        const tipoMenu = menu.nivel === 0 ? 
            `<small class="badge ${colores.bg} text-white px-2 py-1" style="font-size: 0.7rem;">Principal</small>` : 
            `<small class="badge ${colores.bg} text-white px-2 py-1" style="font-size: 0.7rem;">Submenú Nv.${menu.nivel + 1}</small>`;
        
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
                    ${menu.icono ? `<i class='${menu.icono} fs-5'></i>` : '<span class="text-muted">-</span>'}
                </td>
                <td class="text-center">
                    <span class="d-inline-flex align-items-center">
                        <span class="rounded-circle me-2" 
                              style="width: 10px; height: 10px; background-color: ${menu.estatus === 'A' ? '#28a745' : '#dc3545'};" 
                              title="${menu.estatus === 'A' ? 'Activo' : 'Inactivo'}"></span>
                        <small class="text-muted">${menu.estatus === 'A' ? 'Activo' : 'Inactivo'}</small>
                    </span>
                </td>
                <td>
                    <div class="d-flex gap-1 justify-content-center">
                        <i class="bi bi-pencil text-primary fs-5 cursor-pointer action-icon" 
                           onclick="abrirModal(${menu.id})" 
                           data-bs-toggle="tooltip" 
                           title="Editar ${menu.nombre_menu}"></i>
                        <i class="bi bi-trash text-danger fs-5 cursor-pointer action-icon" 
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
window.abrirModal = abrirModal;
window.guardarMenu = guardarMenu;
window.eliminarMenu = eliminarMenu;

})(); // Fin de la IIFE
