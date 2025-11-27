// usuarios.js - Funcionalidad para la gestión de usuarios

// Protección contra carga múltiple del script usando IIFE
(function() {
    'use strict';

    // Normalizar BASE_URL para asegurar barra final y evitar rutas incorrectas
    if (typeof window !== 'undefined') {
        var __baseRaw = window.BASE_URL || '/';
        window.BASE_URL = __baseRaw.endsWith('/') ? __baseRaw : (__baseRaw + '/');
    }

// Solo ejecutar inicializarTablaUsuarios si estamos en la página de usuarios
if (document.getElementById('tablaUsuarios')) {
    inicializarTablaUsuarios();
}

// Inicializar cuando el documento esté listo
document.addEventListener('DOMContentLoaded', function() {
    // Event listener para el formulario de usuario
    const formUsuario = document.getElementById('formUsuario');
    if (formUsuario) {
        formUsuario.addEventListener('submit', guardarUsuario);
    }
    
    // Event listener para el checkbox de cambio de contraseña
    const cambiarPasswordCheckbox = document.getElementById('cambiarPassword');
    if (cambiarPasswordCheckbox) {
        cambiarPasswordCheckbox.addEventListener('change', togglePasswordField);
    }
    
    // Cargar roles para los selectores
    cargarRoles();
});

// Función alternativa para registrar el event listener si DOMContentLoaded ya pasó
function registrarEventListenersUsuarios() {
    const formRegistrado = registrarEventListener('formUsuario', 'submit', guardarUsuario);
    registrarEventListener('cambiarPassword', 'change', togglePasswordField);
    
    return formRegistrado;
}

// Función para manejar el toggle del campo de contraseña
function togglePasswordField() {
    const nuevaPasswordGroup = document.getElementById('nuevaPasswordGroup');
    if (this.checked) {
        nuevaPasswordGroup.style.display = 'block';
    } else {
        nuevaPasswordGroup.style.display = 'none';
        document.getElementById('nuevaPassword').value = '';
    }
}

// Inicializar DataTable
function inicializarTablaUsuarios() {
    const formData = new FormData();
    formData.append('accion', 'listar');
    
    standardFetch(window.BASE_URL + 'controllers/UsuarioController.php', {
        method: 'POST',
        body: formData,
    })
    .then(response => {
        if (response.success) {
            const usuarios = Array.isArray(response.data) ? response.data : [];
            const H = (window.MESSAGES && MESSAGES.usuarios && MESSAGES.usuarios.table && MESSAGES.usuarios.table.headers) || {};
            const EST = (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.estatus) || {};
            let html = `
                <div class="table-responsive">
                    <table class="table table-hover table-compact" id="tablaUsuariosTable">
                        <thead>
                            <tr>
                                <th>${H.id || 'ID'}</th>
                                <th>${H.nombreCompleto || 'Nombre Completo'}</th>
                                <th>${H.email || 'Email'}</th>
                                <th>${H.rol || 'Rol'}</th>
                                <th>${H.ultimoAcceso || 'Último Acceso'}</th>
                                <th class="text-center">${H.estatus || 'Estatus'}</th>
                                <th>${H.acciones || 'Acciones'}</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            usuarios.forEach(usuario => {
                const fechaCreacion = usuario.fecha_creacion || ((window.MESSAGES && MESSAGES.generales && MESSAGES.generales.noDisponible) || 'No disponible');
                // Mostrar bolita + texto de estado
                let estadoIndicador;
                switch (usuario.estatus) {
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
                                <td>${usuario.id}</td>
                                <td>${usuario.nombre_completo}</td>
                                <td>${usuario.email}</td>
                                <td>${usuario.roles}</td>
                                <td>${usuario.ultimo_login}</td>
                                <td>${estadoIndicador}</td>
                                <td>${usuario.acciones}</td>
                            </tr>
                `;
            });
            
            html += `
                        </tbody>
                    </table>
                </div>
            `;
            
            // Actualizar el contenido de la tabla
            const contenedorTabla = document.getElementById('tablaUsuarios');
            if (contenedorTabla) {
                contenedorTabla.innerHTML = html;
                
                // Inicializar DataTable usando función centralizada
                if (typeof initDataTable !== 'undefined') {
                    initDataTable('#tablaUsuariosTable', {
                        columnDefs: [
                            { targets: -1, orderable: false }
                        ],
                        order: [[0, 'desc']]
                    });
                }
            }
        } else {
            console.error('Error al cargar usuarios:', response.message);
            const contenedorTabla = document.getElementById('tablaUsuarios');
            if (contenedorTabla) {
                contenedorTabla.innerHTML = `
                    <div class="alert alert-danger" role="alert">
                        ${response.message || 'Error al cargar la lista de usuarios'}
                    </div>
                `;
            }
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.error(response.message || 'Error al cargar la lista de usuarios');
            }
        }
    })
    .catch(error => {
        console.error('Error al cargar usuarios:', error);
        const contenedorTabla = document.getElementById('tablaUsuarios');
        if (contenedorTabla) {
            contenedorTabla.innerHTML = `
                <div class="alert alert-warning" role="alert">${error.message || 'Error al cargar usuarios'}</div>
            `;
        }
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.warning(error.message || 'Error al cargar usuarios');
        }
    });
}



