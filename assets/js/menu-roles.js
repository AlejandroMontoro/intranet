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
    cargarEstadisticas();
    cargarAsignaciones();
    cargarRoles();
    cargarMenus();
}

function cargarEstadisticas() {
    const formData = new FormData();
    formData.append('accion', 'stats');

    fetch(getControllerPath(), {
        method: 'POST',
        body: formData,
        credentials: 'include'
    })
    .then(res => res.json())
    .then(response => {
        if (response.success) {
            const stats = response.data;
            const totalRolesEl = document.getElementById('totalRoles');
            const totalMenusEl = document.getElementById('totalMenus');
            const totalAssignmentsEl = document.getElementById('totalAssignments');
            const coverageEl = document.getElementById('coveragePercentage');
            if (totalRolesEl) totalRolesEl.textContent = stats.total_roles || 0;
            if (totalMenusEl) totalMenusEl.textContent = stats.total_menus || 0;
            if (totalAssignmentsEl) totalAssignmentsEl.textContent = stats.total_assignments || 0;
            if (coverageEl) {
                const coverage = stats.total_roles > 0 ? Math.round((stats.total_assignments / stats.total_roles) * 100) : 0;
                coverageEl.textContent = coverage + '%';
            }
        }
    })
    .catch(error => {
        console.error('Error al cargar estadísticas:', error);
    });
}

function cargarAsignaciones() {
    const formData = new FormData();
    formData.append('accion', 'list');

    fetch(getControllerPath(), {
        method: 'POST',
        body: formData,
        credentials: 'include'
    })
    .then(res => res.json())
    .then(response => {
        if (!response.success || !Array.isArray(response.data)) {
            throw new Error('Respuesta no válida');
        }
        const html = `
            <table id="tablaAsignacionesTable" class="table table-bordered table-hover table-sm align-middle">
                <thead>
                    <tr>
                        <th class="text-center">Rol</th>
                        <th class="text-center">Menú</th>
                        <th class="text-center">Fecha Asignación</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    ${response.data.map(assignment => `
                        <tr>
                            <td>${assignment.rol_nombre}</td>
                            <td>${assignment.menu_nombre}</td>
                            <td class="text-center">${formatDate(assignment.fecha_registro)}</td>
                            <td class="text-center no-sort">
                                <i class="bi bi-trash text-danger fs-5 cursor-pointer action-icon" onclick="eliminarAsignacion(${assignment.rol_id}, ${assignment.menu_id})" title="Eliminar"></i>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;
        document.getElementById('tablaAsignaciones').innerHTML = html;
        initDataTable('#tablaAsignacionesTable');
    })
    .catch(error => {
        console.error('Error al cargar asignaciones:', error);
        document.getElementById('tablaAsignaciones').innerHTML = `
            <div class="alert alert-danger">Error al cargar las asignaciones.</div>
        `;
    });
}

function formatDate(dateString) {
    if (!dateString) return 'No disponible';
    const date = new Date(dateString);
    
    // Formatear como d/m/Y H:i para coincidir con el resto del sistema
    const day = date.getDate().toString().padStart(2, '0');
    const month = (date.getMonth() + 1).toString().padStart(2, '0');
    const year = date.getFullYear();
    const hours = date.getHours().toString().padStart(2, '0');
    const minutes = date.getMinutes().toString().padStart(2, '0');
    
    return `${day}/${month}/${year} ${hours}:${minutes}`;
}

function cargarRoles() {
    const formData = new FormData();
    formData.append('accion', 'roles');

    fetch(getControllerPath(), {
        method: 'POST',
        body: formData,
        credentials: 'include'
    })
    .then(res => res.json())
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
        selectRol.innerHTML = '<option value="">Seleccionar rol...</option>';
        allRoles.forEach(rol => {
            selectRol.innerHTML += `<option value="${rol.id}">${rol.nombre}</option>`;
        });
    }
    if (filtroRol) {
        const currentValue = filtroRol.value;
        filtroRol.innerHTML = '<option value="">Todos los roles</option>';
        allRoles.forEach(rol => {
            filtroRol.innerHTML += `<option value="${rol.id}">${rol.nombre}</option>`;
        });
        filtroRol.value = currentValue;
    }
}

