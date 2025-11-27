# Sistema Core

Sistema base en PHP (vanilla) con arquitectura MVC y componentes frontend sencillos.
Nota: ajusta nombres y rutas según tu entorno. `BASE_URL_PATH` debe coincidir con la carpeta bajo `htdocs` (por ejemplo `/intranet`), y el nombre del sistema se define vía configuración (p.ej. `MAIL_FROM_NAME`).

## Descripción
Incluye administración de usuarios, menús, roles y módulos básicos. El proyecto prioriza buenas prácticas, seguridad y una estructura clara para mantenimiento.

## Documentación Clave
- Índice: `docs/README.md` (categorías y enlaces rápidos)
- `docs/ARCHITECTURA.md`: visión general del sistema, estructura y flujo de datos.
- `docs/API_CONVENCIONES.md`: convenciones de controladores y respuestas JSON.
- `docs/UI_STANDARDS.md`: estándares visuales, modales y políticas de frontend.
- `docs/COMMIT_STANDARDS.md` y `docs/GIT_QUICK_GUIDE.md`: flujo y mensajes de commit.
- `docs/BITACORA_AUDITORIA.md`: guía de auditoría y campos mínimos de `bitacora_eventos`.

## Tecnologías
- Backend: PHP 7.3+
- BD: MySQL/MariaDB
- Frontend: HTML, CSS, JavaScript (vanilla), Bootstrap
- Servidor: Apache (XAMPP) o servidor embebido de PHP
- Arquitectura: MVC

## Estructura del Proyecto
```
<carpeta-del-proyecto>/
├── docs/                   # Documentación organizada del proyecto
│   ├── ARCHITECTURA.md
│   ├── API_CONVENCIONES.md
│   ├── UI_STANDARDS.md
│   ├── DESARROLLO_MODULOS.md
│   ├── CODE_QUALITY_GUIDE.md
│   ├── COMMIT_STANDARDS.md
│   ├── GIT_QUICK_GUIDE.md
│   ├── MENU_VALIDATIONS_DOCUMENTATION.md
│   └── CORE_EXTENSION_GUIDE.md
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
│   └── (sin partials)        # El layout se sirve desde `includes/menu.php`
├── index.php                 # Entrada principal
├── keep_alive.php            # Ping de sesión
├── README.md                 # Este archivo
├── README.md                 # Este archivo
└── setup-git-standards.ps1   # Script opcional para configurar mensajes de commit
```

## Configuración y Variables de Entorno
El sistema carga variables desde `.env` (mediante `config/config.php`). Valores relevantes:

- `DB_HOST` (default `localhost`)
- `DB_USER` (default `root`)
- `DB_PASS` (default `root`) → En XAMPP suele ser vacío `""`
- `DB_NAME` (default `intranet`)
- `DB_CHARSET` (default `utf8mb4`)
- `APP_ENV` (default `production`) → `development` en local
- `APP_DEBUG` (default `false`)
- `SESSION_TIMEOUT_DEFAULT` (default `60` minutos)
- `BASE_URL_PATH` → Debe coincidir con la carpeta del proyecto bajo htdocs (ej. `/intranet`)

Ejemplo `.env` recomendado para local (Windows/XAMPP):
```
APP_ENV=development
APP_DEBUG=true
SESSION_TIMEOUT_DEFAULT=60

DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=intranet
DB_CHARSET=utf8mb4

# IMPORTANTE: Coincidir con la carpeta bajo htdocs (ej. /intranet)
BASE_URL_PATH=/<tu-carpeta>
```

## Arranque Rápido de Desarrollo
1. Clona y coloca el proyecto en `C:\xampp\htdocs\<tu-carpeta>\`.
2. Crea `.env` usando el ejemplo anterior y ajusta `BASE_URL_PATH=/<tu-carpeta>`.
3. Arranca MySQL desde XAMPP y crea la base de datos `intranet`.
4. Servidor embebido (recomendado en desarrollo):
   - PowerShell:
     ```
     C:\xampp\php\php.exe -S localhost:8010 -t C:\xampp\htdocs
     ```
  - Accede a `http://localhost:8010/<tu-carpeta>/views/auth/login.php`.
5. Revisa `docs/ARCHITECTURA.md`, `docs/API_CONVENCIONES.md` y `docs/UI_STANDARDS.md` antes de crear módulos.

## Puesta en Marcha (Alternativa Apache)
### Opción A: Apache (XAMPP)
1. Copia el proyecto en `C:\xampp\htdocs\<tu-carpeta>\`.
2. Arranca Apache y MySQL desde el panel de XAMPP.
3. Navega a `http://localhost/<tu-carpeta>/`.

