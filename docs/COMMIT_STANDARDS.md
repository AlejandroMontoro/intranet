# Estándares de Mensajes de Commit (Core)

Este documento establece las convenciones para los mensajes de commit en el proyecto Core, siguiendo las mejores prácticas de desarrollo colaborativo.
Nota: adapta nombres y rutas al entorno. `BASE_URL_PATH` debe coincidir con la carpeta bajo `htdocs` (ej. `/ses-nomina` o `/ses-core`), y el nombre del sistema debe definirse en configuración (p.ej. `MAIL_FROM_NAME`).

## Formato General

```
<tipo>(<ámbito>): <descripción>

[cuerpo opcional]

[pie opcional]
```

## 🏷️ Tipos de Commit

### Tipos Principales
- **feat**: Nueva funcionalidad para el usuario
- **fix**: Corrección de errores
- **docs**: Cambios en documentación
- **style**: Cambios de formato (espacios, comas, etc.)
- **refactor**: Refactorización de código sin cambios funcionales
- **perf**: Mejoras de rendimiento
- **test**: Agregar o modificar tests
- **chore**: Tareas de mantenimiento (dependencias, configuración)

### Tipos Específicos del Proyecto
- **security**: Mejoras de seguridad
- **db**: Cambios en base de datos o migraciones
- **ui**: Cambios en interfaz de usuario
- **api**: Cambios en endpoints o API
- **config**: Cambios en configuración del sistema

#### Convenciones para Auditoría (Bitácora)
- Documentación y guías de auditoría se etiquetan como `docs(audit)`.
- Cambios de código que afectan registros de bitácora se etiquetan según el área, p. ej.:
  - `fix(controllers): corregir tipo_recurso en registrarEvento`
  - `refactor(models): normalizar id_rol/id_recurso en BitacoraModel`
  - `perf(helpers): optimizar BitacoraServicio para menor overhead`
- Referencias de contexto: mencionar `README.md` y `docs/CODE_QUALITY_GUIDE.md` cuando se actualicen.

## 🎯 Ámbitos (Scope)

### Módulos del Sistema
- **auth**: Autenticación y autorización
- **users**: Gestión de usuarios
- **menus**: Sistema de menús
- **config**: Configuración del sistema
- **payroll**: Módulo de pagos/remuneraciones (usa nombre genérico si tu core no gestiona ese dominio)
- **empleados**: Gestión de empleados
- **reportes**: Sistema de reportes

### Componentes Técnicos
- **models**: Modelos de datos
- **controllers**: Controladores
- **views**: Vistas y templates
- **assets**: CSS, JS, imágenes
- **database**: Base de datos
- **security**: Seguridad

## ✅ Ejemplos de Buenos Commits

### Funcionalidades Nuevas
```
feat(auth): agregar autenticación con Argon2ID
feat(payroll): implementar cálculo automático de deducciones
feat(reportes): agregar exportación a PDF
```

### Correcciones
```
fix(auth): corregir validación de contraseñas vacías
fix(menus): resolver problema de permisos en submenús
fix(database): corregir consulta de usuarios activos
```

### Mejoras de Rendimiento
```
perf(database): optimizar consultas con índices
perf(auth): implementar cache de sesión de usuario
perf(config): agregar cache de configuración del sistema
```

### Seguridad
```
security(auth): implementar headers de seguridad
security(input): agregar sanitización de datos de entrada
security(session): mejorar gestión de timeouts
```

### Refactorización
```
refactor(models): convertir AuthModel a clase
refactor(controllers): mejorar estructura de controladores
refactor(config): optimizar funciones de base de datos
```

### Documentación
```
docs: agregar README completo del proyecto
docs(api): documentar endpoints de autenticación
docs(setup): actualizar guía de instalación
docs(audit): actualizar sección de Bitácora y convenciones de eventos
```

## ❌ Ejemplos de Commits a Evitar

```
❌ "fix bug"
❌ "update code"
❌ "changes"
❌ "wip"
❌ "asdf"
❌ "fix(auth): fix the thing that was broken"
```

## 📝 Reglas de Escritura

### Descripción
- **Usar imperativo**: "agregar" en lugar de "agregado" o "agregando"
- **Máximo 50 caracteres** para la línea de descripción
- **Minúsculas**: comenzar con letra minúscula
- **Sin punto final** en la descripción
- **Ser específico**: describir QUÉ se cambió, no POR QUÉ

### Cuerpo (Opcional)
- **Separar con línea en blanco** de la descripción
- **Máximo 72 caracteres por línea**
- **Explicar el POR QUÉ** del cambio
- **Incluir contexto** si es necesario

### Pie (Opcional)
- **Referencias a issues**: `Closes #123`, `Fixes #456`
- **Breaking changes**: `BREAKING CHANGE: descripción`
- **Co-autores**: `Co-authored-by: Nombre <email>`

## 🔄 Flujo de Trabajo Recomendado

### 1. Antes del Commit
```bash
# Revisar cambios
git status
git diff

# Agregar archivos específicos
git add archivo1.php archivo2.js
```

### 2. Escribir el Commit
```bash
# Commit con mensaje descriptivo
git commit -m "feat(auth): implementar recuperación de contraseña"

# O usar editor para mensajes largos
git commit
```

### 3. Commits Atómicos
- **Un cambio por commit**: cada commit debe representar un cambio lógico
- **Commits compilables**: cada commit debe dejar el código en estado funcional
- **Commits relacionados**: agrupar cambios relacionados en el mismo commit

## 🏆 Mejores Prácticas

### Frecuencia
- **Commits frecuentes**: hacer commits pequeños y frecuentes
- **No acumular cambios**: evitar commits masivos con múltiples funcionalidades

### Calidad
- **Probar antes de commit**: asegurar que el código funciona
- **Revisar cambios**: usar `git diff` antes del commit
- **Commits limpios**: no incluir archivos temporales o de configuración personal

### Colaboración
- **Mensajes claros**: otros desarrolladores deben entender el cambio
- **Contexto suficiente**: incluir información relevante en el cuerpo
- **Referencias**: vincular con issues o tareas cuando sea apropiado

## Herramientas Útiles

### Configuración de Git
```bash
# Configurar editor para commits
git config --global core.editor "code --wait"

# Plantilla de commit
git config --global commit.template ~/.gitmessage
```

### Hooks de Git
```bash
# Hook para validar mensajes de commit
# .git/hooks/commit-msg
#!/bin/sh
commit_regex='^(feat|fix|docs|style|refactor|perf|test|chore|security|db|ui|api|config)(\(.+\))?: .{1,50}'

if ! grep -qE "$commit_regex" "$1"; then
    echo "Mensaje de commit inválido. Usar formato: tipo(ámbito): descripción"
    exit 1
fi
```

## 📚 Referencias

- [Conventional Commits](https://www.conventionalcommits.org/)
- [Angular Commit Guidelines](https://github.com/angular/angular/blob/master/CONTRIBUTING.md#commit)
- [Git Best Practices](https://git-scm.com/book/en/v2/Distributed-Git-Contributing-to-a-Project)

---

**Nota**: Estos estándares ayudan a mantener un historial de cambios limpio y facilitan la colaboración en equipo, el debugging y la generación automática de changelogs.