function cargarMenus() {
    const formData = new FormData();
    formData.append('accion', 'menus');

    fetch(getControllerPath(), {
        method: 'POST',
        body: formData,
        credentials: 'include'
    })
    .then(res => res.json())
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
        selectMenu.innerHTML = '<option value="">Seleccionar menú...</option>';
        allMenus.forEach(menu => {
            selectMenu.innerHTML += `<option value="${menu.id}">${menu.nombre_menu}</option>`;
        });
    }
    if (filtroMenu) {
        const currentValue = filtroMenu.value;
        filtroMenu.innerHTML = '<option value="">Todos los menús</option>';
        allMenus.forEach(menu => {
            filtroMenu.innerHTML += `<option value="${menu.id}">${menu.nombre_menu}</option>`;
        });
        filtroMenu.value = currentValue;
    }
}

function abrirModalAsignacion() {
    const modal = document.getElementById('modalAsignacion');
    if (modal) {
        // Restablecer completamente el formulario
        const form = document.getElementById('formAsignacion');
        if (form) {
            form.reset();
        }
        
        // Ocultar vista previa
        const vistaPrevia = document.getElementById('vistaPrevia');
        if (vistaPrevia) {
            vistaPrevia.classList.add('d-none');
        }
        
        // Limpiar cualquier mensaje de error previo
        const alertas = modal.querySelectorAll('.alert');
        alertas.forEach(alerta => alerta.remove());
        
        // Crear instancia del modal con backdrop estático
        const bsModal = new bootstrap.Modal(modal, {
            backdrop: 'static',
            keyboard: false
        });
        
        // Gestión de foco para modales estáticos
        modal.addEventListener('hide.bs.modal', function(e) {
            const activeElement = document.activeElement;
            if (activeElement && modal.contains(activeElement)) {
                activeElement.blur();
            }
        });
        
        modal.addEventListener('hidden.bs.modal', function() {
            const activeElement = document.activeElement;
            if (activeElement && modal.contains(activeElement)) {
                activeElement.blur();
            }
        });
        
        bsModal.show();
    }
}

function actualizarVistaPrevia(select) {
    const rolSelect = document.getElementById('selectRol');
    const menuSelect = document.getElementById('selectMenu');
    const vistaPrevia = document.getElementById('vistaPrevia');
    const previewText = document.getElementById('previewText');
    if (rolSelect.value && menuSelect.value) {
        const rolNombre = rolSelect.options[rolSelect.selectedIndex].text;
        const menuNombre = menuSelect.options[menuSelect.selectedIndex].text;
        previewText.textContent = `Se asignará el menú "${menuNombre}" al rol "${rolNombre}"`;
        vistaPrevia.classList.remove('d-none');
    } else {
        vistaPrevia.classList.add('d-none');
    }
}

// FUNCIÓN COMENTADA - Causaba problemas de modales anidados
// function mostrarMensajeEnModalActual(tipo, mensaje) {
//     // Busca si hay un modal visible
//     const modales = document.querySelectorAll('.modal.show');
//     if (modales.length > 0) {
//         // Toma el primero visible
//         const modal = modales[0];
//         // Busca el body del modal
//         const modalBody = modal.querySelector('.modal-body');
//         if (modalBody) {
//             // Actualiza el contenido del body - ESTO DESTRUÍA EL FORMULARIO
//             modalBody.innerHTML = `<div class="alert alert-${tipo}">${mensaje}</div>`;
//         }
//     } else {
//         // Si no hay modal abierto, usa ModalHandler o el modal básico
//         if (typeof ModalHandler !== 'undefined') {
//             if (tipo === 'success') ModalHandler.success(mensaje);
//             else if (tipo === 'error') ModalHandler.error(mensaje);
//             else if (tipo === 'warning') ModalHandler.warning(mensaje);
//             else ModalHandler.info(mensaje);
//         } else {
//             mostrarModalBasico(tipo.charAt(0).toUpperCase() + tipo.slice(1), mensaje, tipo);
//         }
//     }
// }

