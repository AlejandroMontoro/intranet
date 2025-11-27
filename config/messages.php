<?php
// Mapa centralizado de mensajes (lado servidor PHP)
// Uso: getMsg('auth.login.userPassInvalid')

$MESSAGES_PHP = [
  'auth' => [
    'login' => [
      'error' => 'Error al iniciar sesión',
      'errorProcessing' => 'Error al procesar la solicitud. Inténtelo de nuevo.',
      'userPassInvalid' => 'Usuario o contraseña incorrectos.',
      'serverError' => 'Error interno del servidor. Inténtelo de nuevo más tarde.',
      'sessionExpired' => 'Tu sesión ha expirado. Por favor, inicia sesión nuevamente.',
      'maintenanceDefault' => 'Sistema en mantenimiento. Solo administradores pueden acceder.'
    ]
  ],
  'views' => [
    'usuarios' => [
      'roles' => [
        'pageTitle' => 'Gestión de Roles',
        'newButton' => 'Nuevo Rol',
        'subheader' => 'Administra los roles del sistema y controla los menús de acceso de los usuarios.',
        'listTitle' => 'Roles del Sistema',
        'loadingAria' => 'Cargando...',
        'modal' => [
          'rol' => [
            'titleNew' => 'Nuevo Rol',
            'titleEdit' => 'Editar Rol',
            'labelNombre' => 'Nombre del Rol',
            'labelDescripcion' => 'Descripción',
            'labelActivo' => 'Rol activo',
            'btnCancelar' => 'Cancelar',
            'btnGuardar' => 'Guardar',
            'invalidNombre' => 'El nombre del rol es obligatorio (3-50 caracteres, solo letras)',
            'invalidDescripcion' => 'La descripción no puede exceder 255 caracteres'
          ],
          'eliminar' => [
            'title' => 'Confirmar Eliminación',
            'bodyPrefix' => '¿Está seguro que desea eliminar el rol',
            'warning' => 'Esta acción no se puede deshacer. Los usuarios asignados a este rol perderán acceso a sus menús.',
            'btnCancelar' => 'Cancelar',
            'btnEliminar' => 'Eliminar'
          ],
          'usuariosRol' => [
            'title' => 'Usuarios del Rol:',
            'colNombre' => 'Nombre',
            'colCorreo' => 'Correo',
            'colEstatus' => 'Estatus',
            'btnCerrar' => 'Cerrar'
          ],
          'info' => [
            'title' => '¿Qué puedes hacer aquí?',
            'contentHtml' => '<h6 class="text-info mb-3"><i class="bi bi-shield-lock me-2"></i>Funcionalidades disponibles:</h6><ul class="list-unstyled"><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Visualizar todos los roles del sistema y sus características</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Consultar estadísticas de usuarios asignados por rol</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Revisar los menús asignados a cada rol</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Analizar la distribución de roles en el sistema</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Crear nuevos roles con menús personalizados</li></ul>',
            'btnEntendido' => 'Entendido'
          ]
        ]
      ],
      'index' => [
        'pageTitle' => 'Gestión de Usuarios',
        'newButton' => 'Nuevo Usuario',
        'subheader' => 'Administra los usuarios del sistema, controla sus accesos y mantén actualizada la información de cada miembro del equipo.',
        'listTitle' => 'Lista de Usuarios',
        'loadingAria' => 'Cargando...',
        'loadingUsersText' => 'Cargando usuarios...',
        'modalUsuario' => [
          'titleNew' => 'Nuevo Usuario',
          'btnCancelar' => 'Cancelar',
          'btnGuardar' => 'Guardar Usuario'
        ],
        'rolesLoadingAria' => 'Cargando roles...',
        'rolesLoadingText' => 'Cargando roles disponibles...',
        'form' => [
          'labelIdUsuario' => 'ID Usuario',
          'formTextIdUsuario' => 'Identificador único del usuario (mínimo 3 caracteres, solo letras, números y guión bajo)',
          'invalidIdUsuario' => 'El ID de usuario es obligatorio (3-20 caracteres, solo letras, números y guión bajo)',
          'labelEmail' => 'Email',
          'invalidEmail' => 'El email es obligatorio y debe tener un formato válido',
          'labelNombres' => 'Nombres',
          'invalidNombres' => 'Los nombres son obligatorios (mínimo 2 caracteres, solo letras)',
          'labelApellidos' => 'Apellidos',
          'invalidApellidos' => 'Los apellidos son obligatorios (mínimo 2 caracteres, solo letras)',
          'labelPassword' => 'Contraseña',
          'invalidPassword' => 'La contraseña es obligatoria',
          'labelEstatus' => 'Estatus',
          'estatusActivo' => 'Activo',
          'estatusDesactivado' => 'Desactivado',
          'changePasswordTitle' => 'Cambiar Contraseña',
          'changePasswordCheckbox' => 'Cambiar contraseña del usuario',
          'labelNuevaPassword' => 'Nueva Contraseña',
          'formTextNuevaPassword' => 'Deja en blanco si no deseas cambiar la contraseña',
          'labelRolUsuario' => 'Rol del Usuario',
          'formTextRolUsuario' => 'Selecciona un único rol para el usuario'
        ],
        'info' => [
          'title' => '¿Qué puedes hacer aquí?',
          'contentHtml' => '<h6 class="text-info mb-3"><i class="bi bi-person-plus me-2"></i>Funcionalidades disponibles:</h6><ul class="list-unstyled"><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Crear y gestionar cuentas de usuario del sistema</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Asignar roles a cada usuario y sus menús de acceso</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Monitorear la actividad y último acceso de los usuarios</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Activar o desactivar cuentas según sea necesario</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Filtrar y buscar usuarios por diferentes criterios</li></ul>',
          'btnEntendido' => 'Entendido'
        ],
        'detalleUsuario' => [
          'title' => 'Detalles del Usuario',
          'infoSectionTitle' => 'Información del Usuario',
          'idUsuarioLabel' => 'ID de Usuario',
          'fechaRegistroLabel' => 'Fecha de Registro',
          'ultimoAccesoLabel' => 'Último Acceso',
          'estatusLabel' => 'Estatus',
          'rolesAsignadosTitle' => 'Roles Asignados',
          'btnCerrar' => 'Cerrar',
          'btnEditarUsuario' => 'Editar Usuario'
        ]
      ],
      'bitacora' => [
        'pageTitle' => 'Bitácora de usuarios',
        'subheader' => 'Consulta eventos de auditoría asociados a usuarios, autenticación, sesiones y perfil. Filtra por usuario, estado y fechas.',
        'filtersTitle' => 'Filtros',
        'filters' => [
          'usuario' => 'Usuario (ID)',
          'usuarioPlaceholder' => 'Ej: 12',
          'usuarioTitle' => 'Puedes ingresar el ID exacto del usuario',
          'estado' => 'Estado',
          'estadoTodos' => 'Todos',
          'estadoExito' => 'Éxito',
          'estadoError' => 'Error',
          'estadoDenegado' => 'Denegado',
          'fechaInicio' => 'Fecha inicio',
          'fechaFin' => 'Fecha fin',
          'btnAplicar' => 'Aplicar',
          'btnLimpiar' => 'Limpiar'
        ],
        'tablaTitle' => 'Eventos',
        'loadingAria' => 'Cargando...',
        'loadingEventsText' => 'Cargando eventos...',
        'info' => [
          'title' => '¿Qué puedes hacer aquí?',
          'contentHtml' => '<h6 class="text-info mb-3"><i class="bi bi-journal-text me-2"></i>Funcionalidades disponibles:</h6><ul class="list-unstyled"><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Buscar rápido con la barra de búsqueda de la tabla</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Filtrar por <strong>Usuario (ID)</strong>, <strong>Estado</strong> y <strong>rango de fechas</strong></li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Exportar resultados a <strong>CSV</strong> y <strong>Copiar</strong></li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Ordenar por columnas y paginar los resultados</li></ul><p class="text-muted small mb-0">Consejo: al escribir el ID de usuario, el filtro se aplica automáticamente.</p>',
          'btnEntendido' => 'Entendido'
        ]
      ],
      'perfil' => [
        'errorUserData' => 'Error: No se pudo cargar la información del usuario.',
        'pageTitle' => 'Mi Perfil',
        'subheader' => 'Gestiona tu información personal, cambia tu contraseña y personaliza tu experiencia en el sistema.',
        'personalInfo' => [
          'title' => 'Información Personal',
          'btnEditar' => 'Editar',
          'nombresLabel' => 'Nombres',
          'apellidosLabel' => 'Apellidos',
          'correoLabel' => 'Correo Electrónico',
          'correoEditableHint' => 'Editable',
          'rolLabel' => 'Rol',
          'rolNoAsignado' => 'No asignado',
          'fechaRegistroLabel' => 'Fecha de Registro',
          'ultimoAccesoLabel' => 'Último Acceso',
          'editAlertHtml' => '<small><strong>Editando correo:</strong> Solo puedes modificar tu dirección de correo electrónico.</small>',
          'btnGuardar' => 'Guardar',
          'btnCancelar' => 'Cancelar'
        ],
        'sidebar' => [
          'estatusLabel' => 'Estatus',
          'activoText' => 'Activo',
          'idUsuarioLabel' => 'ID Usuario'
        ],
        'seguridad' => [
          'title' => 'Seguridad',
          'passwordActualLabel' => 'Contraseña Actual',
          'passwordNuevaLabel' => 'Nueva Contraseña',
          'passwordConfirmarLabel' => 'Confirmar Nueva Contraseña',
          'btnCambiarPassword' => 'Cambiar Contraseña'
        ],
        'actividad' => [
          'title' => 'Actividad Reciente',
          'loading' => 'Cargando actividad...'
        ],
        'info' => [
          'title' => 'Información - Mi Perfil',
          'contentHtml' => '<h6><i class="bi bi-person-badge me-2"></i>¿Qué puedes hacer en tu perfil?</h6><ul class="list-unstyled"><li><i class="bi bi-check-circle text-success me-2"></i><strong>Editar correo electrónico:</strong> Actualiza tu dirección de correo electrónico</li><li><i class="bi bi-check-circle text-success me-2"></i><strong>Cambiar contraseña:</strong> Modifica tu contraseña por seguridad</li><li><i class="bi bi-check-circle text-success me-2"></i><strong>Ver información personal:</strong> Consulta tus datos de perfil y actividad</li></ul><div class="alert alert-info"><i class="bi bi-shield-check me-2"></i><strong>Seguridad:</strong> Mantén tu información actualizada y cambia tu contraseña regularmente para mayor seguridad.</div>',
          'btnEntendido' => 'Entendido'
        ]
      ]
    ]
  ],
  'common' => [
    'noDisponible' => 'No disponible',
    'usuarioDefaultRole' => 'Usuario',
    'exitoTitle' => 'Éxito',
    'errorTitle' => 'Error',
    'advertenciaTitle' => 'Advertencia',
    'informacionTitle' => 'Información',
    'aceptar' => 'Aceptar',
    'cerrar' => 'Cerrar',
    'cargando' => 'Cargando...',
    'notAuthorized' => 'No autorizado',
    'methodNotAllowed' => 'Método no permitido',
    'serverError' => 'Error interno del servidor',
    'invalidAction' => 'Acción no válida',
    'invalidRequest' => 'Solicitud inválida',
    'errorPreparingQuery' => 'Error preparando consulta'
  ],
  // Claves genéricas para acciones comunes usadas en UI y controladores
  'generales' => [
    'accionEliminar' => 'Eliminar',
    'accionCancelar' => 'Cancelar',
    'accionConfirmar' => 'Confirmar',
    'accionAceptar' => 'Aceptar',
    'accionEditar' => 'Editar',
    'accionVerUsuarios' => 'Ver usuarios',
    'accionVerDetalles' => 'Ver detalles',
    'accionDesactivar' => 'Desactivar',
    'accionActivar' => 'Activar',
    'accionDarDeBaja' => 'Dar de baja',
    'estadoDadoBajaPermanente' => 'Dado de baja permanentemente',
    'estadoDesconocido' => 'Estado desconocido',
    'estadoUsuarioEliminado' => 'Usuario eliminado'
  ],
  'configuracion' => [
    'menus' => [
      'pageTitle' => 'Gestión de Menús',
      'newButton' => 'Nuevo Menú',
      'subheader' => 'Administra la estructura de navegación del sistema. Crea, edita y organiza los menús y submenús que verán los usuarios.',
      'listTitle' => 'Menús del Sistema',
      'loadingAria' => 'Cargando...',
      'modal' => [
        'titleNew' => 'Nuevo Menú',
        'labelNombreMenu' => 'Nombre del Menú',
        'labelTipo' => 'Tipo',
        'tipoSeleccionar' => 'Seleccionar tipo...',
        'tipoPrincipal' => 'Principal',
        'tipoSubmenu' => 'Submenú',
        'labelMenuPadre' => 'Menú Padre',
        'menuPadreSin' => 'Sin menú padre',
        'labelOrden' => 'Orden',
        'invalidOrden' => 'El orden es obligatorio (entre 1 y 999)',
        'labelUrl' => 'URL',
        'urlPlaceholder' => 'Ej: views/usuarios/index.php',
        'invalidUrl' => 'La URL no puede exceder 255 caracteres',
        'labelIcono' => 'Icono',
        'btnSeleccionarIcono' => 'Seleccionar',
        'selectorIconosTitle' => 'Iconos comunes:',
        'preview' => [
          'title' => 'Vista previa',
          'howItLooks' => 'Cómo se verá en el menú lateral:',
          'nombreDefault' => 'Nombre del menú',
          'submenuDePrefix' => 'Submenú de:',
          'submenuPadreDefault' => 'Menú padre'
        ],
        'btnCancelar' => 'Cancelar',
        'btnGuardar' => 'Guardar Menú'
      ],
      'info' => [
        'title' => '¿Qué puedes hacer aquí?',
        'contentHtml' => '<h6 class="text-info mb-3"><i class="bi bi-list-ul me-2"></i>Funcionalidades disponibles:</h6><ul class="list-unstyled"><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Crear nuevos menús principales y submenús</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Definir iconos y URLs para cada opción de menú</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Establecer el orden de aparición de los elementos</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Organizar la estructura jerárquica de navegación</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Editar o eliminar menús existentes</li></ul>',
        'btnEntendido' => 'Entendido'
      ]
    ],
    'menu_roles' => [
      'pageTitle' => 'Gestión de Roles y Menús',
      'newButton' => 'Nueva Asignación',
      'subheader' => 'Administra las asignaciones de menús a roles del sistema. Controla qué opciones del menú pueden ver y acceder los diferentes roles de usuarios.',
      'filters' => [
        'rolTodos' => 'Todos los roles',
        'menuTodos' => 'Todos los menús'
      ],
      'listTitle' => 'Asignaciones de Roles y Menús',
      'loadingAria' => 'Cargando...',
      'modalAsignacion' => [
        'titleNew' => 'Nueva Asignación',
        'labelRol' => 'Rol',
        'selectRolPlaceholder' => 'Seleccionar rol...',
        'labelMenu' => 'Menú',
        'selectMenuPlaceholder' => 'Seleccionar menú...',
        'formTextSubmenus' => 'Los submenús se muestran con "└─" precedidos del menú padre',
        'previewTitle' => 'Vista previa de la asignación:',
        'btnCancelar' => 'Cancelar',
        'btnGuardar' => 'Guardar Asignación'
      ],
      'modalEliminar' => [
        'title' => 'Confirmar Eliminación',
        'question' => '¿Estás seguro de que deseas eliminar esta asignación?',
        'warning' => 'Esta acción no se puede deshacer.',
        'btnCancelar' => 'Cancelar',
        'btnAceptar' => 'Aceptar'
      ],
      'info' => [
        'title' => '¿Qué puedes hacer aquí?',
        'contentHtml' => '<h6 class="text-info mb-3"><i class="bi bi-diagram-3 me-2"></i>Funcionalidades disponibles:</h6><ul class="list-unstyled"><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Asignar menús específicos a roles de usuario</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Controlar el acceso a diferentes secciones del sistema</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Visualizar todas las asignaciones actuales</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Eliminar asignaciones cuando sea necesario</li><li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Filtrar asignaciones por rol o menú</li></ul>',
        'btnEntendido' => 'Entendido'
      ],
      'errors' => [
        'idRolRequerido' => 'ID de rol requerido',
        'idMenuRequerido' => 'ID de menú requerido'
      ]
    ]
  ]
];

/**
 * Obtiene un mensaje por ruta (p.ej., "auth.login.error").
 */
function getMsg($path, $default = '') {
  global $MESSAGES_PHP;
  $parts = explode('.', $path);
  $cur = $MESSAGES_PHP;
  foreach ($parts as $key) {
    if (!is_array($cur) || !array_key_exists($key, $cur)) {
      return $default;
    }
    $cur = $cur[$key];
  }
  return is_string($cur) ? $cur : $default;
}