# Estándar de Auditoría y Bitácora de Controladores (Core)

Este documento define reglas obligatorias para registrar movimientos críticos en todos los controladores mediante `helpers/BitacoraServicio.php`.
Nota: adapta nombres y rutas al entorno. `BASE_URL_PATH` debe coincidir con la carpeta bajo `htdocs` (ej. `/intranet`) y el nombre visible del sistema debe definirse en configuración (p.ej. `MAIL_FROM_NAME`).

## Objetivos
- Asegurar trazabilidad de acciones clave para auditoría y análisis forense.
- Estandarizar nombres de eventos, estados y contexto en toda la aplicación.
- Minimizar datos sensibles; registrar solo lo necesario y útil.

## API de Bitácora
- Uso: `BitacoraServicio::registrarEvento(string $accion, string $estado, array $contextoOpcional)`
- Estados permitidos:
  - `exito`: operación completada.
  - `denegado`: validación o autorización fallida, o precondición no satisfecha.
  - `error`: error inesperado, excepción, fallo operativo.
- Contexto mínimo requerido:
  - `tipo_recurso`: `usuario`, `rol`, `menu`, `rol_menu`, `perfil`, `config`, `recovery`, `dashboard`, `sesion`.
  - `id_recurso`: entero cuando aplique (ID del recurso afectado).
  - `descripcion`: breve y clara del resultado.
  - Opcionales: `cantidad` en listados, `detalles` para claves relevantes no sensibles.
- El servicio completa automáticamente: `id_usuario`, `id_rol`, `direccion_ip`, `agente_usuario`, `id_sesion`, `id_solicitud`, `origen`, `metodo_http`, `ruta`.

## Convención de Nombres de Eventos
- Formato: `MODULO_ACCION`, en mayúsculas y con guiones bajos.
- Ejemplos: `LOGIN_EXITO`, `USUARIO_CREAR`, `ROL_ELIMINAR`, `MENU_CONSULTAR`, `PERFIL_PASSWORD`.
 - Evitar nombres acoplados a dominios específicos si se usa como core (ej. preferir `PAYROLL_*` en lugar de `NOMINA_*`).

## Cobertura Obligatoria de Movimientos Críticos
Registra siempre los siguientes grupos de eventos por módulo:

- Autenticación (`AuthController`, `logout.php`)
  - `LOGIN_EXITO` / `LOGIN_FALLIDO` / `LOGIN_ERROR` / `LOGIN_DENEGADO_MANTENIMIENTO`
  - `LOGOUT` (éxito)
- Recuperación de contraseña (`RecoveryController`)
  - `RECOVERY_VALIDACION`, `RECOVERY_USUARIO`, `RECOVERY_SOLICITUD` (éxito/error)
  - `RECOVERY_PASSWORD` (éxito/error), `RECOVERY_EMAIL` (éxito/error)
- Usuarios (`UsuarioController`)
  - `USUARIO_CREAR` (éxito/denegado/error)
  - `USUARIO_ACTUALIZAR` (éxito/denegado/error)
  - `USUARIO_ELIMINAR` (éxito/denegado/error)
  - `USUARIO_CAMBIAR_ESTADO` (éxito/denegado/error)
  - `USUARIO_CONSULTAR` (éxito/denegado/error) en `listar/obtener`
- Roles (`RolController`)
  - `ROL_CREAR`, `ROL_ACTUALIZAR`, `ROL_ELIMINAR` (éxito/denegado/error)
  - `ROL_ESTADO_CAMBIAR`, `ROL_CANCELAR` (éxito/denegado/error)
  - `ROL_CONSULTAR` (éxito/error) en `listar`
  - `ROL_USUARIOS_CONSULTAR` (éxito/denegado/error)
- Asignación rol–menú (`RolMenuController`)
  - `ROL_MENU_ASIGNAR`, `ROL_MENU_REMOVER`, `ROL_MENU_ACTUALIZAR` (éxito/denegado/error)
  - `ROL_MENU_CONSULTAR` (éxito/denegado)
- Menús (`GestionMenusController`)
  - `MENU_CREAR`, `MENU_ACTUALIZAR`, `MENU_ELIMINAR` (éxito/denegado/error)
  - `MENU_CONSULTAR` (éxito/error) en `obtener/listar`
  - Validaciones (optativo): `MENU_VALIDAR_NOMBRE`, `MENU_VALIDAR_ORDEN` (denegado/exito)
- Perfil (`PerfilController`)
  - `PERFIL_ACTUALIZAR` (éxito/denegado/error)
  - `PERFIL_PASSWORD` (éxito/denegado/error)
  - `PERFIL_DESCARGAR` (éxito/error)
  - `PERFIL_ACTIVIDAD` (éxito/denegado/error)
