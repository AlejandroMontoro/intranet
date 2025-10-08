<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba de Submenús</title>
    <link href="assets/libs/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/libs/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/variables.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        body {
            background: #f8fafc;
            padding: 20px;
        }
        .test-container {
            max-width: 300px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .sidebar-menu {
            background: var(--sidebar-bg);
            padding: 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Prueba de Funcionalidad de Submenús</h2>
        <p>Esta es una prueba aislada para verificar que los submenús funcionen correctamente con Bootstrap.</p>
        
        <div class="test-container">
            <div class="sidebar-menu">
                <ul class="nav flex-column">
                    <!-- Menú con submenús -->
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="collapse" href="#menuConfig" role="button" aria-expanded="false" aria-controls="menuConfig">
                            <i class="bi bi-gear"></i> 
                            Configuración 
                            <i class="bi bi-chevron-down ms-auto"></i>
                        </a>
                        <div class="submenu collapse" id="menuConfig">
                            <ul class="nav flex-column">
                                <li class="nav-item">
                                    <a class="nav-link" href="#" onclick="alert('Gestión de Menús clickeado')">
                                        <i class="bi bi-menu-button-wide"></i> 
                                        Gestión de Menús
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#" onclick="alert('Roles y Permisos clickeado')">
                                        <i class="bi bi-shield-check"></i> 
                                        Roles y Permisos
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#" onclick="alert('Configuración Sistema clickeado')">
                                        <i class="bi bi-gear"></i> 
                                        Configuración Sistema
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    
                    <!-- Otro menú con submenús -->
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="collapse" href="#menuUsers" role="button" aria-expanded="false" aria-controls="menuUsers">
                            <i class="bi bi-people"></i> 
                            Gestión de usuarios 
                            <i class="bi bi-chevron-down ms-auto"></i>
                        </a>
                        <div class="submenu collapse" id="menuUsers">
                            <ul class="nav flex-column">
                                <li class="nav-item">
                                    <a class="nav-link" href="#" onclick="alert('Lista de Usuarios clickeado')">
                                        <i class="bi bi-people"></i> 
                                        Lista de Usuarios
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#" onclick="alert('Gestión de Roles clickeado')">
                                        <i class="bi bi-person-badge"></i> 
                                        Gestión de Roles
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    
                    <!-- Menú simple sin submenús -->
                    <li class="nav-item">
                        <a class="nav-link" href="#" onclick="alert('Empresas clickeado')">
                            <i class="bi bi-building"></i> 
                            Empresas
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        
        <div class="mt-4">
            <h4>Instrucciones:</h4>
            <ol>
                <li>Haz clic en "Configuración" o "Gestión de usuarios" para expandir los submenús</li>
                <li>Haz clic en cualquier submenú para verificar que funcione</li>
                <li>Los submenús deberían expandirse y contraerse suavemente</li>
            </ol>
        </div>
    </div>

    <script src="assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
        console.log('Bootstrap cargado:', typeof bootstrap !== 'undefined');
        
        // Agregar eventos de debug
        document.addEventListener('DOMContentLoaded', function() {
            const collapseElements = document.querySelectorAll('.collapse');
            collapseElements.forEach(element => {
                element.addEventListener('show.bs.collapse', function() {
                    console.log('Expandiendo:', this.id);
                });
                element.addEventListener('hide.bs.collapse', function() {
                    console.log('Contrayendo:', this.id);
                });
            });
        });
    </script>
</body>
</html>