function guardarAsignacion(e) {
    e.preventDefault();
    const data = {
        accion: 'assign',
        rol_id: document.getElementById('selectRol').value,
        menu_id: document.getElementById('selectMenu').value
    };
    fetch(getControllerPath(), {
        method: 'POST',
        body: JSON.stringify(data),
        headers: {
            'Content-Type': 'application/json'
        },
        credentials: 'include'
    })
    .then(res => res.json())
    .then(response => {
        // Siempre cerrar el modal primero
        const modal = bootstrap.Modal.getInstance(document.getElementById('modalAsignacion'));
        if (modal) {
            modal.hide();
        }
        
        if (response.success) {
            cargarDatos();
            // Mostrar mensaje de éxito usando ModalHandler
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.success('Asignación guardada correctamente');
            }
        } else {
            // Mostrar mensaje de error usando ModalHandler de forma independiente
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.error(response.message || 'Error al guardar la asignación');
            }
        }
    })
    .catch(error => {
        console.error('Error al guardar asignación:', error);
        // Cerrar el modal en caso de error
        const modal = bootstrap.Modal.getInstance(document.getElementById('modalAsignacion'));
        if (modal) {
            modal.hide();
        }
        // Mostrar mensaje de error usando ModalHandler
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.error('Error al guardar la asignación');
        }
    });
}

function eliminarAsignacion(rolId, menuId) {
    if (typeof ModalHandler !== 'undefined') {
        ModalHandler.confirm(
            'Confirmar Eliminación',
            '¿Estás seguro de que deseas eliminar esta asignación?<br><small class="text-muted">Esta acción no se puede deshacer.</small>',
            'warning',
            function() {
                ejecutarEliminacion(rolId, menuId);
            }
        );
    } else {
        // Fallback simple
        if (confirm('¿Estás seguro de que deseas eliminar esta asignación?')) {
            ejecutarEliminacion(rolId, menuId);
        }
    }
}

// Función separada para ejecutar la eliminación
function ejecutarEliminacion(rolId, menuId) {
    const data = {
        rol_id: rolId,
        menu_id: menuId
    };

    console.log('Ejecutando eliminación:', data);

    fetch(getControllerPath() + '?accion=remove', {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data),
        credentials: 'include'
    })
    .then(response => {
        console.log('Respuesta del servidor:', response);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(response => {
        console.log('Datos de respuesta:', response);
        if (response.success) {
            // Recargar datos
            cargarAsignaciones();
            cargarEstadisticas();
            
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.success('Asignación eliminada correctamente');
            } else {
                alert('Asignación eliminada correctamente');
            }
        } else {
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.error(response.message || 'Error al eliminar la asignación');
            } else {
                alert(response.message || 'Error al eliminar la asignación');
            }
        }
    })
    .catch(error => {
        console.error('Error al eliminar asignación:', error);
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.error('Error al eliminar la asignación: ' + error.message);
        } else {
            alert('Error al eliminar la asignación: ' + error.message);
        }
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
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.warning('No hay datos para exportar');
            } else {
                alert('No hay datos para exportar');
            }
            return;
        }
    }
    window.open(getControllerPath() + '?accion=export', '_blank');
}

function initDataTable(selector) {
    // Verificar si jQuery y DataTables están disponibles
    if (typeof $ === 'undefined' || typeof $.fn.DataTable === 'undefined') {
        console.warn('jQuery o DataTables no están disponibles');
        return;
    }
    
    if (assignmentsTable) {
        assignmentsTable.destroy();
    }
    assignmentsTable = $(selector).DataTable({
        responsive: true,
        dom: 'lfrtip',
        pageLength: 10,
        processing: true,
        language: {
            url: window.BASE_URL + 'assets/libs/datatables/i18n/es-ES.json',
            processing: '<div class="d-flex justify-content-center align-items-center"><div class="spinner-border text-primary me-2" role="status"><span class="visually-hidden">Cargando...</span></div>Cargando datos...</div>'
        },
        order: [[2, 'desc']],
        columnDefs: [
            { targets: -1, orderable: false }
        ]
    });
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