# SES-Nómina

Sistema web para gestión de nóminas, desarrollado en PHP (vanilla) con arquitectura MVC y componentes frontend sencillos.

## 📋 Descripción
SES-Nómina ofrece administración de usuarios, menús, roles y módulos básicos de empresa y reportes. El proyecto prioriza buenas prácticas, seguridad y una estructura clara para mantenimiento.

## 🛠️ Tecnologías
- Backend: PHP 7.3+
- BD: MySQL/MariaDB
- Frontend: HTML, CSS, JavaScript (vanilla), Bootstrap
- Servidor: Apache (XAMPP) o servidor embebido de PHP
- Arquitectura: MVC

## 📁 Estructura del Proyecto Actual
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
├── includes/                 # Plantillas compartidas (header, footer, menú)
├── migration_archive/        # Scripts y pruebas archivadas (históricos)
├── models/                   # Modelos (Auth, Menú, Rol, Usuario, Configuración)
├── views/                    # Vistas (auth, configuracion, usuarios, reportes, etc.)
├── index.php                 # Entrada principal
├── keep_alive.php            # Ping de sesión
├── README.md                 # Este archivo
├── UI_STANDARDS.md           # Guía de estilos UI
├── COMMIT_STANDARDS.md       # Estándares de commits
├── GIT_QUICK_GUIDE.md        # Guía rápida de Git
└── .env.example              # Ejemplo de variables de entorno
```

## ⚙️ Configuración y Variables de Entorno
El sistema carga variables desde `.env` (mediante `config/config.php`). Valores relevantes:

- `DB_HOST` (default `localhost`)
- `DB_USER` (default `root`)
- `DB_PASS` (default `root`) → En XAMPP suele ser vacío `""`
- `DB_NAME` (default `core_db`) → Recomendada: `ses_nomina`
- `DB_CHARSET` (default `utf8mb4`)
- `APP_ENV` (default `production`) → `development` en local
- `APP_DEBUG` (default `false`)
- `SESSION_TIMEOUT_DEFAULT` (default `30` minutos)
- `BASE_URL_PATH` (default `/ses-core`) → Debe ser `/ses-nomina`

Ejemplo `.env` recomendado para local (Windows/XAMPP):
```
APP_ENV=development
APP_DEBUG=true
SESSION_TIMEOUT_DEFAULT=30

DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=ses_nomina
DB_CHARSET=utf8mb4

# IMPORTANTE: Coincidir con la carpeta bajo htdocs
BASE_URL_PATH=/ses-nomina
```

## 🚀 Puesta en Marcha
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

## 🧩 Módulos Clave
- Autenticación: `views/auth/login.php`, `controllers/AuthController.php`
- Gestión de Menús: `views/configuracion/menus.php`, `assets/js/menus.js`, `controllers/GestionMenusController.php`
- Roles y Asignaciones: `views/usuarios/roles.php`, `assets/js/roles.js`, `controllers/RolController.php`
- Usuarios: `views/usuarios/index.php`, `assets/js/usuarios.js`, `controllers/UsuarioController.php`
- Configuración del Sistema: `views/configuracion/index.php`, `controllers/ConfiguracionSistemaController.php`

## 🎨 UI y Estilos
- Estilos principales en `assets/css/` (ej. `datatables-custom.css`).
- Indicadores de estado unificados con clases `status-dot` (sin estilos inline).
- Ver guía `UI_STANDARDS.md` para convenciones de UI.

## 🧹 Mantenimiento y Limpieza
- Archivos de prueba se encuentran en `migration_archive/` y no deben ejecutarse en producción.
- Se han retirado referencias y archivos no usados (ej. JS huérfanos) para mantener el proyecto liviano.

## 🔒 Buenas Prácticas
- Validación y sanitización de entradas en controladores y modelos.
- Uso de sentencias preparadas para SQL.
- Manejo de sesión con timeout configurable.
- Evitar estilos inline; preferir clases reutilizables.

## 🐛 Troubleshooting
- Ajusta `BASE_URL_PATH` si las rutas de assets no cargan.
- Confirma que Apache serve `htdocs` (o usa el servidor embebido en `C:\xampp\htdocs`).
- Para errores `401`, inicia sesión antes de probar vistas protegidas.

## 🤝 Contribución
- Revisa `COMMIT_STANDARDS.md` y `GIT_QUICK_GUIDE.md`.
- Sigue la arquitectura MVC y las guías de UI.
- Documenta cambios en controladores/JS cuando corresponda.

## 📄 Licencia
Proyecto interno. Define la licencia si se distribuye externamente.

## 📞 Soporte
- Documentación: este README y archivos `.md` del repositorio.
- Issues: gestiona incidencias en el sistema de seguimiento correspondiente.