// Cargar roles disponibles
function cargarRoles() {
    const formData = new FormData();
    formData.append('accion', 'obtener_roles');
    
    standardFetch(window.BASE_URL + 'controllers/UsuarioController.php', {
        method: 'POST',
        body: formData,
    })
    .then(response => {
        if (response.success) {
            const roles = response.data;
            
            // Actualizar selector de filtro de roles
            const filtroRol = document.getElementById('filtroRol');
            if (filtroRol) {
                filtroRol.innerHTML = '<option value="">Todos los roles</option>';
                roles.forEach(rol => {
                    if (rol.estatus === 'A') { // Solo roles activos
                        filtroRol.innerHTML += `<option value="${rol.id}">${rol.nombre}</option>`;
                    }
                });
            }
            
            // Actualizar selector de roles en el modal (selección única)
            const usuarioRoles = document.getElementById('usuarioRoles');
            if (usuarioRoles) {
                usuarioRoles.innerHTML = '';
                roles.forEach(rol => {
                    if (rol.estatus === 'A') { // Solo roles activos
                        usuarioRoles.innerHTML += `
                            <div class="form-check">
                                <input class="form-check-input" type="radio" value="${rol.id}" id="rol_${rol.id}" name="rol_id">
                                <label class="form-check-label" for="rol_${rol.id}">
                                    ${rol.nombre}
                                    <small class="text-muted d-block">${rol.descripcion || ''}</small>
                                </label>
                            </div>
                        `;
                    }
                });
            }
        }
    })
    .catch(error => {
        console.error('Error al cargar roles:', error);
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.error(error.message || 'Error al cargar roles');
        }
    });
}

// Nuevo usuario
function nuevoUsuario() {
    document.getElementById('modalUsuarioTitle').textContent = 'Nuevo Usuario';
    document.getElementById('formUsuario').reset();
    document.getElementById('usuarioId').value = '';
    document.getElementById('passwordGroup').style.display = 'block';
    document.getElementById('usuarioPassword').required = true;
    document.getElementById('usuarioIdInput').readOnly = false;
    
    // Ocultar sección de cambio de contraseña para nuevos usuarios
    document.getElementById('passwordChangeSection').style.display = 'none';
    
    limpiarErrores();
    
    // Cargar roles disponibles
    cargarRoles();
    
    // Limpiar selección de rol (radio)
    const radios = document.querySelectorAll('input[name="rol_id"]');
    radios.forEach(r => r.checked = false);
    
    // Configurar eventos del formulario antes de mostrar modal
    registrarEventListenersUsuarios();
    
    // Mostrar modal con Bootstrap nativo
    const modalElement = document.getElementById('modalUsuario');
    const modal = new bootstrap.Modal(modalElement, {
        backdrop: 'static',
        keyboard: false
    });
    modal.show();
}

