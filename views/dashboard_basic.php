<?php
// Dashboard básico neutro para sistemas nuevos
require_once __DIR__ . '/../config/config.php';
?>

<div class="container-fluid py-3">
  <!-- Aviso fijo del modo básico -->
  <div class="alert alert-warning d-flex align-items-center" role="alert">
    <i class="bi bi-exclamation-triangle me-2"></i>
    <div>
      Sistema en modo básico: completa la configuración general para habilitar el dashboard principal.
    </div>
  </div>

  <!-- Hero / Introducción -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body d-flex flex-column flex-md-row align-items-start align-items-md-center gap-3">
      <div class="flex-grow-1">
        <h2 class="h4 mb-1">Sistema en modo básico</h2>
        <p class="text-muted mb-0">Este panel es neutral y no muestra datos sensibles. Completa los datos generales para habilitar el dashboard principal.</p>
      </div>
      <div>
        <a href="#" class="btn btn-primary" data-url="views/configuracion/index.php">
          <i class="bi bi-gear me-1"></i>Ir a Configuración
        </a>
      </div>
    </div>
  </div>

  <div class="row">
    <!-- Bloque de orientación -->
    <div class="col-12 col-lg-7">
      <div class="card shadow-sm mb-4">
        <div class="card-header bg-light">
          <h3 class="h6 mb-0"><i class="bi bi-lightbulb me-2"></i>¿Qué necesitas completar?</h3>
        </div>
        <div class="card-body">
          <p class="text-muted">Estos parámetros activan la experiencia completa del sistema:</p>
          <ul class="list-unstyled mb-0">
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

    <!-- Bloque complementario / Accesos rápidos -->
    <div class="col-12 col-lg-5">
      <div class="card shadow-sm mb-4">
        <div class="card-header bg-light">
          <h3 class="h6 mb-0"><i class="bi bi-wrench me-2"></i>Accesos rápidos</h3>
        </div>
        <div class="card-body">
          <div class="d-grid gap-2">
            <a href="#" class="btn btn-outline-primary" data-url="views/configuracion/index.php">
              <i class="bi bi-gear me-1"></i> Abrir Configuración General
            </a>
            <a href="#" class="btn btn-outline-secondary" data-url="views/usuarios/perfil.php">
              <i class="bi bi-person me-1"></i> Revisar perfil de usuario
            </a>
          </div>
          <hr>
          <small class="text-muted d-block">Este panel no muestra datos sensibles ni métricas hasta completar la configuración.</small>
          <small class="text-muted d-block">Cuando definas <strong>nombre</strong> y <strong>descripción</strong> del sistema, el dashboard principal se activará automáticamente.</small>
        </div>
      </div>
    </div>
  </div>
</div>