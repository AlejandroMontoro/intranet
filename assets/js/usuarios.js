// usuarios.js - Funcionalidad para la gestión de usuarios

// Protección contra carga múltiple del script usando IIFE
(function() {
    'use strict';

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
    
    // Cargar estadísticas
    cargarEstadisticas();
    
    // Cargar roles para los selectores
    cargarRoles();
});

// Función alternativa para registrar el event listener si DOMContentLoaded ya pasó
function registrarEventListeners() {
    const formUsuario = document.getElementById('formUsuario');
    if (formUsuario) {
        // Remover event listener existente si existe
        formUsuario.removeEventListener('submit', guardarUsuario);
        // Agregar el event listener
        formUsuario.addEventListener('submit', guardarUsuario);
    }
    
    // Event listener para el checkbox de cambio de contraseña
    const cambiarPasswordCheckbox = document.getElementById('cambiarPassword');
    if (cambiarPasswordCheckbox) {
        // Remover event listener existente si existe
        cambiarPasswordCheckbox.removeEventListener('change', togglePasswordField);
        // Agregar el event listener
        cambiarPasswordCheckbox.addEventListener('change', togglePasswordField);
    }
    
    return formUsuario !== null;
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
    formData.append('action', 'listar');
    
    fetch(window.BASE_URL + 'controllers/UsuarioController.php', {
        method: 'POST',
        body: formData,
    })
    .then(res => {
        if (!res.ok) {
            throw new Error(`HTTP error! status: ${res.status}`);
        }
        const contentType = res.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            throw new Error('La respuesta no es JSON válido');
        }
        return res.json();
    })
    .then(response => {
        if (response.success) {
            const usuarios = Array.isArray(response.data) ? response.data : [];
            let html = `
                <div class="table-responsive">
                    <table class="table table-hover" id="tablaUsuariosTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre Completo</th>
                                <th>Email</th>
                                <th>Rol</th>
                                <th>Último Acceso</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            usuarios.forEach(usuario => {
                const fechaCreacion = usuario.fecha_creacion || 'No disponible';
                
                // Crear indicador de estado visual con puntos de colores
                let estadoIndicador = '';
                let estadoTexto = '';
                let estadoColor = '';
                
                // Sistema de estatus con códigos: A (Activo-verde), D (Desactivado-naranja), B (Eliminado-rojo)
                switch(usuario.estatus) {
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
                        estadoTexto = 'Eliminado';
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
                
                // Inicializar DataTable si está disponible
                if (typeof $ !== 'undefined' && typeof $.fn.DataTable !== 'undefined') {
                    $('#tablaUsuariosTable').DataTable({
                        responsive: true,
                        dom: 'lfrtip',
                        pageLength: 10,
                        language: {
                            url: window.BASE_URL + 'assets/libs/datatables/i18n/es-ES.json'
                        },
                        columnDefs: [
                            { targets: -1, orderable: false }
                        ],
                        order: [[0, 'desc']]
                    });
                }
            }
        } else {
            console.error('Error al cargar usuarios:', response.message);
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.error('Error al cargar la lista de usuarios');
            }
        }
    })
    .catch(error => {
        console.error('Error en la petición:', error);
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.error('Error de conexión al cargar usuarios');
        }
    });
}

// Cargar estadísticas de usuarios
function cargarEstadisticas() {
    const formData = new FormData();
    formData.append('action', 'obtener_estadisticas');
    
    fetch(window.BASE_URL + 'controllers/UsuarioController.php', {
        method: 'POST',
        body: formData,
    })
    .then(res => {
        if (!res.ok) {
            throw new Error(`HTTP error! status: ${res.status}`);
        }
        const contentType = res.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            throw new Error('La respuesta no es JSON válido');
        }
        return res.json();
    })
    .then(response => {
        if (response.success) {
            const stats = response.data;
            
            // Actualizar las tarjetas de estadísticas
            const cards = document.querySelectorAll('.card .card-title');
            if (cards.length >= 4) {
                cards[0].textContent = stats.total || 0; // Total
                cards[1].textContent = stats.activos || 0; // Activos
                cards[2].textContent = stats.inactivos || 0; // Inactivos
                cards[3].textContent = stats.conectados_hoy || 0; // Conectados
            }
        }
    })
    .catch(error => {
        console.error('Error al cargar estadísticas:', error);
        // Mostrar valores por defecto en caso de error
        const cards = document.querySelectorAll('.card .card-title');
        if (cards.length >= 4) {
            cards[0].textContent = '0'; // Total
            cards[1].textContent = '0'; // Activos
            cards[2].textContent = '0'; // Inactivos
            cards[3].textContent = '0'; // Conectados
        }
    });
}

// Función auxiliar para actualizar tarjetas de estadísticas
function updateStatCard(title, value) {
    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
        const cardText = card.querySelector('.card-text');
        if (cardText && cardText.textContent.toLowerCase().includes(title.toLowerCase())) {
            const cardTitle = card.querySelector('.card-title');
            if (cardTitle) {
                cardTitle.textContent = value;
            }
        }
    });
}

// Cargar roles disponibles
function cargarRoles() {
    const formData = new FormData();
    formData.append('action', 'obtener_roles');
    
    fetch(window.BASE_URL + 'controllers/UsuarioController.php', {
        method: 'POST',
        body: formData,
    })
    .then(res => res.json())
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
            
            // Actualizar selector de roles en el modal
            const usuarioRoles = document.getElementById('usuarioRoles');
            if (usuarioRoles) {
                usuarioRoles.innerHTML = '';
                roles.forEach(rol => {
                    if (rol.estatus === 'A') { // Solo roles activos
                        usuarioRoles.innerHTML += `
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="${rol.id}" id="rol_${rol.id}" name="roles[]">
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
    
    // Limpiar selección de roles
    const checkboxes = document.querySelectorAll('input[name="roles[]"]');
    checkboxes.forEach(cb => cb.checked = false);
    
    // Configurar eventos del formulario antes de mostrar modal
    registrarEventListeners();
    
    // Aplicar solución completa para aria-hidden
    const modalElement = document.getElementById('modalUsuario');
    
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

// Editar usuario
function editarUsuario(id) {
    const formData = new FormData();
    formData.append('action', 'obtener');
    formData.append('id', id);

    fetch(window.BASE_URL + 'controllers/UsuarioController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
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
            
            // Marcar roles del usuario después de un pequeño delay para asegurar que los roles se carguen
            setTimeout(() => {
                const checkboxes = document.querySelectorAll('input[name="roles[]"]');
                checkboxes.forEach(cb => cb.checked = false);
                
                if (usuario.roles && Array.isArray(usuario.roles)) {
                    usuario.roles.forEach(rol => {
                        const checkbox = document.getElementById(`rol_${rol.id}`);
                        if (checkbox) {
                            checkbox.checked = true;
                        }
                    });
                }
            }, 500);
            
            limpiarErrores();
            
            // Configurar eventos del formulario para edición
            registrarEventListeners();
            
            // Aplicar solución completa para aria-hidden
            const modalElement = document.getElementById('modalUsuario');
            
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
                modalElement.addEventListener('hide.bs.modal', function() {
                    const focusedElement = modalElement.querySelector(':focus');
                    if (focusedElement) {
                        focusedElement.blur();
                    }
                }, { once: true });

                modalElement.addEventListener('hidden.bs.modal', function() {
                    if (document.activeElement && document.activeElement !== document.body) {
                        document.activeElement.blur();
                    }
                    document.body.focus();
                }, { once: true });
                
                // Remover focus justo antes de mostrar
                if (document.activeElement && document.activeElement !== document.body) {
                    document.activeElement.blur();
                }
                
                modal.show();
            }, 50);
        } else {
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.error(response.message || 'Error al obtener los datos del usuario');
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.error('Error de conexión al obtener el usuario');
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
    const action = usuarioId ? 'actualizar' : 'crear';
    formData.append('action', action);
    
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
    
    // Recopilar roles seleccionados
    const rolesSeleccionados = [];
    const checkboxes = document.querySelectorAll('input[name="roles[]"]:checked');
    checkboxes.forEach(cb => rolesSeleccionados.push(cb.value));
    
    // Limpiar roles del FormData y agregar los seleccionados
    formData.delete('roles[]');
    rolesSeleccionados.forEach(rol => formData.append('roles[]', rol));
    
    // Validaciones del lado cliente
    if (!validarFormulario(form)) {
        return;
    }
    
    // Mostrar indicador de carga
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando...';
    submitBtn.disabled = true;
    
    fetch(window.BASE_URL + 'controllers/UsuarioController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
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
            cargarEstadisticas();
        } else {
            mostrarErrores(response.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        mostrarErrores('Error de conexión al guardar el usuario');
    })
    .finally(() => {
        // Restaurar botón
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
}

// Cambiar estado del usuario
function cambiarEstadoUsuario(id, nuevoEstado) {
    const estadoTexto = nuevoEstado === 'A' ? 'activar' : 'desactivar';
    const botonTexto = nuevoEstado === 'A' ? 'Activar' : 'Desactivar';
    
    if (typeof ModalHandler !== 'undefined') {
        ModalHandler.confirm(
            'Confirmar Cambio de Estado',
            `¿Estás seguro de que deseas ${estadoTexto} este usuario?`,
            'warning',
            function() {
                const formData = new FormData();
                formData.append('action', 'cambiar_estado');
                formData.append('id', id);
                formData.append('estado', nuevoEstado);
                
                fetch(window.BASE_URL + 'controllers/UsuarioController.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(response => {
                    if (response.success) {
                        ModalHandler.success(response.message);
                        inicializarTablaUsuarios();
                        cargarEstadisticas();
                    } else {
                        ModalHandler.error(response.message || 'Error al cambiar el estado del usuario');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    ModalHandler.error('Error de conexión al cambiar el estado');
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
    formData.append('action', 'eliminar');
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
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.success(response.message || 'Usuario eliminado correctamente');
            } else {
                alert(response.message || 'Usuario eliminado correctamente');
            }
            inicializarTablaUsuarios();
            cargarEstadisticas();
        } else {
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.error(response.message || 'Error al eliminar el usuario');
            } else {
                alert(response.message || 'Error al eliminar el usuario');
            }
        }
    })
    .catch(error => {
        console.error('Error al eliminar usuario:', error);
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.error('Error al eliminar el usuario: ' + error.message);
        } else {
            alert('Error al eliminar el usuario: ' + error.message);
        }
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

// Validar formato de email




// Mostrar errores generales
function mostrarErrores(mensaje) {
    if (typeof ModalHandler !== 'undefined') {
        ModalHandler.error(mensaje);
    } else {
        alert(mensaje);
    }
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
    formData.append('action', 'obtener');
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
            const inicial = usuario.nombres.charAt(0).toUpperCase();
            const colorAvatar = getAvatarColor(usuario.id_usuario);
            avatarDetalle.className = `avatar-circle-large ${colorAvatar}`;
            avatarDetalle.textContent = inicial;
            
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
            
            // Aplicar solución completa para aria-hidden
            const modalElement = document.getElementById('modalVerUsuario');
            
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
                modalElement.addEventListener('hide.bs.modal', function() {
                    const focusedElement = modalElement.querySelector(':focus');
                    if (focusedElement) {
                        focusedElement.blur();
                    }
                }, { once: true });

                modalElement.addEventListener('hidden.bs.modal', function() {
                    if (document.activeElement && document.activeElement !== document.body) {
                        document.activeElement.blur();
                    }
                    document.body.focus();
                }, { once: true });
                
                // Remover focus justo antes de mostrar
                if (document.activeElement && document.activeElement !== document.body) {
                    document.activeElement.blur();
                }
                
                modal.show();
            }, 50);
        } else {
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.error(response.message || 'Error al obtener los datos del usuario');
            } else {
                alert(response.message || 'Error al obtener los datos del usuario');
            }
        }
    })
    .catch(error => {
        console.error('Error al obtener usuario:', error);
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.error('Error de conexión al obtener los datos del usuario');
        } else {
            alert('Error de conexión al obtener los datos del usuario');
        }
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

// Función auxiliar para formatear fechas


// Función auxiliar para obtener color del avatar
// Función getAvatarColor definida en avatar-helper.php y cargada dinámicamente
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