// Editar usuario
function editarUsuario(id) {
    const formData = new FormData();
    formData.append('accion', 'obtener');
    formData.append('id', id);

    standardFetch(window.BASE_URL + 'controllers/UsuarioController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (response.success) {
            const usuario = response.data;
            document.getElementById('modalUsuarioTitle').textContent = 'Editar Usuario';
            document.getElementById('usuarioId').value = usuario.id_usuario;
            document.getElementById('usuarioIdInput').value = usuario.id_usuario;
            document.getElementById('usuarioIdInput').readOnly = true;
            document.getElementById('usuarioNombres').value = usuario.nombres;
            document.getElementById('usuarioApellidos').value = usuario.apellidos;
            document.getElementById('usuarioEmail').value = usuario.email;
            document.getElementById('usuarioEstatus').value = usuario.estatus;
            
            // Ocultar campo de contraseña en edición y mostrar sección de cambio
            document.getElementById('passwordGroup').style.display = 'none';
            document.getElementById('usuarioPassword').required = false;
            document.getElementById('passwordChangeSection').style.display = 'block';
            
            // Resetear campos de cambio de contraseña
            document.getElementById('cambiarPassword').checked = false;
            document.getElementById('nuevaPassword').value = '';
            document.getElementById('nuevaPasswordGroup').style.display = 'none';
            
            // Cargar roles disponibles antes de marcar los del usuario
            cargarRoles();
            
            // Marcar rol del usuario después de un pequeño delay para asegurar que los roles se carguen
            setTimeout(() => {
                const radios = document.querySelectorAll('input[name="rol_id"]');
                radios.forEach(r => r.checked = false);
                
                if (usuario.roles && Array.isArray(usuario.roles) && usuario.roles.length > 0) {
                    const rolSeleccionado = usuario.roles[0];
                    const radio = document.getElementById(`rol_${rolSeleccionado.id}`);
                    if (radio) {
                        radio.checked = true;
                    }
                }
            }, 500);
            
            limpiarErrores();
            
            // Configurar eventos del formulario para edición
            registrarEventListenersUsuarios();
            
            // Mostrar modal con Bootstrap nativo
            const modalElement = document.getElementById('modalUsuario');
            const modal = new bootstrap.Modal(modalElement, {
                backdrop: 'static',
                keyboard: false
            });
            modal.show();
        } else {
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.error(response.message || 'Error al obtener los datos del usuario');
            }
        }
    })
    .catch(error => {
        console.error('Error al obtener usuario:', error);
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.error(error.message || 'Error al obtener el usuario');
        }
    });
}



