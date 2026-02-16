// Normalizar BASE_URL para asegurar barra final y evitar rutas incorrectas
if (typeof window !== 'undefined') {
    var __baseRaw = window.BASE_URL || '/';
    window.BASE_URL = __baseRaw.endsWith('/') ? __baseRaw : (__baseRaw + '/');
}

// Variables globales (solo si no existen)
if (typeof window.assignmentsTable === 'undefined') {
    window.assignmentsTable = undefined;
}
if (typeof window.currentDeleteId === 'undefined') {
    window.currentDeleteId = null;
}
if (typeof window.allRoles === 'undefined') {
    window.allRoles = [];
}
if (typeof window.allMenus === 'undefined') {
    window.allMenus = [];
}

// Función para obtener la ruta correcta del controlador
function getControllerPath() {
    // Usar BASE_URL para rutas absolutas
    return window.BASE_URL + 'controllers/RolMenuController.php';
}

function inicializar() {
    cargarDatos();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', inicializar);
} else {
    inicializar();
}

function cargarDatos() {
    return Promise.all([
        cargarAsignaciones(),
        cargarRoles(),
        cargarMenus()
    ]);
}



function cargarAsignaciones() {
    const formData = new FormData();
    formData.append('accion', 'list');

    return standardFetch(getControllerPath(), {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.success || !Array.isArray(response.data)) {
            throw new Error('Error inesperado al cargar los datos');
        }
        
        const html = `
            <table id="tablaAsignacionesTable" class="table table-bordered table-hover table-sm align-middle">
                <thead>
                    <tr>
                        <th class="text-center">Rol</th>
                        <th class="text-center">Menú</th>
                        <th class="text-center">Tipo</th>
                        <th class="text-center">Fecha Asignación</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    ${response.data.map(assignment => `
                        <tr>
                            <td>${assignment.rol_nombre}</td>
                            <td>${assignment.menu_nombre}</td>
                            <td class="text-center">
                                <span class="badge ${assignment.nivel === 'Principal' ? 'bg-primary' : 'bg-secondary'} rounded-pill">
                                    ${assignment.nivel === 'Principal' ? 'Principal' : 'Submenú'}
                                </span>
                            </td>
                            <td class="text-center">${formatearFecha(assignment.fecha_registro)}</td>
                            <td class="text-center no-sort">
                                <i class="bi bi-trash text-danger cursor-pointer action-icon" onclick="eliminarAsignacion(${assignment.rol_id}, ${assignment.menu_id})" title="Eliminar"></i>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;
        document.getElementById('tablaAsignaciones').innerHTML = html;
        initAssignmentsDataTable('#tablaAsignacionesTable');
    })
    .catch(error => {
        console.error('Error al cargar asignaciones:', error);
        document.getElementById('tablaAsignaciones').innerHTML = `
            <div class="alert alert-danger">Error de conexión al cargar los datos</div>
        `;
    });
}

// Nota: Se usa la función formatearFecha global definida en modal-handler.js

function cargarRoles() {
    const formData = new FormData();
    formData.append('accion', 'roles');

    return standardFetch(getControllerPath(), {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (response.success) {
            allRoles = response.data;
            llenarSelectRoles();
        }
    })
    .catch(error => {
        console.error('Error al cargar roles:', error);
    });
}

function llenarSelectRoles() {
    const selectRol = document.getElementById('selectRol');
    const filtroRol = document.getElementById('filtroRol');
    if (selectRol) {
        const placeholderOpt = selectRol.querySelector('option[value=""]');
        const placeholderText = placeholderOpt ? placeholderOpt.textContent : 'Seleccionar rol...';
        selectRol.innerHTML = `<option value="">${placeholderText}</option>`;
        allRoles.forEach(rol => {
            selectRol.innerHTML += `<option value="${rol.id}">${rol.nombre}</option>`;
        });
    }
    if (filtroRol) {
        const currentValue = filtroRol.value;
        filtroRol.innerHTML = `<option value="">Todos los roles</option>`;
        allRoles.forEach(rol => {
            filtroRol.innerHTML += `<option value="${rol.id}">${rol.nombre}</option>`;
        });
        filtroRol.value = currentValue;
    }
}