### Opción B: Servidor embebido de PHP
- Servir htdocs como doc-root para respetar `BASE_URL_PATH=/intranet`:
  - PowerShell:
    ```
    C:\xampp\php\php.exe -S localhost:8010 -t C:\xampp\htdocs
    ```
  - Navega a: `http://localhost:8010/<tu-carpeta>/`

Nota: Si accedes a vistas protegidas sin sesión, verás `401 Unauthorized` en llamadas a controladores; inicia sesión en `views/auth/login.php`.

## Módulos Clave
- Autenticación: `views/auth/login.php`, `controllers/AuthController.php`
- Gestión de Menús: `views/configuracion/menus.php`, `assets/js/menus.js`, `controllers/GestionMenusController.php`
- Roles y Asignaciones: `views/usuarios/roles.php`, `assets/js/roles.js`, `controllers/RolController.php`
- Usuarios: `views/usuarios/index.php`, `assets/js/usuarios.js`, `controllers/UsuarioController.php`
- Configuración del Sistema: `views/configuracion/index.php`, `controllers/ConfiguracionSistemaController.php`

## Auditoría (Bitácora)
- Servicio: `helpers/BitacoraServicio.php` con modelo `models/BitacoraModel.php`.
- Tabla: `bitacora_eventos`.
- Guía y campos mínimos: ver `docs/BITACORA_AUDITORIA.md`.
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
- Verificado: no existen iconos comentados (p. ej., `bi-*`) en el código.

## Herramientas de Desarrollo y Exclusiones de Despliegue
No se incluyen herramientas de desarrollo en el CORE final; el despliegue no contiene carpeta `tools/`.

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

## Enlaces Útiles
- Arquitectura: `docs/ARCHITECTURA.md`
- API: `docs/API_CONVENCIONES.md`
- UI: `docs/UI_STANDARDS.md`
- Desarrollo de Módulos: `docs/DESARROLLO_MODULOS.md` (guía paso a paso)

## Licencia
Proyecto interno. Define la licencia si se distribuye externamente.

## Soporte
- Documentación: este README y archivos `.md` del repositorio.
- Issues: gestiona incidencias en el sistema de seguimiento correspondiente.
# Intranet – Notas de uso
## Estado CORE Final

Este repositorio se encuentra en estado CORE final. El CORE es estable y no debe modificarse, salvo ajustes estrictamente necesarios para redefinir variables específicas al crear un nuevo sistema basado en este CORE.

- Sin pruebas unitarias incluidas; el CORE está orientado a producción.
- Logging controlado mediante `error_log()` con mensajes no sensibles; habilitar detalles sólo con `APP_DEBUG=true`.
- Bitácora consolidada en `bitacora_eventos` vía `helpers/BitacoraServicio.php`.
- Módulos de ejemplo: usuarios, roles, menús, configuración del sistema.

### Variables reconfigurables (ambientales / configuración)

Estas variables pueden redefinirse para nuevos sistemas sin modificar el CORE:

- `APP_NAME`, `APP_DESCRIPTION`, `APP_VERSION`
- `APP_LOGO`, `APP_COLOR_MENU`
- `SESSION_TIMEOUT_DEFAULT`
- `APP_DEBUG` (usar `false` en producción)
- `ADMIN_EMAIL`, `ADMIN_EMAIL_CC`
- `ADMIN_EMAIL`, `ADMIN_PASSWORD`, `ADMIN_NOMBRES`, `ADMIN_APELLIDOS` (para seed mínimo)

Las vistas y componentes toman estos valores desde base de datos (`core_configuracion_sistema`) mediante `getSystemConfig()`. Si la tabla no existe o está vacía, el CORE puede inicializar un registro por defecto (id=1, estatus='A').

### Extensibilidad sin modificar el CORE

Para añadir un nuevo módulo (ej. Inventario, Ventas), sigue este patrón:

1. Crear Controller en `controllers/` extendiendo `BaseController` y usar respuestas JSON estándar.
2. Crear Model en `models/` con conexión vía `getDbConnection()` y validaciones internas.
3. Crear vistas en `views/<modulo>/` y JS/CSS asociados en `assets/js` y `assets/css`.
4. Registrar menú(s) del módulo en `core_menus` y asignarlos a roles vía `RolMenuController`.
5. Integrar auditoría con `BitacoraServicio::registrarEvento(accion, estado, contexto)` para operaciones críticas.

Reglas:
- No modificar archivos del CORE salvo variables reconfigurables descritas.
- No acoplar controladores a detalles específicos de otros módulos; usar contratos API y servicios comunes.
- Mantener `estatus` como estado canónico, evitar campos obsoletos como `activo`.

### Auditoría rápida de producción

- `APP_DEBUG=false`, `display_errors=0`.
- `core_configuracion_sistema` con registro activo id=1.
- Asignación de menús a roles verificada en `core_rol_menu`.
- Bitácora funcional (`bitacora_eventos`) para eventos de seguridad y cambios.
