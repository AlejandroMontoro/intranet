<?php
// Dashboard básico neutro para sistemas nuevos
require_once __DIR__ . '/../config/config.php';
?>

<div class="container-fluid py-3">
    <div class="alert alert-warning d-flex align-items-center" role="alert">
      <i class="bi bi-exclamation-triangle-fill flex-shrink-0 me-2"></i>
      <div>
      Sistema en modo básico: completa la configuración general para habilitar el dashboard principal.
      </div>
    </div>

    <!-- Hero Section -->
    <div class="bg-light p-4 rounded-3 mb-4 text-center border">
        <i class="bi bi-speedometer2 display-4 text-primary mb-3"></i>
        <h2 class="h4 mb-1">Sistema en modo básico</h2>
        <p class="text-muted mb-0">Este panel es neutral y no muestra datos sensibles. Completa los datos generales para habilitar el dashboard principal.</p>
        <div class="mt-3">
          <a href="#" onclick="cargarVista('views/configuracion/index.php')" class="btn btn-primary btn-sm">
          <i class="bi bi-gear me-1"></i>Ir a Configuración
          </a>
        </div>
    </div>

    <div class="row">
      <!-- Guía de configuración -->
      <div class="col-md-6 mb-4">
        <div class="card h-100 border-0 shadow-sm">
          <div class="card-body">
          <h3 class="h6 mb-0"><i class="bi bi-lightbulb me-2"></i>¿Qué necesitas completar?</h3>
          <hr>
          <p class="text-muted">Estos parámetros activan la experiencia completa del sistema:</p>
          <ul class="list-unstyled mb-0 small">
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i><strong>Nombre del sistema</strong></li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i><strong>Descripción</strong></li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i><strong>Versión</strong></li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i><strong>Tiempo de sesión</strong></li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i><strong>Logo del sistema</strong></li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i><strong>Color del menú lateral</strong></li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i><strong>Modo mantenimiento</strong> y <strong>mensaje</strong></li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i><strong>Email del administrador</strong></li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i><strong>Emails de copia</strong></li>
          </ul>
          </div>
        </div>
      </div>

      <!-- Accesos rápidos -->
      <div class="col-md-6 mb-4">
        <div class="card h-100 border-0 shadow-sm">
          <div class="card-body">
          <h3 class="h6 mb-0"><i class="bi bi-wrench me-2"></i>Accesos rápidos</h3>
          <hr>
          <div class="d-grid gap-2">
            <button class="btn btn-outline-primary text-start" onclick="cargarVista('views/configuracion/index.php')">
              <i class="bi bi-gear me-1"></i> Abrir Configuración General
            </button>
            <button class="btn btn-outline-info text-start" onclick="cargarVista('views/usuarios/perfil.php')">
              <i class="bi bi-person me-1"></i> Revisar perfil de usuario
            </button>
          </div>
          </div>
        </div>
      </div>
    </div>

    <div class="text-center mt-2">
          <small class="text-muted d-block">Este panel no muestra datos sensibles ni métricas hasta completar la configuración.</small>
          <small class="text-muted d-block">Cuando definas <strong>nombre</strong> y <strong>descripción</strong> del sistema, el dashboard principal se activará automáticamente.</small>
    </div>
</div>