function cargarMenus() {
    const formData = new FormData();
    formData.append('accion', 'menus');

    return standardFetch(getControllerPath(), {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (response.success) {
            allMenus = response.data;
            llenarSelectMenus();
        }
    })
    .catch(error => {
        console.error('Error al cargar menús:', error);
    });
}

function llenarSelectMenus() {
    const selectMenu = document.getElementById('selectMenu');
    const filtroMenu = document.getElementById('filtroMenu');
    if (selectMenu) {
        const placeholderOpt = selectMenu.querySelector('option[value=""]');
        const placeholderText = placeholderOpt ? placeholderOpt.textContent : 'Seleccionar menú...';
        selectMenu.innerHTML = `<option value="">${placeholderText}</option>`;
        allMenus.forEach(menu => {
            const option = document.createElement('option');
            option.value = menu.id;
            option.textContent = menu.nombre_display || menu.nombre_menu;
            option.setAttribute('data-tipo', menu.tipo_menu);
            option.setAttribute('data-nombre-original', menu.nombre_menu);
            
            // Aplicar estilos específicos según el tipo
            if (menu.tipo_menu === 'submenu') {
                option.style.paddingLeft = '25px';
                option.style.fontStyle = 'italic';
                option.style.color = '#6c757d';
            } else {
                option.style.fontWeight = '500';
                option.style.color = '#212529';
            }
            
            selectMenu.appendChild(option);
        });
    }
    if (filtroMenu) {
        const currentValue = filtroMenu.value;
        filtroMenu.innerHTML = `<option value="">Todos los menús</option>`;
        allMenus.forEach(menu => {
            // Usar nombre_display que incluye la jerarquía visual
            const nombreDisplay = menu.nombre_display || menu.nombre_menu;
            filtroMenu.innerHTML += `<option value="${menu.id}">${nombreDisplay}</option>`;
        });
        filtroMenu.value = currentValue;
    }
}

function abrirModalAsignacion() {
    // Limpiar formulario inmediatamente
    const modal = document.getElementById('modalAsignacion');
    if (!modal) return;
    
    // Limpiar formulario
    document.getElementById('selectRol').value = '';
    document.getElementById('selectMenu').value = '';
    
    // Ocultar vista previa
    const vistaPrevia = document.getElementById('vistaPrevia');
    if (vistaPrevia) {
        vistaPrevia.classList.add('d-none');
        vistaPrevia.classList.remove('show');
    }
    
    // Resetear botón de envío
    const submitBtn = document.querySelector('#formAsignacion button[type="submit"]');
    if (submitBtn) {
        submitBtn.disabled = false;
        if (!submitBtn.dataset.originalLabel) {
            submitBtn.dataset.originalLabel = submitBtn.textContent.trim();
        }
        submitBtn.innerHTML = `<i class="bi bi-save me-1"></i>${submitBtn.dataset.originalLabel}`;
    }
    
    // Limpiar cualquier mensaje de error previo
    const alertas = modal.querySelectorAll('.alert');
    alertas.forEach(alerta => alerta.remove());
    
    // Crear instancia del modal
    const bsModal = new bootstrap.Modal(modal, {
        backdrop: 'static',
        keyboard: false
    });
    
    // Mostrar modal
    bsModal.show();
    
    // Cargar datos después de mostrar el modal
    cargarDatos().catch(error => {
        console.error('Error al cargar datos:', error);
    });
    
    // Enfocar el primer select después de que se muestre el modal
    modal.addEventListener('shown.bs.modal', function() {
        document.getElementById('selectRol').focus();
    }, { once: true });
}

