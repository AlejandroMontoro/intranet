# Script para configurar estándares de Git en Core
# Ejecutar con: PowerShell -ExecutionPolicy Bypass -File setup-git-standards.ps1

Write-Host "🔧 Configurando estándares de Git para Core..." -ForegroundColor Green

# Verificar si estamos en un repositorio Git
if (-not (Test-Path ".git")) {
    Write-Host "❌ Error: No se encontró un repositorio Git en este directorio" -ForegroundColor Red
    Write-Host "💡 Ejecuta 'git init' primero para inicializar el repositorio" -ForegroundColor Yellow
    exit 1
}

# Configurar plantilla de commit
Write-Host "📝 Configurando plantilla de commit..." -ForegroundColor Blue
git config commit.template .gitmessage
if ($LASTEXITCODE -eq 0) {
    Write-Host "✅ Plantilla de commit configurada" -ForegroundColor Green
} else {
    Write-Host "❌ Error configurando plantilla de commit" -ForegroundColor Red
}

# Configurar editor (VS Code como predeterminado)
Write-Host "📝 Configurando editor para commits..." -ForegroundColor Blue
$editor = Read-Host "¿Qué editor prefieres para commits? (code/notepad/vim) [code]"
if ([string]::IsNullOrWhiteSpace($editor)) { $editor = "code" }

switch ($editor.ToLower()) {
    "code" { 
        git config core.editor "code --wait"
        Write-Host "✅ Editor configurado: Visual Studio Code" -ForegroundColor Green
    }
    "notepad" { 
        git config core.editor "notepad"
        Write-Host "✅ Editor configurado: Notepad" -ForegroundColor Green
    }
    "vim" { 
        git config core.editor "vim"
        Write-Host "✅ Editor configurado: Vim" -ForegroundColor Green
    }
    default { 
        Write-Host "⚠️  Editor no reconocido, usando predeterminado" -ForegroundColor Yellow
    }
}

# Crear directorio de hooks si no existe
$hooksDir = ".git/hooks"
if (-not (Test-Path $hooksDir)) {
    New-Item -ItemType Directory -Path $hooksDir -Force | Out-Null
}

# Crear hook para validar mensajes de commit
Write-Host "🔍 Configurando validación de mensajes de commit..." -ForegroundColor Blue
$commitMsgHook = @"
#!/bin/sh
# Hook para validar mensajes de commit según estándares del Core

commit_file=`$1
commit_msg=`$(cat `$commit_file)

# Regex para validar formato de commit
commit_regex="^(feat|fix|docs|style|refactor|perf|test|chore|security|db|ui|api|config)(\(.+\))?: .{1,50}$"

# Verificar si el mensaje cumple el formato
if ! echo "`$commit_msg" | grep -qE "`$commit_regex"; then
    echo ""
    echo "❌ MENSAJE DE COMMIT INVÁLIDO"
    echo ""
    echo "📋 Formato requerido:"
    echo "   <tipo>(<ámbito>): <descripción>"
    echo ""
    echo "🏷️  Tipos válidos:"
    echo "   feat, fix, docs, style, refactor, perf, test, chore,"
    echo "   security, db, ui, api, config"
    echo ""
    echo "🎯 Ejemplos válidos:"
    echo "   feat(auth): implementar autenticación con Argon2ID"
    echo "   fix(menus): corregir permisos en submenús"
    echo "   perf(database): optimizar consultas con índices"
    echo ""
    echo "📚 Ver docs/COMMIT_STANDARDS.md para más información"
    echo "📚 También revisa docs/GIT_QUICK_GUIDE.md para atajos y ejemplos"
    echo ""
    exit 1
fi

# Verificar longitud de la descripción
description=`$(echo "`$commit_msg" | head -n1 | sed 's/^[^:]*: //')
if [ `${#description} -gt 50 ]; then
    echo ""
    echo "❌ DESCRIPCIÓN DEMASIADO LARGA"
    echo ""
    echo "📏 La descripción debe tener máximo 50 caracteres"
    echo "   Actual: `${#description} caracteres"
    echo ""
    echo "💡 Consejo: Sé más conciso en la descripción"
    echo ""
    exit 1
fi

echo "✅ Mensaje de commit válido"
exit 0
"@

$commitMsgHookPath = "$hooksDir/commit-msg"
$commitMsgHook | Out-File -FilePath $commitMsgHookPath -Encoding UTF8
if ($LASTEXITCODE -eq 0) {
    Write-Host "✅ Hook de validación creado" -ForegroundColor Green
} else {
    Write-Host "❌ Error creando hook de validación" -ForegroundColor Red
}

# Hacer el hook ejecutable (en sistemas Unix-like)
if ($IsLinux -or $IsMacOS) {
    chmod +x $commitMsgHookPath
}

# Configurar algunas opciones útiles de Git
Write-Host "⚙️  Configurando opciones adicionales de Git..." -ForegroundColor Blue

# Configurar colores
git config color.ui auto
git config color.branch auto
git config color.diff auto
git config color.status auto

# Configurar aliases útiles
git config alias.st status
git config alias.co checkout
git config alias.br branch
git config alias.ci commit
git config alias.unstage "reset HEAD --"
git config alias.last "log -1 HEAD"
git config alias.visual "!gitk"

# Configurar push por defecto
git config push.default simple

Write-Host "✅ Opciones adicionales configuradas" -ForegroundColor Green

# Mostrar configuración actual
Write-Host ""
Write-Host "📋 Configuración actual de Git:" -ForegroundColor Cyan
Write-Host "   Plantilla de commit: $(git config commit.template)" -ForegroundColor White
Write-Host "   Editor: $(git config core.editor)" -ForegroundColor White
Write-Host "   Push default: $(git config push.default)" -ForegroundColor White

Write-Host ""
Write-Host "🎉 ¡Configuración completada!" -ForegroundColor Green
Write-Host ""
Write-Host "📚 Próximos pasos:" -ForegroundColor Yellow
Write-Host "   1. Lee docs/COMMIT_STANDARDS.md para conocer las convenciones"
Write-Host "   2. Usa 'git commit' para crear commits con la plantilla"
Write-Host "   3. Los mensajes serán validados automáticamente"
Write-Host ""
Write-Host "💡 Ejemplo de uso:" -ForegroundColor Cyan
Write-Host "   git add ."
Write-Host "   git commit  # Se abrirá el editor con la plantilla"
Write-Host ""