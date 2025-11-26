// roles.js - Funcionalidad para la gestión de roles

// Protección contra carga múltiple del script usando IIFE
(function() {
    'use strict';

    // Normalizar BASE_URL para asegurar barra final y evitar rutas incorrectas
    if (typeof window !== 'undefined') {
        var __baseRaw = window.BASE_URL || '/';
        window.BASE_URL = __baseRaw.endsWith('/') ? __baseRaw : (__baseRaw + '/');
    }

    // Estatus centralizados, disponibles en todo el módulo
    const EST = (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.estatus) || {};

// Solo ejecutar inicializarTablaRoles si estamos en la página de roles
if (document.getElementById('tablaRoles')) {
    inicializarTablaRoles();
}

// Inicializar cuando el documento esté listo
document.addEventListener('DOMContentLoaded', function() {
    // Event listener para el formulario de rol
    const formRol = document.getElementById('formRol');
    if (formRol) {
        formRol.addEventListener('submit', guardarRol);
    }
});

// Función alternativa para registrar el event listener si DOMContentLoaded ya pasó
function registrarEventListenersRoles() {
    return registrarEventListener('formRol', 'submit', guardarRol);
}

// Inicializar DataTable
function inicializarTablaRoles() {
    const formData = new FormData();
    formData.append('accion', 'listar');
    
    standardFetch(window.BASE_URL + 'controllers/RolController.php', {
        method: 'POST',
        body: formData,
    })
    .then(response => {
        const roles = Array.isArray(response.data) ? response.data : [];
        const H = (window.MESSAGES && MESSAGES.roles && MESSAGES.roles.table && MESSAGES.roles.table.headers) || {};
        const EST = (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.estatus) || {};
        let html = `
            <div class="table-responsive">
                <table class="table table-hover" id="tablaRolesTable">
                    <thead>
                        <tr>
                            <th>${H.id || 'ID'}</th>
                            <th>${H.nombreRol || 'Nombre del Rol'}</th>
                            <th>${H.descripcion || 'Descripción'}</th>
                            <th>${H.usuarios || 'Usuarios'}</th>
                            <th class="text-center">${H.estatus || 'Estatus'}</th>
                            <th>${H.fechaCreacion || 'Fecha Creación'}</th>
                            <th>${H.acciones || 'Acciones'}</th>
                        </tr>
                    </thead>
                    <tbody>
        `;
        
        roles.forEach(rol => {
            // Mostrar bolita + texto de estado
            let estadoIndicador;
            switch (rol.estatus) {
                case 'A':
                    estadoIndicador = `
                        <div class="d-flex align-items-center">
                            <span class="status-dot status-dot--active" title="${EST.activo || 'Activo'}"></span>
                            <span class="status-dot__label text-success fw-semibold small">${EST.activo || 'Activo'}</span>
                        </div>
                    `;
                    break;
                case 'D':
                    estadoIndicador = `
                        <div class="d-flex align-items-center">
                            <span class="status-dot status-dot--disabled" title="${EST.desactivado || 'Desactivado'}"></span>
                            <span class="status-dot__label text-warning fw-semibold small">${EST.desactivado || 'Desactivado'}</span>
                        </div>
                    `;
                    break;
                case 'B':
                    estadoIndicador = `
                        <div class="d-flex align-items-center">
                            <span class="status-dot status-dot--inactive" title="${EST.eliminado || 'Eliminado'}"></span>
                            <span class="status-dot__label text-danger fw-semibold small">${EST.eliminado || 'Eliminado'}</span>
                        </div>
                    `;
                    break;
                default:
                    estadoIndicador = `
                        <div class="d-flex align-items-center">
                            <span class="status-dot status-dot--inactive" title="${EST.desconocido || 'Desconocido'}"></span>
                            <span class="status-dot__label text-muted fw-semibold small">${EST.desconocido || 'Desconocido'}</span>
                        </div>
                    `;
                    break;
            }
            html += `
                        <tr>
                            <td>${rol.id}</td>
                            <td><strong>${rol.nombre}</strong></td>
                            <td>${rol.descripcion || ((window.MESSAGES && MESSAGES.generales && MESSAGES.generales.noDisponible) || 'Sin descripción')}</td>
                            <td class="text-center">${rol.total_usuarios || 0}</td>
                            <td>${estadoIndicador}</td>
                            <td>${formatearFecha(rol.fecha_creacion)}</td>
                            <td>${rol.acciones}</td>
                        </tr>
            `;
        });
        
        html += `
                    </tbody>
                </table>
            </div>
        `;
        
        // Actualizar el contenedor completo
        const tablaRolesDiv = document.getElementById('tablaRoles');
        if (tablaRolesDiv) {
            tablaRolesDiv.innerHTML = html;
            // Inicializar DataTable
            if (typeof initDataTable !== 'undefined') {
                initDataTable('#tablaRolesTable', {
                    responsive: true,
                    dom: 'lfrtip',
                    pageLength: 10,
                    processing: true,
                    columnDefs: [
                        { targets: -1, orderable: false, className: 'no-sort text-center' }
                    ],
                    order: [[0, 'desc']]
                });
            } else {
                console.warn('initDataTable no está disponible');
            }
        }
    })
    .catch((error) => {
        const tablaRolesDiv = document.getElementById('tablaRoles');
        if (tablaRolesDiv) {
            tablaRolesDiv.innerHTML = `
                <div class="alert alert-danger">${error && error.message ? error.message : 'Error al cargar los roles.'}</div>
            `;
        }
    });
}



// Nuevo rol
function nuevoRol() {
    document.getElementById('modalRolTitle').textContent = 'Nuevo Rol';
    document.getElementById('formRol').reset();
    document.getElementById('rolId').value = '';
    limpiarErrores();
    
    // Configurar eventos del formulario antes de mostrar modal
    registrarEventListenersRoles();
    
    // Mostrar modal con Bootstrap nativo
    const modalElement = document.getElementById('modalRol');
    const modal = new bootstrap.Modal(modalElement, {
        backdrop: 'static',
        keyboard: false
    });
    modal.show();
}

// Editar rol
function editarRol(id) {
    const formData = new FormData();
    formData.append('accion', 'obtener');
    formData.append('id', id);

    standardFetch(window.BASE_URL + 'controllers/RolController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (response.success) {
            const rol = response.data;
            document.getElementById('modalRolTitle').textContent = 'Editar Rol';
            document.getElementById('rolId').value = rol.id;
            document.getElementById('rolNombre').value = rol.nombre;
            document.getElementById('rolDescripcion').value = rol.descripcion;
            document.getElementById('rolActivo').checked = rol.estatus === 'A';
            limpiarErrores();
            
            // Configurar eventos del formulario para edición
            registrarEventListenersRoles();
            
            // Mostrar modal con Bootstrap nativo
            const modalElement = document.getElementById('modalRol');
            const modal = new bootstrap.Modal(modalElement, {
                backdrop: 'static',
                keyboard: false
            });
            modal.show();
        } else {
            ModalHandler.error(response.message || 'Error al obtener los datos del rol');
        }
    })
    .catch(error => {
        console.error('Error en editarRol:', error);
        ModalHandler.error(error && error.message ? error.message : 'Error al obtener los datos del rol');
    });
}

