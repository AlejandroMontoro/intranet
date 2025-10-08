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
        let html = `
            <table class="table table-hover" id="tablaMenusTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><i class="bi bi-list"></i> Nombre</th>
                        <th><i class="bi bi-ui-checks"></i> Orden</th>
                        <th><i class="bi bi-diagram-2"></i> Menú Padre</th>
                        <th><i class="bi bi-menu-app"></i> Submenú</th>
                        <th><i class="bi bi-link"></i> URL</th>
                        <th><i class="bi bi-palette"></i> Icono</th>
                        <th><i class="bi bi-gear"></i> Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    ${menus.map((menu, i) => `
                        <tr>
                            <td>${i + 1}</td>
                            <td>${menu.icono ? `<i class='${menu.icono}'></i> ` : ''}${menu.nombre_menu}</td>
                            <td>${menu.orden}</td>
                            <td>${menu.menu_padre_nombre || '-'}</td>
                            <td class="text-center">${menu.es_submenu ? '<i class="bi bi-check-lg text-success"></i>' : '<i class="bi bi-x-lg text-danger"></i>'}</td>
                            <td>${menu.data_url || '-'}</td>
                            <td>${menu.icono ? `<i class='${menu.icono}'></i>` : '-'}</td>
                            <td>
                                <div class="d-flex gap-2 justify-content-center">
                                    <i class="bi bi-pencil text-primary fs-5 cursor-pointer action-icon" onclick="abrirModal(${menu.id})" title="Editar"></i>
                                    <i class="bi bi-trash text-danger fs-5 cursor-pointer action-icon" onclick="eliminarMenu(${menu.id})" title="Eliminar"></i>
                                </div>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;
        const tablaMenusDiv = document.getElementById('tablaMenus');
        if (tablaMenusDiv) {
            tablaMenusDiv.innerHTML = html;
            // Inicializar DataTable sin botones de exportación
            if (typeof $ !== 'undefined' && typeof $.fn.DataTable !== 'undefined') {
                $('#tablaMenusTable').DataTable({
                    responsive: true,
                    dom: 'lfrtip',
                    pageLength: 10,
                    processing: true,
                    language: {
                        url: window.BASE_URL + 'assets/libs/datatables/i18n/es-ES.json',
                        processing: '<div class="d-flex justify-content-center align-items-center"><div class="spinner-border text-primary me-2" role="status"><span class="visually-hidden">Cargando...</span></div>Cargando datos...</div>'
                    },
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
    .then(res => res.json())
    .then(response => {
        const menusPadre = response.data;  // Incluir todos los menús (submenús y principales)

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
                 renderModal(response.data, menusPadre);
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
    
    modalContent.innerHTML = `
        <div class="modal-header" data-bs-backdrop="static" data-bs-keyboard="false">
            <h5 class="modal-title" id="modalMenuTitle">${menu.id ? '<i class=\'bi bi-pencil-square\'></i> Editar' : '<i class=\'bi bi-plus-circle\'></i> Agregar'} Menú</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form onsubmit="guardarMenu(event)">
            <input type="hidden" name="id" value="${menu.id || ''}">
            <div class="modal-body">
                <div id="alertMenu" class="alert d-none" role="alert"></div>
                <div class="mb-3">
                    <label class="form-label">Nombre</label>
                    <input type="text" name="nombre_menu" class="form-control" value="${menu.nombre_menu || ''}" required maxlength="50" oninput="actualizarVistaPreviaMenu()">
                </div>
                <div class="mb-3">
                    <label class="form-label">Orden</label>
                    <input type="number" name="orden" class="form-control" value="${menu.orden || ''}" required oninput="actualizarVistaPreviaMenu()">
                </div>
                <div class="mb-3">
                    <label class="form-label">Menú Padre</label>
                    <select name="menu_padre_id" class="form-select" onchange="actualizarVistaPreviaMenu()">
                        <option value="">Ninguno</option>
                        ${menusPadre.map(m => `
                            <option value="${m.id}" ${String(menu.menu_padre_id) === String(m.id) ? 'selected' : ''}>
                                ${m.nombre_menu}
                            </option>
                        `).join('')}
                    </select>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="es_submenu" id="submenuCheck" ${menu.es_submenu ? 'checked' : ''} onchange="actualizarVistaPreviaMenu()">
                    <label class="form-check-label" for="submenuCheck">¿Es submenú?</label>
                </div>
                <div class="mb-3">
                    <label class="form-label">URL</label>
                    <input type="text" name="data_url" class="form-control" value="${menu.data_url || ''}" placeholder="./view/archivo.php" oninput="actualizarVistaPreviaMenu()">
                </div>
                <div class="mb-3">
                    <label class="form-label">Icono <i class="bi bi-info-circle" title="Selecciona un icono o escribe la clase manualmente"></i></label>
                    <div class="input-group">
                        <input type="text" name="icono" class="form-control" value="${menu.icono || ''}" placeholder="bi bi-house" oninput="actualizarVistaPreviaMenu()">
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
                <div id="vistaPreviaMenu" class="alert alert-info d-none">
                    <h6>Vista previa:</h6>
                    <div id="previewMenuText"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Cancelar</button>
            </div>
        </form>
    `;
    
    // Aplicar solución completa para aria-hidden
    const modalElement = document.getElementById('modalMenu');
    if (modalElement) {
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
            // Remover aria-hidden antes de mostrar
            modalElement.removeAttribute('aria-hidden');
            
            // Destruir cualquier instancia previa del modal
            const existingModal = bootstrap.Modal.getInstance(modalElement);
            if (existingModal) {
                existingModal.dispose();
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
                const focusedElement = modalElement.querySelector(':focus');
                if (focusedElement) {
                    focusedElement.blur();
                }
            }, { once: true });

            // Manejar foco cuando el modal se cierra completamente
            modalElement.addEventListener('hidden.bs.modal', function() {
                // Asegurar que no hay elementos con foco problemático
                if (document.activeElement && document.activeElement !== document.body) {
                    document.activeElement.blur();
                }
                // Enfocar el body para evitar conflictos
                document.body.focus();
            }, { once: true });
            
            // Remover focus justo antes de mostrar para evitar conflictos con aria-hidden
            if (document.activeElement && document.activeElement !== document.body) {
                document.activeElement.blur();
            }
            
            modal.show();
            actualizarVistaPreviaMenu();
        }, 50);
    }
}

function actualizarVistaPreviaMenu() {
    const form = document.querySelector('#modalContent form');
    if (!form) return;
    const nombre = form.nombre_menu.value;
    const orden = form.orden.value;
    const menuPadre = form.menu_padre_id.options[form.menu_padre_id.selectedIndex]?.text || '';
    const esSubmenu = form.es_submenu.checked;
    const url = form.data_url.value;
    const icono = form.icono.value;
    let preview = '';
    const iconoPreviewDiv = document.getElementById('iconoPreview');
    if (iconoPreviewDiv) {
        if (icono) {
            iconoPreviewDiv.innerHTML = `<i class="${icono}" style="font-size:1.5rem;"></i>`;
        } else {
            iconoPreviewDiv.innerHTML = '';
        }
    }
    preview += icono ? `<i class="${icono}"></i> ` : '';
    preview += `<strong>${nombre}</strong> `;
    if (esSubmenu) preview += '<span class="badge bg-secondary">Submenú</span> ';
    if (menuPadre && menuPadre !== 'Ninguno') preview += `<span class="badge bg-info">Padre: ${menuPadre}</span> `;
    if (orden) preview += `<span class="badge bg-dark">Orden: ${orden}</span> `;
    if (url) preview += `<br><small class="text-muted">${url}</small>`;
    const previewDiv = document.getElementById('vistaPreviaMenu');
    const previewText = document.getElementById('previewMenuText');
    if (previewDiv && previewText) {
        if (nombre || url || icono) {
            previewDiv.classList.remove('d-none');
            previewText.innerHTML = preview;
        } else {
            previewDiv.classList.add('d-none');
            previewText.innerHTML = '';
        }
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
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('modalMenu')).hide();
            cargarTablaMenus();
            ModalHandler.success(data.message || 'Guardado correctamente');
        } else if (data.requires_confirmation) {
            // Mostrar modal de confirmación para duplicados en edición
            mostrarConfirmacionDuplicado(data.message, formData);
        } else {
            ModalHandler.error(data.message || 'Error desconocido.');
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
            .then(res => res.json())
            .then(data => {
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
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        cargarTablaMenus();
                        if (typeof ModalHandler !== 'undefined') {
                            ModalHandler.success(data.message || 'Menú eliminado correctamente');
                        } else {
                            alert(data.message || 'Menú eliminado correctamente');
                        }
                    } else {
                        if (typeof ModalHandler !== 'undefined') {
                            ModalHandler.error(data.message || 'Error al eliminar el menú');
                        } else {
                            alert(data.message || 'Error al eliminar el menú');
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
window.mostrarSelectorIconos = mostrarSelectorIconos;
window.seleccionarIcono = seleccionarIcono;
window.actualizarVistaPreviaMenu = actualizarVistaPreviaMenu;

})(); // Fin de la IIFE
