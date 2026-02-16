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
    // const EST = ... (Eliminado por simplificación)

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
        let html = `
            <div class="table-responsive">
                <table class="table table-hover" id="tablaRolesTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre del Rol</th>
                            <th>Descripción</th>
                            <th>Usuarios</th>
                            <th class="text-center">Estatus</th>
                            <th>Fecha Creación</th>
                            <th>Acciones</th>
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
                            <span class="status-dot status-dot--active" title="Activo"></span>
                            <span class="status-dot__label text-success fw-semibold small">Activo</span>
                        </div>
                    `;
                    break;
                case 'D':
                    estadoIndicador = `
                        <div class="d-flex align-items-center">
                            <span class="status-dot status-dot--disabled" title="Desactivado"></span>
                            <span class="status-dot__label text-warning fw-semibold small">Desactivado</span>
                        </div>
                    `;
                    break;
                case 'B':
                    estadoIndicador = `
                        <div class="d-flex align-items-center">
                            <span class="status-dot status-dot--inactive" title="Eliminado"></span>
                            <span class="status-dot__label text-danger fw-semibold small">Eliminado</span>
                        </div>
                    `;
                    break;
                default:
                    estadoIndicador = `
                        <div class="d-flex align-items-center">
                            <span class="status-dot status-dot--inactive" title="Desconocido"></span>
                            <span class="status-dot__label text-muted fw-semibold small">Desconocido</span>
                        </div>
                    `;
                    break;
            }
            html += `
                        <tr>
                            <td>${rol.id}</td>
                            <td><strong>${rol.nombre}</strong></td>
                            <td>${rol.descripcion || 'Sin descripción'}</td>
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
                        { targets: -1, orderable: false, className: 'no-sort text-center text-nowrap' }
                    ],
                    order: [[0, 'desc']]
                });
            } else {
                console.warn('initDataTable no está disponible');
            }
            if (typeof bootstrap !== 'undefined' && tablaRolesDiv.querySelector('[data-bs-toggle="tooltip"]')) {
                const tEls = tablaRolesDiv.querySelectorAll('[data-bs-toggle="tooltip"]');
                tEls.forEach(el => new bootstrap.Tooltip(el));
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
    const title = 'Nuevo Rol';
    document.getElementById('modalRolTitle').textContent = title;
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
            const title = 'Editar Rol';
            document.getElementById('modalRolTitle').textContent = title;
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
            const errorMsg = response.message || 'Error al obtener los datos del rol';
            ModalHandler.error(errorMsg);
        }
    })
    .catch(error => {
        console.error('Error en editarRol:', error);
        const errorMsg = error && error.message ? error.message : 'Error al obtener los datos del rol';
        ModalHandler.error(errorMsg);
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
                const errorMsg = response.message || 'Error al guardar el rol';
                ModalHandler.error(errorMsg);
            }
        }
    })
    .catch(error => {
        console.error('Error en guardarRol:', error);
        const errorMsg = error && error.message ? error.message : 'Error al guardar el rol';
        ModalHandler.error(errorMsg);
    });
}


// Cambiar estado del rol usando icono toggle
function cambiarEstadoRol(id, triggerEl, nuevoEstado) {
    const estadoAnterior = nuevoEstado === 1 ? 0 : 1;
    const estadoTexto = nuevoEstado === 1 ? 'activar' : 'desactivar';
    const botonTexto = nuevoEstado === 1 ? 'Activar' : 'Desactivar';

    if (typeof ModalHandler !== 'undefined') {
        const confirmTitle = 'Confirmar Cambio de Estado';
        const confirmBodyTemplate = '¿Estás seguro de que deseas {accion} este rol?';
        
        ModalHandler.confirm(
            confirmTitle,
            confirmBodyTemplate.replace('{accion}', estadoTexto),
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
                            const activeText = 'Activo';
                            const inactiveText = 'Desactivado';
                            
                            const estadoIndicador = nuevoEstado == 1
                                ? `
                                    <div class="d-flex align-items-center">
                                        <span class="status-dot status-dot--active" title="${activeText}"></span>
                                        <span class="status-dot__label text-success fw-semibold small">${activeText}</span>
                                    </div>
                                  `
                                : `
                                    <div class="d-flex align-items-center">
                                        <span class="status-dot status-dot--disabled" title="${inactiveText}"></span>
                                        <span class="status-dot__label text-warning fw-semibold small">${inactiveText}</span>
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

                        ModalHandler.success(response.message || 'Estado actualizado correctamente');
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
                        ModalHandler.error(response.message || 'Error al cambiar el estado');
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
                    ModalHandler.error(error && error.message ? error.message : 'Error al cambiar el estado');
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
    const confirmTitle = '¿Estás seguro de que deseas cancelar este rol?';
    const confirmBody = 'Esta acción no se puede deshacer. El rol quedará marcado como cancelado permanentemente.';

    ModalHandler.confirm(
        confirmTitle,
        confirmBody,
        'warning', // Added explicit type to match signature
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
                    const errorMsg = response.message || 'Error al cancelar el rol';
                    ModalHandler.error(errorMsg);
                }
            })
            .catch(error => {
                console.error('Error en cancelarRol:', error);
                const errorMsg = error && error.message ? error.message : 'Error al cancelar el rol';
                ModalHandler.error(errorMsg);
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
                                const estatusText = active ? 'Activo' : 'Desactivado';
                                return `<span class="badge bg-${active ? 'success' : 'secondary'}">${estatusText}</span>`;
                            }},
                            { data: 'fecha_registro', render: function(val) {
                                return formatearFecha(val);
                            }}
                        ],
                        pageLength: 5,
                        lengthMenu: [[5, 10, 25], [5, 10, 25]],
                        order: [[0, 'asc']]
                    });
                }
            }, { once: true });
            
            modal.show();
        } else {
            const errorMsg = response.message || 'Error al obtener los usuarios del rol';
            ModalHandler.error(errorMsg);
        }
    })
    .catch(error => {
        console.error('Error en verUsuariosRol:', error);
        const errorMsg = error && error.message ? error.message : 'Error al obtener los usuarios del rol';
        ModalHandler.error(errorMsg);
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
window.cambiarEstadoRol = cambiarEstadoRol;
window.cancelarRol = cancelarRol;
window.verUsuariosRol = verUsuariosRol;

})(); // Fin de la IIFE