// Guardar rol
function guardarRol(event) {
    event.preventDefault();
    
    const form = document.getElementById('formRol');
    const formData = new FormData(form);
    // Normalizar checkbox de activo a 1/0 para consistencia backend
    const activoCheckbox = document.getElementById('rolActivo');
    if (activoCheckbox) {
        // Evitar que el valor por defecto "on" viaje; asegurar 1/0
        formData.delete('activo');
        formData.append('activo', activoCheckbox.checked ? 1 : 0);
    }
    const rolId = document.getElementById('rolId').value;
    
    formData.append('accion', rolId ? 'actualizar' : 'crear');
    if (rolId) {
        formData.append('id', rolId);
    }
    
    standardFetch(window.BASE_URL + 'controllers/RolController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (response.success) {
            // Cerrar el modal de edición/creación
            const modalElement = document.getElementById('modalRol');
            if (modalElement) {
                const modal = bootstrap.Modal.getInstance(modalElement);
                if (modal) {
                    modal.hide();
                }
            }
            
            // Mostrar mensaje de éxito y actualizar tabla
            ModalHandler.success(response.message, function() {
                inicializarTablaRoles();
            });
        } else {
            if (response.errors) {
                mostrarErroresValidacion(response.errors);
            } else {
                ModalHandler.error(response.message || 'Error al guardar el rol');
            }
        }
    })
    .catch(error => {
        console.error('Error en guardarRol:', error);
        ModalHandler.error(error && error.message ? error.message : 'Error al guardar el rol');
    });
}

// Confirmar eliminar rol
function confirmarEliminarRol(id) {
    if (typeof ModalHandler !== 'undefined') {
        ModalHandler.confirm(
            MESSAGES.roles.eliminar.confirmTitle,
            MESSAGES.roles.eliminar.confirmBody,
            'warning',
            function() {
                eliminarRol(id);
            }
        );
    }
}