// Guardar usuario (crear o actualizar)
function guardarUsuario(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    
    // Determinar si es creación o actualización
    const usuarioId = document.getElementById('usuarioId').value;
    const accion = usuarioId ? 'actualizar' : 'crear';
    formData.append('accion', accion);
    
    if (usuarioId) {
        formData.append('id', usuarioId);
        
        // Si es edición y se quiere cambiar la contraseña
        const cambiarPassword = document.getElementById('cambiarPassword');
        if (cambiarPassword && cambiarPassword.checked) {
            const nuevaPassword = document.getElementById('nuevaPassword').value;
            if (nuevaPassword) {
                formData.append('nueva_password', nuevaPassword);
            }
        }
    }
    
    // Obtener rol seleccionado (selección única)
    const radioSeleccionado = document.querySelector('input[name="rol_id"]:checked');
    
    // Validar que haya un rol seleccionado
    if (!radioSeleccionado) {
        mostrarErrores('Debes seleccionar un rol para el usuario');
        return;
    }
    
    // Reflejar en FormData usando el mismo parámetro esperado por el backend
    formData.delete('roles[]');
    formData.append('roles[]', radioSeleccionado.value);
    
    // Validaciones del lado cliente
    if (!validarFormulario(form)) {
        return;
    }
    
    // Mostrar indicador de carga
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
        const prog = (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.progresoGuardando) || 'Guardando...';
        submitBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>${prog}`;
    submitBtn.disabled = true;
    
    standardFetch(window.BASE_URL + 'controllers/UsuarioController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (response.success) {
            // Cerrar modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('modalUsuario'));
            modal.hide();
            
            // Mostrar mensaje de éxito
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.success(response.message || 'Usuario guardado exitosamente');
            }
            
            // Recargar tabla y estadísticas
            inicializarTablaUsuarios();
        } else {
            mostrarErrores(response.message);
        }
    })
    .catch(error => {
        console.error('Error al guardar usuario:', error);
        mostrarErrores(error.message || 'Error al guardar el usuario');
    })
    .finally(() => {
        // Restaurar botón
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
}

// Cambiar estado del usuario
function cambiarEstadoUsuario(id, nuevoEstado) {
    const estadoTexto = nuevoEstado === 'A' ? MESSAGES.generales.activar : MESSAGES.generales.desactivar;
    const botonTexto = nuevoEstado === 'A' ? 'Activar' : 'Desactivar';
    
    if (typeof ModalHandler !== 'undefined') {
        ModalHandler.confirm(
            MESSAGES.usuarios.estado.confirmTitle,
            formatMsg(MESSAGES.usuarios.estado.confirmBody, { accion: estadoTexto }),
            'warning',
            function() {
                const formData = new FormData();
    formData.append('accion', 'cambiar_estado');
                formData.append('id', id);
                formData.append('estado', nuevoEstado);
                
                standardFetch(window.BASE_URL + 'controllers/UsuarioController.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (response.success) {
                        ModalHandler.success(response.message || MESSAGES.usuarios.estado.success);
                        inicializarTablaUsuarios();
                    } else {
                        ModalHandler.error(response.message || MESSAGES.usuarios.estado.error);
                    }
                })
                .catch(error => {
                    console.error('Error al cambiar estado de usuario:', error);
                    ModalHandler.error(error.message || MESSAGES.usuarios.estado.error);
                });
            },
            null,
            botonTexto
        );
    }
}

// Confirmar eliminación de usuario
function confirmarEliminarUsuario(id) {
    if (typeof ModalHandler !== 'undefined') {
        ModalHandler.confirm(
            'Confirmar Eliminación',
            '¿Estás seguro de que deseas eliminar este usuario?<br><small class="text-muted">Esta acción no se puede deshacer.</small>',
            'warning',
            function() {
                eliminarUsuario(id);
            }
        );
    }
}

// Eliminar usuario
function eliminarUsuario(id) {
    const formData = new FormData();
    formData.append('accion', 'eliminar');
    formData.append('id', id);
    
    fetch(window.BASE_URL + 'controllers/UsuarioController.php', {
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
            ModalHandler.success(response.message || MESSAGES.usuarios.eliminar.success);
            inicializarTablaUsuarios();
        } else {
            ModalHandler.error(response.message || MESSAGES.usuarios.eliminar.error);
        }
    })
    .catch(error => {
        console.error('Error al eliminar usuario:', error);
        ModalHandler.error(formatMsg(MESSAGES.usuarios.eliminar.errorConnection, { detalle: error.message || '' }));
    });
}

// Validar formulario
function validarFormulario(form) {
    limpiarErrores();
    let esValido = true;
    
    // Validar ID de usuario
    const usuarioIdInput = form.querySelector('#usuarioIdInput');
    if (usuarioIdInput && !usuarioIdInput.readOnly) {
        const idUsuario = usuarioIdInput.value.trim();
        if (!idUsuario) {
            mostrarErrorCampo('usuarioIdInput', 'El ID de usuario es requerido');
            esValido = false;
        } else if (idUsuario.length < 3) {
            mostrarErrorCampo('usuarioIdInput', 'El ID debe tener al menos 3 caracteres');
            esValido = false;
        }
    }
    
    // Validar nombres
    const nombres = form.querySelector('#usuarioNombres').value.trim();
    if (!nombres) {
        mostrarErrorCampo('usuarioNombres', 'Los nombres son requeridos');
        esValido = false;
    }
    
    // Validar apellidos
    const apellidos = form.querySelector('#usuarioApellidos').value.trim();
    if (!apellidos) {
        mostrarErrorCampo('usuarioApellidos', 'Los apellidos son requeridos');
        esValido = false;
    }
    
    // Validar email
    const email = form.querySelector('#usuarioEmail').value.trim();
    if (!email) {
        mostrarErrorCampo('usuarioEmail', 'El email es requerido');
        esValido = false;
    } else if (!validarEmail(email)) {
        mostrarErrorCampo('usuarioEmail', 'El formato del email no es válido');
        esValido = false;
    }
    
    // Validar contraseña (solo en creación)
    const passwordField = form.querySelector('#usuarioPassword');
    if (passwordField && passwordField.required) {
        const password = passwordField.value;
        if (!password) {
            mostrarErrorCampo('usuarioPassword', 'La contraseña es requerida');
            esValido = false;
        }
    }
    
    return esValido;
}

// Validación de email: se utiliza la función global `validarEmail` definida
// en `assets/js/modal-handler.js` para mantener consistencia en toda la app.

// Mostrar errores generales
function mostrarErrores(mensaje) {
    ModalHandler.error(mensaje);
}

// Limpiar errores del formulario


// Filtrar usuarios por rol
function filtrarPorRol() {
    const filtroRol = document.getElementById('filtroRol');
    const filtroEstatus = document.getElementById('filtroEstatus');
    
    if (filtroRol || filtroEstatus) {
        // Recargar tabla con filtros aplicados
        inicializarTablaUsuarios();
    }
}

// Buscar usuarios
function buscarUsuarios() {
    const termino = document.getElementById('buscarUsuario').value.trim();
    
    // Si hay DataTable inicializado, usar su función de búsqueda
    if (typeof $ !== 'undefined' && $.fn.DataTable && $.fn.DataTable.isDataTable('#tablaUsuariosTable')) {
        $('#tablaUsuariosTable').DataTable().search(termino).draw();
    }
}

// Ver detalles del usuario
function verUsuario(id) {
    const formData = new FormData();
    formData.append('accion', 'obtener');
    formData.append('id', id);

    fetch(window.BASE_URL + 'controllers/UsuarioController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(response => {
        if (response.success) {
            const usuario = response.data;
            
            // Llenar los datos del modal
            document.getElementById('idUsuarioDetalle').textContent = usuario.id_usuario;
            document.getElementById('nombreCompletoDetalle').textContent = `${usuario.nombres} ${usuario.apellidos}`;
            document.getElementById('emailDetalle').querySelector('span').textContent = usuario.email;
            document.getElementById('fechaRegistroDetalle').textContent = formatearFecha(usuario.fecha_creacion);
            document.getElementById('ultimoAccesoDetalle').textContent = usuario.ultimo_login ? formatearFecha(usuario.ultimo_login) : 'Nunca';
            
            // Estado del usuario
            const estadoDetalle = document.getElementById('estadoDetalle');
            const estadoTextoDetalle = document.getElementById('estadoTextoDetalle');
            
            switch (usuario.estatus) {
                case 'A':
                    estadoDetalle.className = 'badge bg-success';
                    estadoDetalle.textContent = 'Activo';
                    estadoTextoDetalle.textContent = 'Usuario activo en el sistema';
                    break;
                case 'D':
                    estadoDetalle.className = 'badge bg-warning';
                    estadoDetalle.textContent = 'Desactivado';
                    estadoTextoDetalle.textContent = 'Usuario temporalmente desactivado';
                    break;
                case 'B':
                    estadoDetalle.className = 'badge bg-danger';
                    estadoDetalle.textContent = 'Eliminado';
                    estadoTextoDetalle.textContent = 'Usuario eliminado del sistema';
                    break;
                default:
                    estadoDetalle.className = 'badge bg-secondary';
                    estadoDetalle.textContent = 'Desconocido';
                    estadoTextoDetalle.textContent = 'Estado no definido';
            }
            
            // Avatar
            const avatarDetalle = document.getElementById('avatarDetalle');
            const nombreCompleto = `${usuario.nombres} ${usuario.apellidos || ''}`.trim();
            const iniciales = getInitials(nombreCompleto);
            const colorAvatar = getAvatarColor(usuario.id_usuario);
            avatarDetalle.className = `avatar-circle-large ${colorAvatar}`;
            avatarDetalle.textContent = iniciales;
            
            // Roles del usuario
            const rolesDetalle = document.getElementById('rolesDetalle');
            rolesDetalle.innerHTML = '';
            
            if (usuario.roles && Array.isArray(usuario.roles) && usuario.roles.length > 0) {
                usuario.roles.forEach(rol => {
                    const rolBadge = document.createElement('span');
                    rolBadge.className = 'badge bg-info me-1';
                    rolBadge.textContent = rol.nombre;
                    rolesDetalle.appendChild(rolBadge);
                });
            } else {
                const sinRoles = document.createElement('span');
                sinRoles.className = 'text-muted';
                sinRoles.textContent = 'Sin roles asignados';
                rolesDetalle.appendChild(sinRoles);
            }
            
            // Guardar ID para edición
            document.getElementById('modalVerUsuario').setAttribute('data-usuario-id', usuario.id_usuario);
            
            // Mostrar modal con Bootstrap nativo
            const modalElement = document.getElementById('modalVerUsuario');
            const modal = new bootstrap.Modal(modalElement, {
                backdrop: 'static',
                keyboard: false
            });
            modal.show();

            
        } else {
            ModalHandler.error(response.message || MESSAGES.usuarios.obtener.error);
        }
    })
    .catch(error => {
        console.error('Error al obtener usuario:', error);
        ModalHandler.error(MESSAGES.usuarios.obtener.errorConnection);
    });
}




// Editar usuario desde el modal de detalles
function editarUsuarioDesdeDetalle() {
    const modalVerUsuario = document.getElementById('modalVerUsuario');
    const usuarioId = modalVerUsuario.getAttribute('data-usuario-id');
    
    if (usuarioId) {
        // Cerrar modal de detalles
        const modal = bootstrap.Modal.getInstance(modalVerUsuario);
        modal.hide();
        
        // Abrir modal de edición
        setTimeout(() => {
            editarUsuario(usuarioId);
        }, 300);
    }
}

// Nota: Se usa la función formatearFecha global definida en modal-handler.js

// Función auxiliar para generar iniciales del nombre
function getInitials(name) {
    if (!name || typeof name !== 'string') {
        return 'U'; // Usuario por defecto
    }
    
    const words = name.trim().split(' ').filter(word => word.length > 0);
    let initials = '';
    
    // Tomar la primera letra de cada palabra (máximo 2)
    for (let i = 0; i < Math.min(2, words.length); i++) {
        if (words[i]) {
            initials += words[i].charAt(0).toUpperCase();
        }
    }
    
    return initials || 'U';
}

// Función auxiliar para obtener color del avatar
// Función getAvatarColor definida en AvatarHelper.php y cargada dinámicamente
function getAvatarColor(id) {
    const colors = ['bg-primary', 'bg-success', 'bg-info', 'bg-warning', 'bg-danger', 'bg-secondary'];
    return colors[id % colors.length];
}

// Exposición global de funciones necesarias para onclick
window.nuevoUsuario = nuevoUsuario;
window.editarUsuario = editarUsuario;
window.verUsuario = verUsuario;
window.confirmarEliminarUsuario = confirmarEliminarUsuario;
window.editarUsuarioDesdeDetalle = editarUsuarioDesdeDetalle;
window.cambiarEstadoUsuario = cambiarEstadoUsuario;

})(); // Fin de la IIFE
