# SES-Nómina

Sistema web para gestión de nóminas, desarrollado en PHP (vanilla) con arquitectura MVC y componentes frontend sencillos.

## Descripción
SES-Nómina ofrece administración de usuarios, menús, roles y módulos básicos de empresa y reportes. El proyecto prioriza buenas prácticas, seguridad y una estructura clara para mantenimiento.

## Tecnologías
- Backend: PHP 7.3+
- BD: MySQL/MariaDB
- Frontend: HTML, CSS, JavaScript (vanilla), Bootstrap
- Servidor: Apache (XAMPP) o servidor embebido de PHP
- Arquitectura: MVC

## Estructura del Proyecto Actual
```
ses-nomina/
├── api/
│   └── session_check.php
├── assets/
│   ├── css/                  # Estilos (auth, dashboard, datatables, modals, variables)
│   ├── img/                  # Logos del sistema
│   ├── js/                   # JS del frontend (menus, roles, usuarios, etc.)
│   └── libs/                 # Librerías (bootstrap, datatables, jquery, etc.)
├── config/
│   └── config.php            # Configuración principal (env, rutas, BD)
├── controllers/              # Controladores (Auth, Gestión de Menús, Roles, Usuarios)
├── helpers/                  # Helpers (email, SMTP, avatar)
├── includes/                 # Módulos compartidos (render avatar, loader de menú)
├── models/                   # Modelos (Auth, Menú, Rol, Usuario, Configuración)
├── views/                    # Vistas (auth, configuracion, usuarios, reportes, etc.)
│   └── partials/             # Plantillas UI (header, footer, menú) que consumen includes/
├── index.php                 # Entrada principal
├── keep_alive.php            # Ping de sesión
├── README.md                 # Este archivo
├── UI_STANDARDS.md           # Guía de estilos UI
├── COMMIT_STANDARDS.md       # Estándares de commits
├── GIT_QUICK_GUIDE.md        # Guía rápida de Git
└── setup-git-standards.ps1   # Script opcional para configurar mensajes de commit
```

## Configuración y Variables de Entorno
El sistema carga variables desde `.env` (mediante `config/config.php`). Valores relevantes:

- `DB_HOST` (default `localhost`)
- `DB_USER` (default `root`)
- `DB_PASS` (default `root`) → En XAMPP suele ser vacío `""`
- `DB_NAME` (default `core_db`) → Recomendada: `ses_nomina`
- `DB_CHARSET` (default `utf8mb4`)
- `APP_ENV` (default `production`) → `development` en local
- `APP_DEBUG` (default `false`)
- `SESSION_TIMEOUT_DEFAULT` (default `60` minutos)
- `BASE_URL_PATH` (default `/ses-core`) → Debe ser `/ses-nomina`

Ejemplo `.env` recomendado para local (Windows/XAMPP):
```
APP_ENV=development
APP_DEBUG=true
SESSION_TIMEOUT_DEFAULT=60

DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=ses_nomina
DB_CHARSET=utf8mb4

# IMPORTANTE: Coincidir con la carpeta bajo htdocs
BASE_URL_PATH=/ses-nomina
```

## Puesta en Marcha
### Opción A: Apache (XAMPP)
1. Copia el proyecto en `C:\xampp\htdocs\ses-nomina\`.
2. Arranca Apache y MySQL desde el panel de XAMPP.
3. Navega a `http://localhost/ses-nomina/`.

### Opción B: Servidor embebido de PHP
- Servir htdocs como doc-root para respetar `BASE_URL_PATH=/ses-nomina`:
  - PowerShell:
    ````
    C:\xampp\php\php.exe -S localhost:8010 -t C:\xampp\htdocs
    ````
  - Navega a: `http://localhost:8010/ses-nomina/`

Nota: Si accedes a vistas protegidas sin sesión, verás `401 Unauthorized` en llamadas a controladores; inicia sesión en `views/auth/login.php`.

## Módulos Clave
- Autenticación: `views/auth/login.php`, `controllers/AuthController.php`
- Gestión de Menús: `views/configuracion/menus.php`, `assets/js/menus.js`, `controllers/GestionMenusController.php`
- Roles y Asignaciones: `views/usuarios/roles.php`, `assets/js/roles.js`, `controllers/RolController.php`
- Usuarios: `views/usuarios/index.php`, `assets/js/usuarios.js`, `controllers/UsuarioController.php`
- Configuración del Sistema: `views/configuracion/index.php`, `controllers/ConfiguracionSistemaController.php`

## Auditoría (Bitácora)
- Servicio: `helpers/BitacoraServicio.php` con modelo `models/BitacoraModel.php`.
- Tabla: `bitacora_eventos` (crear con `tools/migrate_bitacora_eventos.php`).
- Estados: `exito`, `denegado`, `error`.
- Campos de contexto recomendados: `id_usuario`, `id_rol`, `tipo_recurso`, `id_recurso`, `descripcion`, `direccion_ip`, `agente_usuario`, `id_sesion`, `id_solicitud`, `origen`, `metodo_http`, `ruta`.

