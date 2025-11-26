/**
 * Mapa centralizado de mensajes y títulos
 * Uso: MESSAGES.usuarios.eliminar.success, etc.
 */
(function(){
  'use strict';

  if (typeof window === 'undefined') return;

  window.MESSAGES = {
    generales: {
      errorNetwork: 'Error de conexión',
      unknownError: 'Ocurrió un error inesperado',
      noDisponible: 'No disponible',
      progresoGuardando: 'Guardando...',
      accionConfirmar: 'Confirmar',
      accionCancelar: 'Cancelar',
      accionEliminar: 'Eliminar',
      accionGuardar: 'Guardar',
      activar: 'activar',
      desactivar: 'desactivar'
      ,estatus: {
        activo: 'Activo',
        desactivado: 'Desactivado',
        eliminado: 'Eliminado',
        inactivo: 'Inactivo',
        desconocido: 'Desconocido'
      }
    },

    usuarios: {
      table: {
        headers: {
          id: 'ID',
          nombreCompleto: 'Nombre Completo',
          email: 'Email',
          rol: 'Rol',
          ultimoAcceso: 'Último Acceso',
          estatus: 'Estatus',
          acciones: 'Acciones'
        }
      },
      eliminar: {
        confirmTitle: 'Confirmar Eliminación',
        confirmBody: '¿Estás seguro de que deseas eliminar este usuario?<br><small class="text-muted">Esta acción no se puede deshacer.</small>',
        success: 'Usuario eliminado correctamente',
        error: 'Error al eliminar el usuario',
        errorConnection: 'Error al eliminar el usuario: {detalle}'
      },
      estado: {
        confirmTitle: 'Confirmar Cambio de Estado',
        confirmBody: '¿Estás seguro de que deseas {accion} este usuario?',
        success: 'Estado del usuario actualizado',
        error: 'Error al cambiar el estado del usuario'
      },
      obtener: {
        error: 'Error al obtener los datos del usuario',
        errorConnection: 'Error de conexión al obtener los datos del usuario'
      }
    },

    roles: {
      table: {
        headers: {
          id: 'ID',
          nombreRol: 'Nombre del Rol',
          descripcion: 'Descripción',
          usuarios: 'Usuarios',
          estatus: 'Estatus',
          fechaCreacion: 'Fecha Creación',
          acciones: 'Acciones'
        }
      },
      eliminar: {
        confirmTitle: 'Confirmar Eliminación',
        confirmBody: '¿Estás seguro de que deseas eliminar este rol?<br><small class="text-muted">Esta acción no se puede deshacer. Los usuarios asignados a este rol perderán acceso a sus menús.</small>',
        success: 'Rol eliminado correctamente',
        error: 'Error al eliminar el rol'
      },
      estado: {
        confirmTitle: 'Confirmar Cambio de Estado',
        confirmBody: '¿Estás seguro de que deseas {accion} este rol?',
        success: 'Estado del rol actualizado',
        error: 'Error al cambiar el estado del rol'
      }
    },

    menus: {
      eliminar: {
        confirmTitle: 'Confirmar Eliminación',
        confirmBody: '¿Estás seguro de que deseas eliminar este menú?<br><small class="text-muted">Esta acción no se puede deshacer.</small>',
        success: 'Menú eliminado correctamente',
        error: 'Error al eliminar el menú',
        submenusWarningSuffix: 'Sugerencia: Elimine primero todos los submenús antes de eliminar el menú principal.'
      }
    },

    configuracion: {
      menus: {
        table: {
          headers: {
            id: '#',
            estructura: 'Estructura Jerárquica',
            orden: 'Orden',
            tipo: 'Tipo',
            url: 'URL',
            icono: 'Icono',
            estatus: 'Estatus',
            acciones: 'Acciones'
          }
        },
        badges: {
          principal: 'Principal',
          submenu: 'Submenú'
        },
        modal: {
          btnGuardar: 'Guardar Menú',
          btnCancelar: 'Cancelar',
          preview: {
            title: 'Vista previa',
            howItLooks: 'Cómo se verá en el menú lateral:',
            nombreDefault: 'Nombre del menú',
            submenuDePrefix: 'Submenú de:',
            submenuPadreDefault: 'Menú padre'
          },
          menuPadreSelectPlaceholder: '-- Seleccione un menú padre --',
          menuPadreSin: 'Sin menú padre'
        },
        form: {
          esSubmenuLabel: '¿Es submenú?',
          menusPrincipalesActivos: 'Menús principales activos'
        },
        guardar: {
          errorGeneric: 'Error al guardar el menú.'
        }
        ,validaciones: {
          ordenUnicoGeneric: 'El orden debe ser único dentro del mismo tipo de menú',
          ordenUnicoSubmenusPadre: 'El orden debe ser único entre submenús del mismo menú padre',
          ordenUnicoPrincipales: 'El orden debe ser único entre menús principales',
          debeSeleccionarPadreSubmenu: 'Debe seleccionar un menú padre para los submenús',
          noMenusPrincipalesDisponibles: 'No hay menús principales disponibles'
        }
      }
    },

    menuRoles: {
      eliminar: {
        confirmTitle: 'Confirmar Eliminación',
        confirmBody: '¿Estás seguro de que deseas eliminar esta asignación?<br><small class="text-muted">Esta acción no se puede deshacer.</small>',
        success: 'Asignación eliminada correctamente',
        error: 'Error al eliminar la asignación'
      },
      exportar: {
        warningNoData: 'No hay datos para exportar'
      },
      guardar: {
        warningMissingSelection: 'Por favor, selecciona tanto un rol como un menú',
        successGeneric: 'Asignación guardada correctamente',
        errorGeneric: 'Error al guardar la asignación',
        errorConnection: 'Error de conexión al guardar la asignación'
      },
      table: {
        headers: {
          rol: 'Rol',
          menu: 'Menú',
          tipo: 'Tipo',
          fechaAsignacion: 'Fecha Asignación',
          acciones: 'Acciones'
        }
      },
      badges: {
        principal: 'Principal',
        submenu: 'Submenú'
      },
      tipoMenu: {
        principal: 'menú principal',
        submenu: 'submenú',
        generico: 'menú'
      }
    },

    bitacora: {
      ayuda: {
        title: '¿Qué puedes hacer aquí?',
        html: '<div class="text-start">\n          <p class="mb-2">En la Bitácora de usuarios puedes:</p>\n          <ul class="mb-2">\n            <li>Buscar rápido con la barra de búsqueda de la tabla.</li>\n            <li>Filtrar por <strong>Usuario (ID)</strong>, <strong>Estado</strong> y <strong>rango de fechas</strong>.</li>\n            <li>Exportar resultados filtrados a <strong>CSV</strong> y <strong>Copiar</strong>.</li>\n            <li>Ordenar por columnas y paginar los resultados.</li>\n          </ul>\n          <p class="text-muted small mb-0">Consejo: escribe el ID de usuario y el filtro se aplica automáticamente.</p>\n        </div>'
      },
      copiar: {
        success: 'Copiado al portapapeles'
      },
      cargar: {
        error: 'Error al cargar eventos de bitácora'
      },
      sinResultados: 'No se encontraron eventos para los filtros seleccionados.',
      toolbar: {
        copiarTitle: 'Copiar',
        csvTitle: 'CSV'
      },
      table: {
        headers: {
          fecha: 'Fecha',
          usuario: 'Usuario',
          accion: 'Acción',
          estado: 'Estado',
          descripcion: 'Descripción',
          recurso: 'Recurso',
          ruta: 'Ruta',
          origen: 'Origen',
          ip: 'IP'
        }
      }
    },

    perfil: {
      email: {
        required: 'El correo electrónico es obligatorio',
        invalid: 'Ingrese un correo electrónico válido',
        actualizar: {
          success: 'Email actualizado correctamente',
          error: 'Error al actualizar el email',
          errorConnection: 'Error de conexión'
        }
      },
      password: {
        requiredAll: 'Todos los campos de contraseña son obligatorios',
        mismatch: 'Las contraseñas nuevas no coinciden',
        cambiar: {
          success: 'Contraseña cambiada correctamente',
          error: 'Error al cambiar la contraseña',
          errorConnection: 'Error de conexión'
        }
      },
      actividad: {
        errorObtener: 'Error al obtener actividad',
        errorCargar: 'No se pudo cargar la actividad reciente.',
        sinDatos: 'Sin actividad reciente.'
      },
      general: {
        enDesarrollo: 'Funcionalidad en desarrollo'
      }
    },

    auth: {
      login: {
        error: 'Error al iniciar sesión',
        errorProcessing: 'Error al procesar la solicitud. Inténtelo de nuevo.',
        userPassInvalid: 'Usuario o contraseña incorrectos.',
        serverError: 'Error interno del servidor. Inténtelo de nuevo más tarde.',
        sessionExpired: 'Tu sesión ha expirado. Por favor, inicia sesión nuevamente.',
        maintenanceDefault: 'Sistema en mantenimiento. Solo administradores pueden acceder.'
      }
    }
  };

  // Pequeño helper para formatear plantillas con {llaves}
  window.formatMsg = function(tpl, params) {
    if (!tpl) return '';
    return String(tpl).replace(/\{(\w+)\}/g, function(_, k){ return (params && params[k] !== undefined) ? params[k] : ''; });
  };
})();