# SES-Nómina

Sistema de Gestión de Nóminas desarrollado en PHP vanilla con arquitectura MVC.

## 📋 Descripción

SES-Nómina es un sistema web robusto y seguro diseñado para la gestión integral de nóminas empresariales. Desarrollado con PHP puro siguiendo el patrón MVC (Modelo-Vista-Controlador), ofrece una solución completa para el manejo de empleados, cálculos de nómina y administración del sistema.

## 🚀 Características Principales

### Funcionalidades Core
- **Gestión de Empleados**: Registro, edición y administración de datos de empleados
- **Cálculo de Nóminas**: Procesamiento automático de salarios, deducciones y bonificaciones
- **Reportes**: Generación de reportes detallados de nóminas y empleados
- **Gestión de Usuarios**: Sistema de autenticación y autorización
- **Configuración del Sistema**: Panel de administración para configuraciones generales

### Características de Seguridad
- **Autenticación Segura**: Sistema de login con contraseñas hasheadas (Argon2ID)
- **Variables de Entorno**: Configuración segura mediante archivos `.env`
- **Headers de Seguridad**: Protección contra XSS, CSRF y otras vulnerabilidades
- **Validación de Entrada**: Sanitización y validación de todos los datos de entrada
- **Logging de Auditoría**: Registro de intentos de login y actividades del sistema
- **Gestión de Sesiones**: Control de timeout y regeneración de IDs de sesión

## 🛠️ Tecnologías Utilizadas

- **Backend**: PHP 7.3+
- **Base de Datos**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Servidor Web**: Apache (XAMPP)
- **Arquitectura**: MVC (Modelo-Vista-Controlador)

## 📁 Estructura del Proyecto

```
ses-nomina/
├── config/
│   ├── config.php              # Configuración principal y funciones utilitarias
│   └── .env                    # Variables de entorno (no incluido en Git)
├── controllers/
│   ├── AuthController.php      # Controlador de autenticación
│   ├── RecoveryController.php  # Controlador de recuperación de contraseña
│   ├── ConfiguracionSistemaController.php  # Controlador de configuración
│   ├── GestionMenusController.php          # Controlador de gestión de menús
│   └── logout.php              # Controlador de cierre de sesión
├── models/
│   ├── AuthModel.php           # Modelo de autenticación
│   ├── MenuModel.php           # Modelo de menús
│   └── ConfiguracionSistemaModel.php       # Modelo de configuración
├── views/
│   ├── auth/                   # Vistas de autenticación
│   ├── admin/                  # Vistas de administración
│   └── layouts/                # Plantillas y layouts
├── assets/
│   ├── css/                    # Hojas de estilo
│   ├── js/                     # Scripts JavaScript
│   └── img/                    # Imágenes y recursos
├── includes/
│   └── menu.php                # Menú principal del sistema
├── logs/                       # Archivos de log (no incluido en Git)
├── .gitignore                  # Archivos excluidos de Git
└── README.md                   # Este archivo
```

## ⚙️ Instalación y Configuración

### Requisitos Previos

- **XAMPP** (Apache + MySQL + PHP 7.3+)
- **Git** (opcional, para clonar el repositorio)
- **Navegador Web** moderno

### Pasos de Instalación

1. **Clonar o descargar el proyecto**
   ```bash
   git clone [URL_DEL_REPOSITORIO]
   cd ses-nomina
   ```