// Eliminar rol
function eliminarRol(id) {
    const formData = new FormData();
    formData.append('accion', 'eliminar');
    formData.append('id', id);

    standardFetch(window.BASE_URL + 'controllers/RolController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (response.success) {
            ModalHandler.success(response.message || MESSAGES.roles.eliminar.success);
            inicializarTablaRoles();
        } else {
            ModalHandler.error(response.message || MESSAGES.roles.eliminar.error);
        }
    })
    .catch(error => {
        console.error('Error en eliminarRol:', error);
        const msg = (error && error.message) ? error.message : MESSAGES.roles.eliminar.error;
        ModalHandler.error(msg);
    });
}

// Cambiar estado del rol usando icono toggle
function cambiarEstadoRol(id, triggerEl, nuevoEstado) {
    const estadoAnterior = nuevoEstado === 1 ? 0 : 1;
    const estadoTexto = nuevoEstado === 1 ? MESSAGES.generales.activar : MESSAGES.generales.desactivar;
    const botonTexto = nuevoEstado === 1 ? 'Activar' : 'Desactivar';

    if (typeof ModalHandler !== 'undefined') {
        ModalHandler.confirm(
            MESSAGES.roles.estado.confirmTitle,
            formatMsg(MESSAGES.roles.estado.confirmBody, { accion: estadoTexto }),
            'warning',
            function() {
                const formData = new FormData();
    formData.append('accion', 'cambiar_estado');
                formData.append('id', id);
                formData.append('activo', nuevoEstado);

                standardFetch(window.BASE_URL + 'controllers/RolController.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (response.success) {
                        // Actualizar bolita + texto de estado en la columna Estado
                        const estadoCell = triggerEl.closest('tr').querySelector('td:nth-child(5)');
                        if (estadoCell) {
                            const estadoIndicador = nuevoEstado == 1
                                ? `
                                    <div class="d-flex align-items-center">
                                        <span class="status-dot status-dot--active" title="Activo"></span>
                                        <span class="status-dot__label text-success fw-semibold small">Activo</span>
                                    </div>
                                  `
                                : `
                                    <div class="d-flex align-items-center">
                                        <span class="status-dot status-dot--disabled" title="Desactivado"></span>
                                        <span class="status-dot__label text-warning fw-semibold small">Desactivado</span>
                                    </div>
                                  `;
                            estadoCell.innerHTML = estadoIndicador;
                        }

                        // Actualizar icono toggle visualmente y su acción
                        if (nuevoEstado == 1) {
                            triggerEl.classList.remove('bi-toggle-off', 'text-warning');
                            triggerEl.classList.add('bi-toggle-on', 'text-success');
                            triggerEl.title = 'Desactivar';
                            triggerEl.onclick = function() { cambiarEstadoRol(id, this, 0); };
                        } else {
                            triggerEl.classList.remove('bi-toggle-on', 'text-success');
                            triggerEl.classList.add('bi-toggle-off', 'text-warning');
                            triggerEl.title = 'Activar';
                            triggerEl.onclick = function() { cambiarEstadoRol(id, this, 1); };
                        }

                        ModalHandler.success(response.message || MESSAGES.roles.estado.success);
                    } else {
                        // Mantener icono en estado anterior si hay error
                        if (estadoAnterior === 1) {
                            triggerEl.classList.remove('bi-toggle-off', 'text-warning');
                            triggerEl.classList.add('bi-toggle-on', 'text-success');
                            triggerEl.title = 'Desactivar';
                            triggerEl.onclick = function() { cambiarEstadoRol(id, this, 0); };
                        } else {
                            triggerEl.classList.remove('bi-toggle-on', 'text-success');
                            triggerEl.classList.add('bi-toggle-off', 'text-warning');
                            triggerEl.title = 'Activar';
                            triggerEl.onclick = function() { cambiarEstadoRol(id, this, 1); };
                        }
                        ModalHandler.error(response.message || MESSAGES.roles.estado.error);
                    }
                })
                .catch(error => {
                    console.error('Error en cambiarEstadoRol:', error);
                    // Mantener icono en estado anterior si hay error
                    if (estadoAnterior === 1) {
                        triggerEl.classList.remove('bi-toggle-off', 'text-warning');
                        triggerEl.classList.add('bi-toggle-on', 'text-success');
                        triggerEl.title = 'Desactivar';
                        triggerEl.onclick = function() { cambiarEstadoRol(id, this, 0); };
                    } else {
                        triggerEl.classList.remove('bi-toggle-on', 'text-success');
                        triggerEl.classList.add('bi-toggle-off', 'text-warning');
                        triggerEl.title = 'Activar';
                        triggerEl.onclick = function() { cambiarEstadoRol(id, this, 1); };
                    }
                    ModalHandler.error(error && error.message ? error.message : MESSAGES.roles.estado.error);
                });
            },
            function() {
                // Cancelado: no modificar el icono
            },
            botonTexto
        );
    }
}