- Configuración del sistema (`ConfiguracionSistemaController`)
  - `CONFIG_CONSULTAR`, `CONFIG_ACTUALIZAR` (éxito/denegado/error)
  - `CONFIG_LOGO_SUBIR` (éxito/denegado)
  - `CONFIG_MANTENIMIENTO_ACTIVADO` y `CONFIG_MANTENIMIENTO_SESIONES` (éxito/error)
- Dashboard (`DashboardController`)
  - `DASHBOARD_ESTADISTICAS`, `DASHBOARD_ACTIVIDAD`, `DASHBOARD_GRAFICOS` (éxito/error)
  - `DASHBOARD_PETICION` (denegado) cuando método/acción no válidos
- Bitácora de usuarios (`BitacoraUsuariosController`)
  - `BITACORA_USUARIOS_CONSULTAR` (éxito/denegado/error)

## Reglas de Implementación
- Validaciones previas: registrar como `denegado` con `descripcion` específica.
- Éxito: registrar `exito` solo después de devolver respuesta satisfactoria.
- Errores: capturar excepciones y registrar `error` antes de responder con `500`.
- Lecturas masivas: incluir `cantidad` cuando aplique.
- No registrar secretos: nunca incluir contraseñas, tokens o datos sensibles en `descripcion` ni `detalles`.

## Checklist de Auditoría por Controlador
- [ ] Incluye `requireAuthentication` y validación de método HTTP donde aplique.
- [ ] Usa `BitacoraServicio` en todas las ramas críticas: éxito/denegado/error.
- [ ] Usa nombres de evento siguiendo `MODULO_ACCION`.
- [ ] Envía `tipo_recurso`, `id_recurso` (si aplica) y `descripcion`.
- [ ] En listados, añade `cantidad` cuando esté disponible.

---
Última actualización: estandarización de cobertura de auditoría.
 
## Campos mínimos requeridos (tabla `bitacora_eventos`)
- `id` (INT, PK, AUTO_INCREMENT)
- `accion` (VARCHAR(64))
- `estado_evento` (ENUM('exito','denegado','error'))
- `tipo_recurso` (VARCHAR(32), NULL)
- `id_usuario` (INT)
- `id_rol` (INT, NULL)
- `id_recurso` (INT, NULL)
- `descripcion` (VARCHAR(255), NULL)
- `direccion_ip` (VARCHAR(45))
- `agente_usuario` (VARCHAR(255))
- `id_sesion` (VARCHAR(64))
- `id_solicitud` (VARCHAR(64))
- `origen` (VARCHAR(32))
- `metodo_http` (VARCHAR(16))
- `ruta` (VARCHAR(255))
- `fecha_hora` (TIMESTAMP, DEFAULT CURRENT_TIMESTAMP)

Notas:
- `tipo_recurso` se normaliza a `NULL` si llega vacío/"0"/numérico.
- `id_rol` e `id_recurso` se guardan `NULL` si no son numéricos.
- `descripcion` se recorta; vacío → `NULL`.

## Guía de creación manual (sin herramientas externas)
- Crear la tabla en tu motor (MySQL/MariaDB) usando un script de DB interno.
- Asegurar colación `utf8mb4` y engine `InnoDB`.
- Ejemplo de definición:

```
CREATE TABLE IF NOT EXISTS `bitacora_eventos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `accion` VARCHAR(64) NOT NULL,
  `estado_evento` ENUM('exito','denegado','error') NOT NULL,
  `tipo_recurso` VARCHAR(32) NULL,
  `id_usuario` INT UNSIGNED NOT NULL,
  `id_rol` INT UNSIGNED NULL,
  `id_recurso` INT UNSIGNED NULL,
  `descripcion` VARCHAR(255) NULL,
  `direccion_ip` VARCHAR(45) NOT NULL,
  `agente_usuario` VARCHAR(255) NOT NULL,
  `id_sesion` VARCHAR(64) NOT NULL,
  `id_solicitud` VARCHAR(64) NOT NULL,
  `origen` VARCHAR(32) NOT NULL,
  `metodo_http` VARCHAR(16) NOT NULL,
  `ruta` VARCHAR(255) NOT NULL,
  `fecha_hora` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_usuario_fecha` (`id_usuario`, `fecha_hora`),
  INDEX `idx_accion_estado` (`accion`, `estado_evento`),
  INDEX `idx_tipo_recurso` (`tipo_recurso`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Verificación rápida:
- `SELECT accion, estado_evento, tipo_recurso, id_usuario, id_rol, id_recurso, descripcion, fecha_hora FROM bitacora_eventos ORDER BY fecha_hora DESC LIMIT 20;`
- Si existen registros antiguos con `tipo_recurso='0'`, actualizar según acción.