2. **Configurar XAMPP**
   - Instalar XAMPP desde [https://www.apachefriends.org/](https://www.apachefriends.org/)
   - Iniciar Apache y MySQL desde el panel de control de XAMPP
   - Colocar el proyecto en `C:\xampp\htdocs\ses-nomina\`

3. **Configurar la Base de Datos**
   - Acceder a phpMyAdmin: `http://localhost/phpmyadmin`
   - Crear una nueva base de datos llamada `ses_nomina`
   - Importar el archivo SQL de estructura (si está disponible)

4. **Configurar Variables de Entorno**
   - Copiar el archivo `.env.example` a `.env` (si existe)
   - O crear un nuevo archivo `.env` en la carpeta `config/`:
   ```env
   # Configuración de Base de Datos
   DB_HOST=localhost
   DB_NAME=ses_nomina
   DB_USER=root
   DB_PASS=
   
   # Configuración de la Aplicación
   APP_ENV=development
   APP_DEBUG=true
   APP_URL=http://localhost/ses-nomina
   
   # Configuración de Seguridad
   SESSION_TIMEOUT=1800
   HASH_ALGORITHM=PASSWORD_ARGON2ID
   ```

5. **Configurar Permisos**
   - Asegurar que la carpeta `logs/` tenga permisos de escritura
   - Verificar permisos de la carpeta `assets/img/` para subida de archivos

6. **Acceder al Sistema**
   - Abrir navegador y ir a: `http://localhost/ses-nomina`
   - Usar las credenciales por defecto (configurar según la base de datos)

## 🔧 Configuración del Sistema

### Variables de Entorno

El sistema utiliza variables de entorno para configuraciones sensibles. Crear un archivo `.env` en la carpeta `config/` con las siguientes variables:

| Variable | Descripción | Valor por Defecto |
|----------|-------------|-------------------|
| `DB_HOST` | Host de la base de datos | `localhost` |
| `DB_NAME` | Nombre de la base de datos | `ses_nomina` |
| `DB_USER` | Usuario de la base de datos | `root` |
| `DB_PASS` | Contraseña de la base de datos | *(vacío)* |
| `APP_ENV` | Entorno de la aplicación | `development` |
| `APP_DEBUG` | Modo debug | `true` |
| `SESSION_TIMEOUT` | Timeout de sesión (segundos) | `1800` |

### Configuración de Seguridad

El sistema incluye múltiples capas de seguridad:

- **Headers de Seguridad**: Configurados automáticamente
- **Validación de Entrada**: Todas las entradas son sanitizadas
- **Contraseñas Seguras**: Hasheadas con Argon2ID
- **Gestión de Sesiones**: Timeout automático y regeneración de IDs

## 📚 Uso del Sistema

### Autenticación

1. **Login**: Acceder con usuario y contraseña
2. **Recuperación**: Opción de recuperación de contraseña (en desarrollo)
3. **Logout**: Cierre seguro de sesión

### Panel de Administración

- **Configuración del Sistema**: Personalización de parámetros generales
- **Gestión de Menús**: Administración de la estructura de navegación
- **Gestión de Usuarios**: Control de accesos y permisos

### Funcionalidades Principales

- **Dashboard**: Vista general del sistema
- **Empleados**: Gestión completa de empleados
- **Nóminas**: Procesamiento y cálculo de nóminas
- **Reportes**: Generación de informes detallados

## 🔒 Seguridad

### Medidas Implementadas

1. **Autenticación Robusta**
   - Contraseñas hasheadas con Argon2ID
   - Validación de fortaleza de contraseñas
   - Logging de intentos de acceso

2. **Protección de Datos**
   - Variables de entorno para datos sensibles
   - Sanitización de todas las entradas
   - Prepared statements para consultas SQL

3. **Headers de Seguridad**
   - X-Frame-Options: DENY
   - X-Content-Type-Options: nosniff
   - X-XSS-Protection: 1; mode=block
   - Referrer-Policy: strict-origin-when-cross-origin
   - Content Security Policy básica

4. **Gestión de Sesiones**
   - Timeout automático
   - Regeneración de IDs de sesión
   - Destrucción segura de sesiones

### Recomendaciones de Seguridad

- Cambiar credenciales por defecto
- Configurar HTTPS en producción
- Realizar backups regulares
- Mantener PHP y dependencias actualizadas
- Revisar logs de seguridad regularmente

## 🐛 Solución de Problemas

### Problemas Comunes

1. **Error de Conexión a Base de Datos**
   - Verificar que MySQL esté ejecutándose
   - Comprobar credenciales en `.env`
   - Verificar que la base de datos existe

2. **Problemas de Permisos**
   - Verificar permisos de escritura en `logs/`
   - Comprobar permisos de `assets/img/`

3. **Errores de Sesión**
   - Verificar configuración de PHP para sesiones
   - Comprobar permisos de directorio temporal

4. **Problemas de Carga de Archivos**
   - Verificar configuración de `upload_max_filesize` en PHP
   - Comprobar permisos de directorio de destino

### Logs del Sistema

Los logs se almacenan en la carpeta `logs/`:
- `auth.log`: Intentos de autenticación
- `error.log`: Errores del sistema (si está configurado)

## 🤝 Contribución

### Estándares de Código

- Seguir la estructura MVC existente
- Documentar todas las funciones y clases
- Usar prepared statements para consultas SQL
- Validar y sanitizar todas las entradas
- Implementar manejo de errores apropiado

### Proceso de Desarrollo

1. Crear rama para nueva funcionalidad
2. Implementar cambios siguiendo estándares
3. Probar funcionalidad completamente
4. Documentar cambios realizados
5. Crear pull request con descripción detallada

## 📄 Licencia

Este proyecto está bajo la licencia [ESPECIFICAR LICENCIA]. Ver el archivo `LICENSE` para más detalles.

## 📞 Soporte

Para soporte técnico o consultas:
- **Email**: [ESPECIFICAR EMAIL]
- **Documentación**: Ver este README y comentarios en el código
- **Issues**: Reportar problemas en el sistema de issues del repositorio

## 🔄 Changelog

### Versión Actual
- ✅ Implementación de variables de entorno
- ✅ Mejoras de seguridad (headers, autenticación)
- ✅ Refactorización de controladores y modelos
- ✅ Documentación completa del código
- ✅ Sistema de logging de auditoría

### Próximas Funcionalidades
- 🔄 Sistema completo de recuperación de contraseñas
- 🔄 Panel de reportes avanzados
- 🔄 API REST para integraciones
- 🔄 Notificaciones por email

---

**Desarrollado con ❤️ para la gestión eficiente de nóminas empresariales**