// Cancelar rol
function cancelarRol(id) {
    ModalHandler.confirm(
        '¿Estás seguro de que deseas cancelar este rol?',
        'Esta acción no se puede deshacer. El rol quedará marcado como cancelado permanentemente.',
        () => {
            const formData = new FormData();
    formData.append('accion', 'cancelar');
            formData.append('id', id);

            standardFetch(window.BASE_URL + 'controllers/RolController.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.success) {
                    ModalHandler.success(response.message);
                    // Recargar la tabla para mostrar los cambios
                    inicializarTablaRoles();
                } else {
                    ModalHandler.error(response.message || 'Error al cancelar el rol');
                }
            })
            .catch(error => {
                console.error('Error en cancelarRol:', error);
                ModalHandler.error(error && error.message ? error.message : 'Error al cancelar el rol');
            });
        }
    );
}

// Ver usuarios del rol
function verUsuariosRol(id) {
    const formData = new FormData();
    formData.append('accion', 'obtener_usuarios');
    formData.append('id', id);

    standardFetch(window.BASE_URL + 'controllers/RolController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (response.success) {
            const data = response.data;
            const usuarios = data.usuarios;
            const rolNombre = data.rol_nombre;
            
            // Actualizar el título del modal con el nombre del rol
            document.getElementById('nombreRolUsuarios').textContent = rolNombre;
            
            // Preparar datos para DataTables (usar arreglo directo si coincide estructura)
            const dtData = Array.isArray(usuarios) ? usuarios : [];
            
            // Mostrar modal usando Bootstrap con gestión de foco
            const modalElement = document.getElementById('modalUsuariosRol');
            const modal = new bootstrap.Modal(modalElement, {
                backdrop: 'static',
                keyboard: false
            });
            
            // Gestión de foco específica para modales estáticos
            // Los modales estáticos necesitan su propia gestión ya que modal-handler.js solo maneja dinámicos
            
            // Manejar foco cuando el modal se cierra completamente
            modalElement.addEventListener('hidden.bs.modal', function() {
                // Destruir DataTable para liberar recursos al cerrar
                if (typeof $ !== 'undefined' && $.fn && $.fn.DataTable && $.fn.DataTable.isDataTable('#tablaUsuariosRol')) {
                    $('#tablaUsuariosRol').DataTable().destroy();
                }
            }, { once: true });
            
            // Inicializar DataTable cuando el modal esté visible para calcular bien anchos
            modalElement.addEventListener('shown.bs.modal', function() {
                if (typeof initDataTable === 'function') {
                    const dt = initDataTable('#tablaUsuariosRol', {
                        data: dtData,
                        columns: [
                            { data: 'nombre' },
                            { data: 'email' },
                            { data: 'estatus', render: function(val) {
                                const active = val === 'A';
                                const badgeText = active ? (EST.activo || 'Activo') : (EST.inactivo || 'Inactivo');
                                return `<span class="badge ${active ? 'bg-success' : 'bg-secondary'}">${badgeText}</span>`;
                            }}
                        ],
                        pageLength: 25,
                        lengthMenu: [10, 25, 50, 100],
                        order: [[0, 'asc']],
                        deferRender: true,
                        columnDefs: [
                            { targets: 2, className: 'text-center', width: '120px' }
                        ]
                    });
                    if (dt && dt.columns) {
                        dt.columns.adjust();
                    }
                }
            }, { once: true });
            
            modal.show();
        } else {
            ModalHandler.error(response.message || 'Error al obtener los usuarios del rol');
        }
    })
    .catch(error => {
        console.error('Error en verUsuariosRol:', error);
        ModalHandler.error(error && error.message ? error.message : 'Error al obtener los usuarios del rol');
    });
}



// Mostrar errores de validación
function mostrarErroresValidacion(errores) {
    limpiarErrores();
    
    for (const campo in errores) {
        const input = document.getElementById(campo);
        if (input) {
            input.classList.add('is-invalid');
            const feedback = input.parentNode.querySelector('.invalid-feedback');
            if (feedback) {
                feedback.textContent = errores[campo];
            }
        }
    }
}

// Nota: Se usa la función limpiarErrores global definida en modal-handler.js

// Nota: Se usa la función formatearFecha global definida en modal-handler.js

// Exposición global de funciones necesarias para onclick
window.nuevoRol = nuevoRol;
window.editarRol = editarRol;
window.confirmarEliminarRol = confirmarEliminarRol;
window.eliminarRol = eliminarRol;
window.cambiarEstadoRol = cambiarEstadoRol;
window.cancelarRol = cancelarRol;
window.verUsuariosRol = verUsuariosRol;

})(); // Fin de la IIFE