Cobertura por módulos (acción → tipo_recurso):
- Autenticación: `LOGIN_EXITO`, `LOGIN_FALLIDO`, `LOGIN_ERROR`, `LOGIN_DENEGADO_MANTENIMIENTO` → `usuario`/`autenticacion`/`sistema`.
- Logout: `LOGOUT` → `sesion`.
- Usuarios: `USUARIO_CREAR`, `USUARIO_ACTUALIZAR`, `USUARIO_ELIMINAR`, `USUARIO_CAMBIAR_ESTADO` → `usuario`.
- Roles: `ROL_CREAR`, `ROL_ACTUALIZAR`, `ROL_ELIMINAR`, `ROL_ESTADO_CAMBIAR`, `ROL_CANCELAR` → `rol`.
- Menús: `MENU_CREAR`, `MENU_ACTUALIZAR`, `MENU_ELIMINAR` → `menu`.
- Menús por rol: `ROL_MENU_CONSULTAR`, `ROL_MENU_ASIGNAR`, `ROL_MENU_ACTUALIZAR`, `ROL_MENU_REMOVER` → `rol_menu`.
- Mi perfil: `PERFIL_ACCESO`, `PERFIL_PETICION`, `PERFIL_ACTUALIZAR`, `PERFIL_PASSWORD`, `PERFIL_DESCARGAR` → `perfil`.
- Recuperación: `RECOVERY_PETICION`, `RECOVERY_VALIDACION`, `RECOVERY_USUARIO`, `RECOVERY_SOLICITUD`, `RECOVERY_PASSWORD`, `RECOVERY_EMAIL` → `recovery`.
- Configuración: `CONFIG_ACCESO`, `CONFIG_PETICION`, `CONFIG_CONSULTAR`, `CONFIG_ACTUALIZAR`, `CONFIG_LOGO_SUBIR`, `CONFIG_MANTENIMIENTO_ACTIVADO`, `CONFIG_MANTENIMIENTO_SESIONES` → `config`.

Normalización aplicada:
- `tipo_recurso`: si llega vacío/"0"/numérico → se guarda como `NULL`; caso válido se estandariza en minúsculas.
- `id_rol` e `id_recurso`: se castea a entero si son numéricos, sino `NULL`.
- `descripcion`: se recorta; vacío → `NULL`.
- Contexto autocompletado con IP, User-Agent, sesión y solicitud.
- En login exitoso se persiste `$_SESSION['rol_id']` para completar `id_rol` en la bitácora.

Creación de tabla:
- Recomendado: `C:\xampp\php\php.exe tools\migrate_bitacora_eventos.php` (fuente autorizada).

Verificación rápida:
- `SELECT accion, estado_evento, tipo_recurso, id_usuario, id_rol, id_recurso, descripcion, fecha_hora FROM bitacora_eventos ORDER BY fecha_hora DESC LIMIT 20;`
- Si existen registros antiguos con `tipo_recurso='0'`, actualizar según acción:
  - `UPDATE bitacora_eventos SET tipo_recurso='sesion' WHERE tipo_recurso='0' AND accion='LOGOUT';`
  - `UPDATE bitacora_eventos SET tipo_recurso='usuario' WHERE tipo_recurso='0' AND accion='LOGIN_EXITO';`
  - `UPDATE bitacora_eventos SET tipo_recurso='autenticacion' WHERE tipo_recurso='0' AND accion IN ('LOGIN_FALLIDO','LOGIN_ERROR');`
  - `UPDATE bitacora_eventos SET tipo_recurso='sistema' WHERE tipo_recurso='0' AND accion='LOGIN_DENEGADO_MANTENIMIENTO';`

## UI y Estilos
- Estilos principales en `assets/css/` (ej. `datatables-custom.css`).
- Indicadores de estado unificados con clases `status-dot` (sin estilos inline).
- Ver guía `UI_STANDARDS.md` para convenciones de UI.

## Mantenimiento y Limpieza
- Se han retirado referencias y archivos no usados para mantener el proyecto liviano.
- Eliminados archivos de prueba/temporales: `tools/ping.txt`, `tools/test_sugerencia_orden.php`.
- Verificado: no existen iconos comentados (p. ej., `bi-*`) en el código.

## Herramientas de Desarrollo y Exclusiones de Despliegue
- Los siguientes scripts y archivos están destinados exclusivamente a tareas de desarrollo/diagnóstico y no deben desplegarse en producción:
  - `tools/db_introspect.php` → inspección de estructura de BD.
  - `tools/migrate_bitacora_eventos.php` → creación/actualización de la tabla `bitacora_eventos`.
  - `tools/bitacora_eventos_schema.sql` → esquema fuente autorizado de la bitácora.
  - `tools/temp_check_table.php` → script temporal de revisión de tabla (movido desde raíz).

- Recomendación de exclusión en despliegues:
  - Excluir el directorio `tools/` del bundle de producción.
  - Evitar incluir cualquier archivo que comience con `temp_*.php`.

- Librerías no utilizadas retiradas:
  - `assets/libs/chartjs/` fue eliminada al no haber vistas que consuman Chart.js actualmente.

- Dependencias de exportación (conservar si se usan DataTables Buttons):
  - `assets/libs/jszip/` y `assets/libs/pdfmake/` suelen ser requeridas para exportar a Excel/PDF.
  - Si el módulo de exportación no está habilitado, considerar removerlas para reducir tamaño.


## Buenas Prácticas
- Validación y sanitización de entradas en controladores y modelos.
- Uso de sentencias preparadas para SQL.
- Manejo de sesión con timeout configurable.
- Evitar estilos inline; preferir clases reutilizables.

## Troubleshooting
- Ajusta `BASE_URL_PATH` si las rutas de assets no cargan.
- Confirma que Apache serve `htdocs` (o usa el servidor embebido en `C:\xampp\htdocs`).
- Para errores `401`, inicia sesión antes de probar vistas protegidas.

## Contribución
- Revisa `COMMIT_STANDARDS.md` y `GIT_QUICK_GUIDE.md`.
- Sigue la arquitectura MVC y las guías de UI.
- Documenta cambios en controladores/JS cuando corresponda.

## Licencia
Proyecto interno. Define la licencia si se distribuye externamente.

## Soporte
- Documentación: este README y archivos `.md` del repositorio.
- Issues: gestiona incidencias en el sistema de seguimiento correspondiente.
# SES Core – Notas de uso