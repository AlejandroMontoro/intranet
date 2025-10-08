// roles.js - Funcionalidad para la gestión de roles

// Protección contra carga múltiple del script usando IIFE
(function() {
    'use strict';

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
function registrarEventListeners() {
    const formRol = document.getElementById('formRol');
    if (formRol) {
        // Remover event listener existente si existe
        formRol.removeEventListener('submit', guardarRol);
        // Agregar el event listener
        formRol.addEventListener('submit', guardarRol);
        return true;
    }
    return false;
}

// Inicializar DataTable
function inicializarTablaRoles() {
    const formData = new FormData();
    formData.append('action', 'listar');
    
    fetch(window.BASE_URL + 'controllers/RolController.php', {
        method: 'POST',
        body: formData,
    })
    .then(res => res.json())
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
                            <th>Estado</th>
                            <th>Fecha Creación</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
        `;
        
        roles.forEach(rol => {
            
            // Crear indicador de estado visual con puntos de colores
            let estadoIndicador = '';
            let estadoTexto = '';
            let estadoColor = '';
            
            // Sistema de estatus con códigos: A (Activo-verde), D (Desactivado-naranja), B (Baja-rojo)
            switch(rol.estatus) {
                case 'A':
                    estadoColor = '#28a745'; // Verde
                    estadoTexto = 'Activo';
                    break;
                case 'D':
                    estadoColor = '#fd7e14'; // Naranja
                    estadoTexto = 'Desactivado';
                    break;
                case 'B':
                    estadoColor = '#dc3545'; // Rojo
                    estadoTexto = 'Baja';
                    break;
                default:
                    estadoColor = '#6c757d'; // Gris
                    estadoTexto = 'Desconocido';
            }
            
            estadoIndicador = `
                <div class="d-flex align-items-center">
                    <span class="status-dot me-2" style="width: 10px; height: 10px; border-radius: 50%; background-color: ${estadoColor}; display: inline-block; box-shadow: 0 0 0 2px ${estadoColor}33;"></span>
                    <span style="color: ${estadoColor}; font-weight: 600; font-size: 0.875rem;">${estadoTexto}</span>
                </div>
            `;
            
            html += `
                        <tr>
                            <td>${rol.id}</td>
                            <td><strong>${rol.nombre}</strong></td>
                            <td>${rol.descripcion || 'Sin descripción'}</td>
                            <td class="text-center">${rol.total_usuarios || 0}</td>
                            <td>${estadoIndicador}</td>
                            <td>${formatearFecha(rol.fecha_creacion)}</td>
                            <td>
                                 <div class="d-flex gap-2 justify-content-center align-items-center">
                                     <i class="bi bi-pencil text-primary fs-5 cursor-pointer action-icon" onclick="editarRol(${rol.id})" title="Editar"></i>
                                     <i class="bi bi-trash text-danger fs-5 cursor-pointer action-icon" onclick="confirmarEliminarRol(${rol.id})" title="Eliminar"></i>
                                     <i class="bi bi-people text-info fs-5 cursor-pointer action-icon" onclick="verUsuariosRol(${rol.id})" title="Ver usuarios"></i>
                                     <div class="form-check form-switch">
                                         <input class="form-check-input" type="checkbox" id="switch_${rol.id}" ${rol.estatus === 'A' ? 'checked' : ''} onchange="cambiarEstadoRol(${rol.id}, this.checked ? 1 : 0)" title="${rol.estatus === 'A' ? 'Desactivar' : 'Activar'}"${rol.estatus === 'B' ? ' disabled' : ''}>
                                     </div>
                                 </div>
                             </td>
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
            if (typeof DataTable !== 'undefined') {
                new DataTable('#tablaRolesTable', {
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
    .catch(() => {
        const tablaRolesDiv = document.getElementById('tablaRoles');
        if (tablaRolesDiv) {
            tablaRolesDiv.innerHTML = `
                <div class="alert alert-danger">Error al cargar los roles.</div>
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
    registrarEventListeners();
    
    // Aplicar solución completa para aria-hidden
    const modalElement = document.getElementById('modalRol');
    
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
    }, 50);
}

// Editar rol
function editarRol(id) {
    const formData = new FormData();
    formData.append('action', 'obtener');
    formData.append('id', id);

    fetch(window.BASE_URL + 'controllers/RolController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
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
            registrarEventListeners();
            
            // Aplicar solución completa para aria-hidden
            const modalElement = document.getElementById('modalRol');
            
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
            }, 50);
        } else {
            ModalHandler.error(response.message || 'Error al obtener los datos del rol');
        }
    })
    .catch(error => {
        console.error('Error en editarRol:', error);
        ModalHandler.error('Error al obtener los datos del rol');
    });
}

// Guardar rol
function guardarRol(event) {
    event.preventDefault();
    
    const form = document.getElementById('formRol');
    const formData = new FormData(form);
    const rolId = document.getElementById('rolId').value;
    
    formData.append('action', rolId ? 'actualizar' : 'crear');
    if (rolId) {
        formData.append('id', rolId);
    }
    
    fetch(window.BASE_URL + 'controllers/RolController.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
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
        ModalHandler.error('Error al guardar el rol');
    });
}

// Confirmar eliminar rol
function confirmarEliminarRol(id) {
    if (typeof ModalHandler !== 'undefined') {
        ModalHandler.confirm(
            'Confirmar Eliminación',
            '¿Estás seguro de que deseas eliminar este rol?<br><small class="text-muted">Esta acción no se puede deshacer. Los usuarios asignados a este rol perderán sus permisos.</small>',
            'warning',
            function() {
                eliminarRol(id);
            }
        );
    } else {
        // Fallback simple
        if (confirm('¿Estás seguro de que deseas eliminar este rol?')) {
            eliminarRol(id);
        }
    }
}

// Eliminar rol
function eliminarRol(id) {
    const formData = new FormData();
    formData.append('action', 'eliminar');
    formData.append('id', id);

    fetch(window.BASE_URL + 'controllers/RolController.php', {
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
    .then(response => {
        if (response.success) {
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.success(response.message || 'Rol eliminado correctamente');
            } else {
                alert(response.message || 'Rol eliminado correctamente');
            }
            inicializarTablaRoles();
        } else {
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.error(response.message || 'Error al eliminar el rol');
            } else {
                alert(response.message || 'Error al eliminar el rol');
            }
        }
    })
    .catch(error => {
        console.error('Error en eliminarRol:', error);
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.error('Error al eliminar el rol: ' + error.message);
        } else {
            alert('Error al eliminar el rol: ' + error.message);
        }
    });
}

// Cambiar estado del rol
function cambiarEstadoRol(id, nuevoEstado) {
    const switchElement = document.getElementById(`switch_${id}`);
    const estadoAnterior = !nuevoEstado; // Estado anterior es el opuesto al nuevo
    
    // Revertir temporalmente el switch para mostrar el estado anterior durante la confirmación
    if (switchElement) {
        switchElement.checked = estadoAnterior;
    }
    
    const estadoTexto = nuevoEstado === 1 ? 'activar' : 'desactivar';
    const botonTexto = nuevoEstado === 1 ? 'Activar' : 'Desactivar';
    
    if (typeof ModalHandler !== 'undefined') {
        ModalHandler.confirm(
            'Confirmar Cambio de Estado',
            `¿Estás seguro de que deseas ${estadoTexto} este rol?`,
            'warning',
            function() {
                // Cambiar el switch al nuevo estado
                if (switchElement) {
                    switchElement.checked = nuevoEstado;
                }
                
                const formData = new FormData();
    formData.append('action', 'cambiar_estado');
    formData.append('id', id);
    formData.append('activo', nuevoEstado);

    fetch(window.BASE_URL + 'controllers/RolController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(response => {
        if (response.success) {
            // Mantener el estado del switch como está (ya se cambió por el usuario)
            // Actualizar también el indicador de estado en la columna Estado
            const estadoCell = switchElement.closest('tr').querySelector('td:nth-child(5)');
            if (estadoCell) {
                let estadoIndicador;
                if (nuevoEstado == 1) {
                    // Rol activo - verde
                    estadoIndicador = `
                        <div class="d-flex align-items-center">
                            <span class="rounded-circle me-2" style="width: 8px; height: 8px; background-color: #28a745;"></span>
                            <span style="color: #28a745; font-weight: 500;">Activo</span>
                        </div>
                    `;
                } else {
                    // Rol desactivado - naranja
                    estadoIndicador = `
                        <div class="d-flex align-items-center">
                            <span class="rounded-circle me-2" style="width: 8px; height: 8px; background-color: #fd7e14;"></span>
                            <span style="color: #fd7e14; font-weight: 500;">Desactivado</span>
                        </div>
                    `;
                }
                estadoCell.innerHTML = estadoIndicador;
            }
            
            ModalHandler.success(response.message);
        } else {
            // Revertir el switch si hay error
            if (switchElement) {
                switchElement.checked = estadoAnterior;
            }
            ModalHandler.error(response.message || 'Error al cambiar el estado del rol');
        }
    })
    .catch(error => {
        console.error('Error en cambiarEstadoRol:', error);
        // Revertir el switch si hay error
        if (switchElement) {
            switchElement.checked = estadoAnterior;
        }
        ModalHandler.error('Error al cambiar el estado del rol');
    });
            },
            function() {
                // Función de cancelación - mantener el estado anterior
                if (switchElement) {
                    switchElement.checked = estadoAnterior;
                }
            },
            botonTexto
        );
    } else {
        // Si no hay ModalHandler, revertir el switch
        if (switchElement) {
            switchElement.checked = estadoAnterior;
        }
    }
}

// Cancelar rol
function cancelarRol(id) {
    ModalHandler.confirm(
        '¿Estás seguro de que deseas cancelar este rol?',
        'Esta acción no se puede deshacer. El rol quedará marcado como cancelado permanentemente.',
        () => {
            const formData = new FormData();
            formData.append('action', 'cancelar');
            formData.append('id', id);

            fetch(window.BASE_URL + 'controllers/RolController.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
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
                ModalHandler.error('Error al cancelar el rol');
            });
        }
    );
}

// Ver usuarios del rol
function verUsuariosRol(id) {
    const formData = new FormData();
    formData.append('action', 'obtener_usuarios');
    formData.append('id', id);

    fetch(window.BASE_URL + 'controllers/RolController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(response => {
        if (response.success) {
            const data = response.data;
            const usuarios = data.usuarios;
            const rolNombre = data.rol_nombre;
            
            // Actualizar el título del modal con el nombre del rol
            document.getElementById('nombreRolUsuarios').textContent = rolNombre;
            
            let contenido = '';
            
            if (usuarios.length > 0) {
                contenido = '<div class="list-group">';
                usuarios.forEach(function(usuario) {
                    contenido += `
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong>${usuario.nombre}</strong>
                                <br><small class="text-muted">${usuario.email}</small>
                            </div>
                            <span class="badge bg-${usuario.estatus === 'A' ? 'success' : 'secondary'}">
                                ${usuario.estatus === 'A' ? 'Activo' : 'Inactivo'}
                            </span>
                        </div>
                    `;
                });
                contenido += '</div>';
            } else {
                contenido = '<p class="text-muted text-center">No hay usuarios asignados a este rol.</p>';
            }
            
            document.getElementById('listaUsuariosRol').innerHTML = contenido;
            
            // Mostrar modal usando Bootstrap con gestión de foco
            const modalElement = document.getElementById('modalUsuariosRol');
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
            
            modal.show();
        } else {
            ModalHandler.error(response.message || 'Error al obtener los usuarios del rol');
        }
    })
    .catch(error => {
        console.error('Error en verUsuariosRol:', error);
        ModalHandler.error('Error al obtener los usuarios del rol');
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

// Limpiar errores de validación
function limpiarErrores() {
    const inputs = document.querySelectorAll('.is-invalid');
    inputs.forEach(input => {
        input.classList.remove('is-invalid');
    });
}

// Función auxiliar para formatear fechas
function formatearFecha(fecha) {
    if (!fecha) return 'N/A';
    const date = new Date(fecha);
    return date.toLocaleDateString('es-ES', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Exposición global de funciones necesarias para onclick
window.nuevoRol = nuevoRol;
window.editarRol = editarRol;
window.confirmarEliminarRol = confirmarEliminarRol;
window.eliminarRol = eliminarRol;
window.cambiarEstadoRol = cambiarEstadoRol;
window.cancelarRol = cancelarRol;
window.verUsuariosRol = verUsuariosRol;

})(); // Fin de la IIFE