function actualizarVistaPrevia() {
    const selectRol = document.getElementById('selectRol');
    const selectMenu = document.getElementById('selectMenu');
    const vistaPrevia = document.getElementById('vistaPrevia');
    const previewText = document.getElementById('previewText');
    
    // Verificar que los elementos existan
    if (!selectRol || !selectMenu || !vistaPrevia || !previewText) {
        return;
    }
    
    if (selectRol.value && selectMenu.value) {
        const rolNombre = selectRol.options[selectRol.selectedIndex].text;
        const menuId = selectMenu.value;
        
        // Buscar el menú en el array allMenus
        const menuSeleccionado = allMenus.find(menu => menu.menu_id == menuId);
        
        if (menuSeleccionado) {
            const tipoMenu = menuSeleccionado.tipo_menu;
            const nombreMenu = menuSeleccionado.nombre_menu;
            
            let textoTipo = tipoMenu === 'submenu' ? 'submenú' : 'menú principal';
            
            previewText.innerHTML = `
                <strong>Rol:</strong> ${rolNombre}<br>
                <strong>Asignar ${textoTipo}:</strong> ${nombreMenu}
            `;
            
            vistaPrevia.classList.remove('d-none');
        }
    } else {
        vistaPrevia.classList.add('d-none');
    }
}

// FUNCIÓN COMENTADA - Causaba problemas de modales anidados

//     // Busca si hay un modal visible


//         // Toma el primero visible

//         // Busca el body del modal


//             // Actualiza el contenido del body - ESTO DESTRUÍA EL FORMULARIO
//             modalBody.innerHTML = `<div class="alert alert-${tipo}">${mensaje}</div>`;
//         }
//     } else {
//         // Si no hay modal abierto, usa ModalHandler o el modal básico





//         } else {
//             mostrarModalBasico(tipo.charAt(0).toUpperCase() + tipo.slice(1), mensaje, tipo);
//         }
//     }
// }

function guardarAsignacion(e) {
    e.preventDefault();
    
    const rolSelect = document.getElementById('selectRol');
    const menuSelect = document.getElementById('selectMenu');
    const submitBtn = e.target.querySelector('button[type="submit"]');
    
    // Validación adicional
    if (!rolSelect.value || !menuSelect.value) {
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.warning('Debes seleccionar un rol y un menú');
        }
        return;
    }
    
    // Obtener información para el mensaje de confirmación
    const rolNombre = rolSelect.options[rolSelect.selectedIndex].text;
    const menuSeleccionado = allMenus.find(menu => menu.id == menuSelect.value);
    const menuNombre = menuSeleccionado ? menuSeleccionado.nombre_menu : menuSelect.options[menuSelect.selectedIndex].text;
    const tipoMenu = menuSeleccionado ? (menuSeleccionado.tipo_menu === 'submenu' ? 'submenú' : 'menú principal') : 'menú';
    
    // Deshabilitar botón durante el proceso
    if (submitBtn) {
        submitBtn.disabled = true;
        const prog = 'Guardando...';
        submitBtn.innerHTML = `<i class="bi bi-hourglass-split me-1"></i>${prog}`;
    }
    
    const data = {
        accion: 'assign',
        rol_id: rolSelect.value,
        menu_id: menuSelect.value
    };
    
    standardFetch(getControllerPath(), {
        method: 'POST',
        body: JSON.stringify(data),
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => {
        // Restaurar botón
        if (submitBtn) {
            submitBtn.disabled = false;
            const label = submitBtn.dataset.originalLabel || 'Guardar';
            submitBtn.innerHTML = `<i class="bi bi-save me-1"></i>${label}`;
        }
        
        // Siempre cerrar el modal primero
        const modal = bootstrap.Modal.getInstance(document.getElementById('modalAsignacion'));
        if (modal) {
            modal.hide();
        }
        
        if (response.success) {
            cargarDatos();
            // Mostrar mensaje de éxito detallado
            if (typeof ModalHandler !== 'undefined') {
                const msgTpl = 'Se asignó correctamente el {tipo} "{menu}" al rol "{rol}"';
                const msg = msgTpl.replace('{tipo}', tipoMenu).replace('{menu}', menuNombre).replace('{rol}', rolNombre);
                ModalHandler.success(msg);
            }
        } else {
            // Mostrar mensaje de error específico
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.error(response.message || 'Error al guardar la asignación');
            }
        }
    })
    .catch(error => {
        console.error('Error al guardar asignación:', error);
        
        // Restaurar botón
        if (submitBtn) {
            submitBtn.disabled = false;
            const label = submitBtn.dataset.originalLabel || 'Guardar';
            submitBtn.innerHTML = `<i class="bi bi-save me-1"></i>${label}`;
        }
        
        // Cerrar el modal en caso de error
        const modal = bootstrap.Modal.getInstance(document.getElementById('modalAsignacion'));
        if (modal) {
            modal.hide();
        }
        
        // Mostrar mensaje de error usando ModalHandler
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.error((error && error.message) || 'Error de conexión');
        }
    });
}

