# Guía Rápida de Git (Core)

Esta guía te ayudará a usar los estándares de commit implementados en el proyecto Core.
Nota: adapta nombres y rutas al entorno. `BASE_URL_PATH` debe coincidir con la carpeta bajo `htdocs` (ej. `/ses-nomina` o `/ses-core`), y el nombre del sistema debe definirse en configuración (p.ej. `MAIL_FROM_NAME`).

## Comandos Básicos Configurados

### Aliases Disponibles
```bash
git st          # git status
git co          # git checkout
git br          # git branch
git ci          # git commit
git unstage     # git reset HEAD --
git last        # git log -1 HEAD
```

## 🎯 Flujo de Trabajo Recomendado

### 1. Verificar Estado
```bash
git st                    # Ver archivos modificados
git diff                  # Ver cambios específicos
```

### 2. Preparar Commit
```bash
git add archivo.php       # Agregar archivo específico
git add .                 # Agregar todos los cambios
git unstage archivo.php   # Quitar archivo del staging
```

### 3. Crear Commit
```bash
git ci                    # Se abre editor con plantilla
# O directamente:
git ci -m "feat(auth): implementar recuperación de contraseña"
```

## 📝 Formato de Commit

### Estructura
```
<tipo>(<ámbito>): <descripción>

[cuerpo opcional]

[pie opcional]
```

### Tipos Más Usados
- **feat**: Nueva funcionalidad
- **fix**: Corrección de errores
- **refactor**: Refactorización de código
- **perf**: Mejoras de rendimiento
- **docs**: Cambios en documentación
- **style**: Cambios de formato
- **security**: Mejoras de seguridad

### Ámbitos Comunes
- **auth**: Autenticación
- **users**: Usuarios
- **menus**: Menús del sistema
- **config**: Configuración
- **payroll**: Módulo de pagos/remuneraciones (usa nombre genérico si tu core no gestiona ese dominio)
- **database**: Base de datos

## ✅ Ejemplos Prácticos

### Nuevas Funcionalidades
```bash
git ci -m "feat(payroll): agregar cálculo de horas extras"
git ci -m "feat(reportes): implementar exportación a Excel"
git ci -m "feat(auth): agregar autenticación de dos factores"
```

### Correcciones
```bash
git ci -m "fix(auth): corregir validación de contraseñas"
git ci -m "fix(menus): resolver problema de permisos"
git ci -m "fix(database): corregir consulta de empleados activos"
```

### Mejoras de Rendimiento
```bash
git ci -m "perf(database): optimizar consultas con índices"
git ci -m "perf(auth): implementar cache de sesión"
git ci -m "perf(config): agregar cache de configuración"
```

### Refactorización
```bash
git ci -m "refactor(models): convertir AuthModel a clase"
git ci -m "refactor(controllers): mejorar estructura MVC"
git ci -m "refactor(config): optimizar funciones de utilidad"
```

## 🔍 Verificar Commits

### Ver Historial
```bash
git last                 # Último commit
git log --oneline -10    # Últimos 10 commits en una línea
git log --graph --oneline # Historial gráfico
```

### Ver Cambios
```bash
git show                 # Ver último commit completo
git show HEAD~1          # Ver commit anterior
git diff HEAD~1          # Comparar con commit anterior
```

## Comandos Útiles

### Deshacer Cambios
```bash
git co -- archivo.php    # Descartar cambios en archivo
git reset HEAD~1         # Deshacer último commit (mantener cambios)
git reset --hard HEAD~1  # Deshacer último commit (perder cambios)
```

### Ramas
```bash
git br                   # Ver ramas locales
git br -a                # Ver todas las ramas
git co -b nueva-rama     # Crear y cambiar a nueva rama
git co main              # Cambiar a rama main
```

### Sincronización
```bash
git fetch                # Obtener cambios remotos
git pull                 # Obtener y fusionar cambios
git push                 # Enviar commits al repositorio remoto
```

## 📚 Recursos Adicionales

- **docs/COMMIT_STANDARDS.md**: Documentación completa de estándares
- **README.md**: Documentación del proyecto
- **.gitmessage**: Plantilla de commit (se abre automáticamente)

## 🚨 Errores Comunes

### Mensaje de Commit Inválido
```
❌ Error: "fix bug"
✅ Correcto: "fix(auth): corregir validación de email"
```

### Descripción Muy Larga
```
❌ Error: "feat(auth): implementar un sistema completo de autenticación con múltiples factores"
✅ Correcto: "feat(auth): implementar autenticación multifactor"
```

### Sin Ámbito Específico
```
❌ Error: "feat: nueva funcionalidad"
✅ Correcto: "feat(payroll): agregar cálculo de deducciones"
```

## 💡 Consejos

1. **Commits Atómicos**: Un cambio lógico por commit
2. **Mensajes Claros**: Describe QUÉ cambió, no CÓMO
3. **Commits Frecuentes**: No acumules muchos cambios
4. **Probar Antes**: Asegúrate que el código funciona
5. **Revisar Cambios**: Usa `git diff` antes del commit

## 🎯 Flujo Completo de Ejemplo

```bash
# 1. Ver estado actual
git st

# 2. Ver cambios específicos
git diff config/config.php

# 3. Agregar archivos
git add config/config.php

# 4. Crear commit con plantilla
git ci
# Se abre editor con plantilla, escribir:
# feat(config): agregar cache de configuración del sistema

# 5. Verificar commit
git last

# 6. Enviar al repositorio
git push
```

---

**¡Recuerda!** Los estándares de commit ayudan a mantener un historial limpio y facilitan la colaboración en equipo.