function eliminarAsignacion(rolId, menuId) {
    if (typeof ModalHandler !== 'undefined') {
        ModalHandler.confirm(
            'Confirmar eliminación',
            '¿Está seguro de que desea eliminar esta asignación?',
            'warning',
            function() {
                ejecutarEliminacion(rolId, menuId);
            }
        );
    }
}

// Función separada para ejecutar la eliminación
function ejecutarEliminacion(rolId, menuId) {
    const data = {
        rol_id: rolId,
        menu_id: menuId
    };

    // Ejecutando eliminación

    standardFetch(getControllerPath() + '?accion=remove', {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => {
        // Datos de respuesta
        if (response.success) {
            // Recargar datos (sin estadísticas)
            cargarAsignaciones();
            
            ModalHandler.success(response.message || 'Asignación eliminada correctamente');
        } else {
            ModalHandler.error(response.message || 'Error al eliminar la asignación');
        }
    })
    .catch(error => {
        console.error('Error al eliminar asignación:', error);
        let errorMsg = 'Error al eliminar la asignación';
        if (error && error.message) {
            errorMsg += ': ' + error.message;
        }
        ModalHandler.error(errorMsg);
    });
}



function aplicarFiltros() {
    if (!assignmentsTable) return;
    const filtroRol = document.getElementById('filtroRol').value;
    const filtroMenu = document.getElementById('filtroMenu').value;
    assignmentsTable.columns().search('');
    if (filtroRol) {
        const rolNombre = allRoles.find(r => r.id == filtroRol)?.nombre || '';
        assignmentsTable.column(0).search(rolNombre);
    }
    if (filtroMenu) {
        const menuNombre = allMenus.find(m => m.id == filtroMenu)?.nombre_menu || '';
        assignmentsTable.column(1).search(menuNombre);
    }
    assignmentsTable.draw();
}

function limpiarFiltros() {
    document.getElementById('filtroRol').value = '';
    document.getElementById('filtroMenu').value = '';
    if (assignmentsTable) {
        assignmentsTable.columns().search('').draw();
    }
}

function exportarExcel() {
    if (assignmentsTable) {
        const data = assignmentsTable.data().toArray();
        if (data.length === 0) {
            ModalHandler.warning('No hay datos para exportar');
            return;
        }
    }
    window.open(getControllerPath() + '?accion=export', '_blank');
}

function initAssignmentsDataTable(selector) {
    // Usar función centralizada si está disponible
    if (typeof initDataTable !== 'undefined') {
        if (assignmentsTable) {
            assignmentsTable.destroy();
        }
        assignmentsTable = initDataTable(selector, {
            order: [[2, 'desc']],
            columnDefs: [
                { targets: -1, orderable: false }
            ]
        });
    } else {
        console.warn('Función initDataTable centralizada no disponible');
    }
}

function mostrarModalBasico(titulo, mensaje, tipo) {
    // Crear modal básico si ModalHandler no está disponible
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.id = 'modalBasico';
    modal.tabIndex = -1;
    modal.innerHTML = `
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-${tipo}">
                    <h5 class="modal-title">${titulo}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>${mensaje}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
    modal.addEventListener('hidden.bs.modal', () => {
        document.body.removeChild(modal);
    });
}
