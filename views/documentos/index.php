<?php
require_once __DIR__ . '/../../config/config.php';
checkMaintenanceMode();
if (!isAuthenticated()) { redirect('views/auth/login.php'); exit(); }
$systemConfig = getSystemConfig();
$rolId = $_SESSION['rol_id'] ?? ($_SESSION['user_data']['rol_id'] ?? null);
$nombreRol = $_SESSION['nombre_rol'] ?? ($_SESSION['user_data']['nombre_rol'] ?? '');
$isAdmin = (intval($rolId) === 1 || strtolower((string)$nombreRol) === 'administrador');
?>
<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center mb-3">
                <h2 class="mb-0 me-2"><i class="bi bi-files"></i> Documentos</h2>
                <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalDocumentos" title="¿Qué puedes hacer aquí?">
                    <i class="bi bi-info-circle fs-5"></i>
                </button>
                <button type="button" class="btn btn-primary ms-2" id="btnNuevoDoc" onclick="abrirModalDocumento()">
                    <i class="bi bi-upload me-2"></i> Nuevo documento
                </button>
            </div>
            <p class="text-muted mb-4">Gestiona documentos, versiones y metadatos.</p>
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">Listado</h5>
                </div>
                <div class="card-body">
                    <div id="tablaDocumentos" class="w-100">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Cargando...</span>
                            </div>
                            <p class="mt-2 text-muted">Cargando documentos...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Gestión Carpetas -->
<div class="modal fade" id="modalGestionCarpetas" tabindex="-1" aria-labelledby="modalGestionCarpetasLabel" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalGestionCarpetasLabel"><i class="bi bi-folder me-2"></i>Gestionar Carpetas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formNuevaCarpeta" class="mb-3">
                    <div class="input-group mb-2">
                        <input type="text" class="form-control form-control-sm" name="nombre" placeholder="Nombre nueva carpeta" required>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Crear</button>
                    </div>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light">Dentro de:</span>
                        <select class="form-select form-select-sm" name="parent_id" id="newFolderParent">
                            <option value="">(Raíz)</option>
                        </select>
                    </div>
                </form>
                <div id="listaCarpetas" class="list-group list-group-flush border rounded" style="max-height: 300px; overflow-y: auto;">
                    <!-- Items -->
                </div>
            </div>
            <div class="modal-footer">
                 <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
<script>
window.buildFolderOptions = (flatList, parentId = null, level = 0) => {
    if (!Array.isArray(flatList)) return ''; // Fix for TypeError: flatList.filter is not a function
    
    let html = '';
    const children = flatList.filter(item => {
        const p = item.parent_id;
        // Treat null, empty string, or "0" as root
        if (parentId === null) return !p || p == 0 || p === '0';
        return p == parentId;
    });

    children.forEach(child => {
        let prefix = '';
        if (level > 0) {
            // Use HTML entities for reliable spacing
            prefix = '&nbsp;&nbsp;&nbsp;&nbsp;'.repeat(level) + '&#x2514;&#x2500;&nbsp;';
        }
        
        html += `<option value="${child.id_carpeta}">${prefix}📁 ${child.nombre}</option>`;
        html += window.buildFolderOptions(flatList, child.id_carpeta, level + 1);
    });
    return html;
};

window.abrirGestionCarpetas = function(){
    const modalEl = document.getElementById('modalGestionCarpetas');
    const bs = bootstrap.Modal.getOrCreateInstance(modalEl);
    const lista = document.getElementById('listaCarpetas');
    const form = document.getElementById('formNuevaCarpeta');
    const parentSel = document.getElementById('newFolderParent');
    
    // Función para actualizar los selects externos (en los formularios de documento)
    const updateExternalSelects = () => {
         if (typeof window.cargarCatalogos !== 'function') return;
         window.cargarCatalogos().then(j => {
             if(!j || !j.success || !j.data) return;
             const carpetas = j.data.carpetas || [];
             const opts = '<option value="" selected>Sin carpeta</option>' + window.buildFolderOptions(carpetas);
             const s1 = document.getElementById('docCarpeta');
             const s2 = document.getElementById('editCarpeta');
             if(s1) { const v = s1.value; s1.innerHTML = opts; s1.value = v; }
             if(s2) { const v = s2.value; s2.innerHTML = opts; s2.value = v; }
         });
    };

    const buildFolderList = (flatList, parentId = null, depth = 0) => {
        let html = '';
        const children = flatList.filter(item => {
            const p = item.parent_id;
            if (parentId === null) return !p || p == 0 || p === '0';
            return p == parentId;
        });

        if (children.length === 0 && depth === 0 && flatList.length === 0) {
            return '<div class="text-center p-3 text-muted small">No hay carpetas creadas</div>';
        }

        children.forEach(c => {
            const padding = depth * 20;
            // Visual indicator for hierarchy level in the list
            const iconColor = depth === 0 ? 'text-warning' : 'text-secondary';
            html += `
                <div class="list-group-item d-flex justify-content-between align-items-center" style="padding-left: ${10 + padding}px;">
                    <div>
                        <i class="bi bi-folder2 ${iconColor} me-2"></i>
                        <span class="fw-medium">${c.nombre}</span>
                    </div>
                    <div class="btn-group btn-group-sm">
                         <button class="btn btn-outline-danger btn-sm border-0" onclick="eliminarCarpeta(${c.id_carpeta})" title="Eliminar"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
            `;
            html += buildFolderList(flatList, c.id_carpeta, depth + 1);
        });
        return html;
    };

    const cargarCarpetas = () => {
        lista.innerHTML = '<div class="text-center p-3"><div class="spinner-border spinner-border-sm text-primary"></div></div>';
        const urlSec = (window.BASE_URL || '<?php echo BASE_URL; ?>') + 'controllers/DocumentosCarpetaController.php';
        standardFetch(urlSec, { method: 'POST', body: new URLSearchParams({ accion:'listar' }) })
        .then(j => {
            if(j && j.success && Array.isArray(j.data)){
                lista.innerHTML = buildFolderList(j.data);
                // Update parent select in create form
                if(parentSel) {
                    parentSel.innerHTML = '<option value="">(Raíz)</option>' + window.buildFolderOptions(j.data);
                }
            } else {
                lista.innerHTML = '<div class="text-danger p-3 small">Error al cargar</div>';
            }
        }).catch(() => lista.innerHTML = '<div class="text-danger p-3 small">Error de conexión</div>');
    };

    form.onsubmit = (e) => {
        e.preventDefault();
        const fd = new FormData(form);
        fd.append('accion', 'crear');
        fd.append('activo', '1');
        const urlSec = (window.BASE_URL || '<?php echo BASE_URL; ?>') + 'controllers/DocumentosCarpetaController.php';
        standardFetch(urlSec, { method:'POST', body: fd }).then(j => {
            if(j && j.success){
                form.reset();
                cargarCarpetas();
                updateExternalSelects(); // Actualizar selects inmediatamente
            } else {
                ModalHandler.error((j && j.message) || 'Error al crear');
            }
        });
    };

    window.eliminarCarpeta = (id) => {
        if(!confirm('¿Eliminar esta carpeta? Si tiene subcarpetas, podrían quedar huérfanas.')) return;
        const fd = new URLSearchParams({ accion:'eliminar', id: id });
        const urlSec = (window.BASE_URL || '<?php echo BASE_URL; ?>') + 'controllers/DocumentosCarpetaController.php';
        standardFetch(urlSec, { method:'POST', body: fd }).then(j => {
            if(j && j.success) {
                cargarCarpetas();
                updateExternalSelects(); // Actualizar selects inmediatamente
            }
            else ModalHandler.error((j && j.message) || 'Error al eliminar');
        });
    };

    bs.show();
    cargarCarpetas();
    
    modalEl.addEventListener('hidden.bs.modal', function () {
         updateExternalSelects();
    }, { once: true });
};
</script>
<div class="modal fade" id="modalNuevoDocumento" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalNuevoDocumentoLabel">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalNuevoDocumentoLabel"><i class="bi bi-upload me-2"></i>Nuevo documento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formNuevoDocumento" enctype="multipart/form-data" novalidate>
                <div class="modal-body py-2">
                    <div id="newDocAlert" class="alert alert-danger d-none py-1 px-2 small mb-2"></div>
                    <div class="row">
                        <!-- Columna Izquierda: Formulario -->
                        <div class="col-lg-8 border-end">
                            <div class="row g-2 mb-2">
                                <div class="col-md-7">
                                    <label class="form-label small mb-1">Archivo</label>
                                    <input type="file" class="form-control form-control-sm" name="archivo" required />
                                    <div class="invalid-feedback">Por favor seleccione un archivo.</div>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small mb-1">Fecha de vigencia</label>
                                    <input type="datetime-local" class="form-control form-control-sm" name="fecha_vigencia" />
                                </div>
                            </div>
                            
                            <div class="mb-2">
                                <label class="form-label small mb-1">Nombre Visual (Portal)</label>
                                <input type="text" class="form-control form-control-sm" name="nombre_portal" placeholder="Nombre corto" />
                                <div class="form-text" style="font-size: 0.75rem; margin-top: 2px;">Si vacío, usa nombre original.</div>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Tipo</label>
                                    <select class="form-select form-select-sm" name="id_tipo" id="docTipo" required>
                                        <option value="" selected>Seleccione...</option>
                                    </select>
                                    <div class="invalid-feedback">Seleccione un tipo.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Estado</label>
                                    <select class="form-select form-select-sm" name="id_estado" id="docEstado" required>
                                        <option value="" selected>Seleccione...</option>
                                    </select>
                                    <div class="invalid-feedback">Seleccione un estado.</div>
                                </div>
                            </div>
                            <div class="mb-2">
                                 <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="destacado" id="newDestacado" value="1" <?php echo $isAdmin ? '' : 'disabled'; ?>>
                                    <label class="form-check-label small" for="newDestacado">Destacados (Imágenes)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="comunicado" id="newComunicado" value="1" <?php echo $isAdmin ? '' : 'disabled'; ?>>
                                    <label class="form-check-label small" for="newComunicado">Comunicados (Imágenes/Videos)</label>
                                </div>
                            </div>

                            <div class="mb-2">
                                <label class="form-label small mb-1">Carpeta de archivo</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="bi bi-folder2-open"></i></span>
                                    <select class="form-select" name="id_carpeta" id="docCarpeta">
                                        <option value="" selected>Sin carpeta</option>
                                    </select>
                                    <button class="btn btn-outline-primary" type="button" onclick="abrirGestionCarpetas()" title="Gestionar Carpetas">
                                        <i class="bi bi-plus-circle me-1"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mb-2">
                                <label class="form-label small mb-1">Descripción</label>
                                <textarea class="form-control form-control-sm" name="descripcion" rows="2"></textarea>
                            </div>
                        </div>

                        <!-- Columna Derecha: Visibilidad y Roles -->
                        <div class="col-lg-4">
                            <div class="card bg-light border-0 h-100">
                                <div class="card-body p-2 d-flex flex-column">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <label class="form-label small mb-0 fw-bold">Visibilidad <span class="text-danger">*</span></label>
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" name="es_publico" id="newEsPublico" value="1">
                                            <label class="form-check-label small" for="newEsPublico">Público (Todos)</label>
                                        </div>
                                    </div>
                                    <label class="form-label small mb-1 text-muted">Roles con acceso:</label>
                                    <div id="newRolesContainer" class="border rounded bg-white p-2 flex-grow-1" style="overflow-y: auto; min-height: 200px;">
                                        <div class="text-muted small text-center">Cargando...</div>
                                    </div>
                                    <div id="newRolesFeedback" class="text-danger small mt-1 d-none">
                                        <i class="bi bi-exclamation-circle me-1"></i>Debe seleccionar al menos un rol o marcar como público.
                                    </div>
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" id="newPermitirDescarga">
                                        <label class="form-check-label small" for="newPermitirDescarga">Permitir descarga</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-1">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="infoModalDocumentos" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="infoModalDocumentosLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="infoModalDocumentosLabel"><i class="bi bi-info-circle me-2"></i>¿Qué puedes hacer aquí?</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <ul class="list-unstyled mb-0">
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Subir nuevos documentos y asignar metadatos</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Consultar listado y estado de documentos</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Gestionar versiones y vigencias</li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>
<!-- MODALES DE VISTA PREVIA -->
<div class="modal fade" id="visorUniversal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-fullscreen-md-down">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold">Vista Previa</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-0" style="height: 85vh;">
          <!-- Contenedor para Iframe/Embed -->
          <div id="visorEmbedContainer" class="w-100 h-100 d-none">
              <iframe id="visorIframe" class="w-100 h-100 border-0" allowfullscreen></iframe>
          </div>
          
          <!-- Fallback para Office Local -->
          <div id="visorFallback" class="w-100 h-100 d-none d-flex flex-column align-items-center justify-content-center text-center bg-light p-4">
              <i class="bi bi-file-earmark-text display-1 text-secondary mb-3 opacity-50"></i>
              <h4 class="fw-bold text-dark mb-2">Vista previa no disponible</h4>
              <p class="text-muted mb-4" id="visorFallbackMsg">
                  La vista previa online de Microsoft requiere que el sitio sea público.<br>Como estás en una red local, no se puede usar el visor externo.
              </p>
              <button id="visorFallbackBtn" class="btn btn-primary px-4 py-2 rounded-pill shadow-sm">
                  <i class="bi bi-download me-2"></i>Descargar / Abrir
              </button>
          </div>

          <!-- Contenedor Video -->
          <div id="visorVideoContainer" class="w-100 h-100 d-none bg-black d-flex align-items-center justify-content-center">
              <video id="visorVideoPlayer" controls class="w-100 h-100" style="max-height: 85vh;">
                  Tu navegador no soporta video HTML5.
              </video>
          </div>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
    // I18N removed
    const getControllerPath = () => 'controllers/DocumentosController.php';
    const url = getControllerPath();
    const IS_ADMIN = <?php echo $isAdmin ? 'true' : 'false'; ?>;
    const renderListado = (data) => {
        const cont = document.getElementById('tablaDocumentos');
        const H = { 
            id: '#', 
            nombre: 'Nombre', 
            tipo: 'Tipo', 
            estado: 'Estatus', 
            version: 'Versión', 
            alta: 'Alta', 
            vigencia: 'Vigencia', 
            acciones: 'Acciones' 
        };
        let html = `
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm align-middle" id="tablaDocumentosTable">
                    <thead>
                        <tr>
                            <th>${H.id}</th>
                            <th>${H.nombre}</th>
                            <th>${H.tipo}</th>
                            <th>${H.estado}</th>
                            <th>${H.version}</th>
                            <th>${H.alta}</th>
                            <th>${H.vigencia}</th>
                            <th>${H.acciones}</th>
                        </tr>
                    </thead>
                    <tbody>`;
        (Array.isArray(data) ? data : []).forEach(d => {
            const ctrl = (window.BASE_URL || '<?php echo BASE_URL; ?>') + 'controllers/DocumentosController.php';
            const src = d.id_documento ? (ctrl + '?accion=descargar&id_documento=' + encodeURIComponent(String(d.id_documento))) : '';
            const ext = String(d.ruta_fisica||'').split('.').pop().toLowerCase();
            const canPreview = ['pdf','jpg','jpeg','png','webp','gif'].includes(ext);
            const isOffice = ['doc','docx','xls','xlsx','ppt','pptx'].includes(ext);
            const isVideo = ['mp4','mov','webm','m4v','ogg'].includes(ext);
            const estVal = String(d.estado || '').trim();
            const estRaw = estVal.toLowerCase();
            let estClass = 'status-dot--inactive';
            let labelClass = 'text-muted';
            // EST removed as MESSAGES is no longer used
        let estLabel = d.estado || 'Desconocido';
        if (estVal === 'A' || estRaw.startsWith('act')) { estClass = 'status-dot--active'; labelClass = 'text-success'; }
        else if (estVal === 'D' || estRaw.startsWith('desact') || estRaw.startsWith('ina')) { estClass = 'status-dot--disabled'; labelClass = 'text-warning'; }
        else if (estVal === 'B' || estRaw.startsWith('elim') || estRaw.startsWith('baj')) { estClass = 'status-dot--inactive'; labelClass = 'text-danger'; }
        if (estVal === 'A' || estRaw.startsWith('act')) { estLabel = 'Activo'; }
        else if (estVal === 'D' || estRaw.startsWith('desact') || estRaw.startsWith('ina')) { estLabel = 'Desactivado'; }
        else if (estVal === 'B' || estRaw.startsWith('elim') || estRaw.startsWith('baj')) { estLabel = 'Eliminado'; }
        const displayName = d.nombre_portal || d.nombre_original;
        const secondaryName = d.nombre_portal ? d.nombre_original : '';
        let permitirDescarga = true;
        try {
          const p = d && typeof d.permisos === 'string' ? JSON.parse(d.permisos) : (d && typeof d.permisos === 'object' ? d.permisos : null);
          if (p && Object.prototype.hasOwnProperty.call(p, 'descarga')) {
            permitirDescarga = parseInt(p.descarga) === 1;
          }
        } catch(_){}
        html += `
            <tr>
                <td>${d.id_documento}</td>
                <td>
                    <span class="d-block fw-semibold text-truncate" style="max-width:380px" title="${displayName}">${displayName}</span>
                    ${secondaryName ? `<small class="d-block text-muted text-truncate" style="max-width:380px">${secondaryName}</small>` : ''}
                </td>
                <td>${d.tipo || ''}</td>
                <td>
                  <div class="d-flex align-items-center">
                    <span class="status-dot ${estClass}" data-bs-toggle="tooltip" title="${estLabel}" aria-label="${estLabel}"></span>
                    <span class="status-dot__label small fw-semibold ${labelClass}">${estLabel}</span>
                  </div>
                </td>
                <td><span class="text-truncate d-inline-block small" style="max-width: 100px;">${d.version || ''}</span></td>
                <td><span class="text-truncate d-inline-block small" style="max-width: 120px;">${d.fecha_alta || ''}</span></td>
                <td><span class="text-truncate d-inline-block small" style="max-width: 120px;">${d.fecha_vigencia || ''}</span></td>
                <td>
                  <div class="d-flex gap-1 align-items-center justify-content-center text-nowrap" role="group" aria-label="Acciones">
                    ${src && permitirDescarga ? `<i class=\"bi bi-download text-primary cursor-pointer action-icon\" title=\"Descargar\" data-action=\"descargar\" data-src=\"${src}\"></i>` : ''}
                    ${(src && canPreview) ? `<i class=\"bi bi-eye text-secondary cursor-pointer action-icon\" title=\"Vista previa\" data-action=\"preview\" data-src=\"${src}&inline=1\" data-id=\"${d.id_documento}\"></i>` : ''}
                    ${(src && isOffice) ? `<i class=\"bi bi-eye text-secondary cursor-pointer action-icon\" title=\"Vista previa (Navegador)\" data-action=\"preview_office\" data-src=\"${src}&inline=1\" data-id=\"${d.id_documento}\"></i>` : ''}
                    ${(src && isVideo) ? `<i class=\"bi bi-play-circle text-secondary cursor-pointer action-icon\" title=\"Reproducir video\" data-action=\"preview_video\" data-src=\"${src}&inline=1\" data-id=\"${d.id_documento}\"></i>` : ''}
                    <i class="bi bi-pencil text-primary cursor-pointer action-icon" title="Editar" data-action="editar" data-id="${d.id_documento}"></i>
                    <i class="bi bi-clock-history text-muted cursor-pointer action-icon" title="Versiones" data-action="versiones" data-id="${d.id_documento}"></i>
                        <i class="bi bi-trash text-danger cursor-pointer action-icon" title="Eliminar" data-action="eliminar" data-id="${d.id_documento}"></i>
                      </div>
                    </td>
                </tr>`;
        });
        html += `
                    </tbody>
                </table>
            </div>`;
        cont.innerHTML = html;
        if (typeof window.initDataTable === 'function') {
            window.initDataTable('#tablaDocumentosTable', {
                columnDefs: [ 
                  { targets: 1, className: 'text-nowrap', width: 380 },
                  { targets: 4, className: 'text-nowrap', width: 120 },
                  { targets: 5, className: 'text-nowrap', width: 100 },
                  { targets: 6, className: 'text-nowrap', width: 120 },
                  { targets: 7, className: 'text-nowrap', width: 120 },
                  { targets: -1, orderable: false, className: 'text-center text-nowrap' },
                ],
                order: [[0,'desc']],
                autoWidth: false
            });
        }
        if (typeof bootstrap !== 'undefined' && cont.querySelector('[data-bs-toggle="tooltip"]')) {
            const tEls = cont.querySelectorAll('[data-bs-toggle="tooltip"]');
            tEls.forEach(el => new bootstrap.Tooltip(el));
        }
        if (cont._docClickHandler) { try { cont.removeEventListener('click', cont._docClickHandler); } catch(_){} }
        let documentosCache = Array.isArray(data) ? data.slice() : [];

        // Función unificada de vista previa
        const abrirVisorUnificado = (src, type, id) => {
            const modalEl = document.getElementById('visorUniversal');
            const embedC = document.getElementById('visorEmbedContainer');
            const iframe = document.getElementById('visorIframe');
            const videoC = document.getElementById('visorVideoContainer');
            const video = document.getElementById('visorVideoPlayer');
            const fallback = document.getElementById('visorFallback');
            const fallbackBtn = document.getElementById('visorFallbackBtn');
            const fallbackMsg = document.getElementById('visorFallbackMsg');

            // Reset UI
            if(embedC) embedC.classList.add('d-none');
            if(videoC) videoC.classList.add('d-none');
            if(fallback) fallback.classList.add('d-none');
            if(iframe) iframe.src = '';
            if(video) { video.pause(); video.src = ''; }

            // Registrar preview
            if(id) registrarPreview(id);

            // Determinar tipo si no es explícito
            if (!type) {
                // Inferir de src o extensión (simple check)
                if (/\.(mp4|mov|webm|ogg)$/i.test(src)) type = 'video';
                else if (/\.(doc|docx|xls|xlsx|ppt|pptx)$/i.test(src)) type = 'office';
                else type = 'file';
            }

            if(type === 'video') {
                if(videoC && video) {
                    videoC.classList.remove('d-none');
                    video.src = src;
                    video.load();
                }
            } else if (type === 'office') {
                 const isLocalhost = window.location.hostname === 'localhost' || 
                                   window.location.hostname === '127.0.0.1' || 
                                   window.location.hostname.startsWith('192.168.') || 
                                   window.location.hostname.startsWith('10.');
                
                if (isLocalhost) {
                    // Fallback Local
                    if(fallback) {
                        fallback.classList.remove('d-none');
                        if(fallbackBtn) {
                            const newBtn = fallbackBtn.cloneNode(true);
                            fallbackBtn.parentNode.replaceChild(newBtn, fallbackBtn);
                            newBtn.onclick = () => window.open(src, '_blank');
                        }
                        if(fallbackMsg) {
                            fallbackMsg.innerHTML = `
                                La vista previa online de Microsoft requiere que el sitio sea público.<br>
                                Como estás en una red local (${window.location.hostname}), no se puede usar el visor externo.<br>
                                <small class="text-muted">El archivo se descargará o abrirá según la configuración de tu equipo.</small>
                            `;
                        }
                    }
                } else {
                    // Office Online Viewer
                    if(embedC && iframe) {
                        embedC.classList.remove('d-none');
                        const absoluteSrc = src.startsWith('http') ? src : (window.location.origin + '/' + src.replace(/^\//,''));
                        iframe.src = 'https://view.officeapps.live.com/op/embed.aspx?src=' + encodeURIComponent(absoluteSrc);
                    }
                }
            } else {
                // Standard (PDF, Imagen, etc)
                if(embedC && iframe) {
                    embedC.classList.remove('d-none');
                    iframe.src = src;
                }
            }

            const bs = bootstrap.Modal.getOrCreateInstance(modalEl);
            bs.show();

            // Cleanup on close
            modalEl.addEventListener('hidden.bs.modal', function () {
                if(video) { video.pause(); video.src = ''; }
                if(iframe) iframe.src = '';
            }, { once:true });
        };

        cont._docClickHandler = function(e){
            const act = (sel)=> e.target.closest(sel);
            
            // Preview Standard
            const elPrev = act('[data-action="preview"]');
            if (elPrev) { 
                const src = elPrev.getAttribute('data-src'); 
                const id = parseInt(elPrev.getAttribute('data-id')); 
                abrirVisorUnificado(src, 'file', id);
                return; 
            }
            
            // Preview Office
            const elPrevOffice = act('[data-action="preview_office"]');
            if (elPrevOffice) { 
                const src = elPrevOffice.getAttribute('data-src'); 
                const id = parseInt(elPrevOffice.getAttribute('data-id')); 
                abrirVisorUnificado(src, 'office', id);
                return; 
            }
            
            // Preview Video
            const elPrevVideo = act('[data-action="preview_video"]');
            if (elPrevVideo) { 
                const src = elPrevVideo.getAttribute('data-src'); 
                const id = parseInt(elPrevVideo.getAttribute('data-id')); 
                abrirVisorUnificado(src, 'video', id);
                return; 
            }

            const elDown = act('[data-action="descargar"]');
            if (elDown) { const src = elDown.getAttribute('data-src'); if (src) window.open(src,'_blank'); return; }
            const elVer = act('[data-action="versiones"]');
            if (elVer) {
                const id = parseInt(elVer.getAttribute('data-id'));
                const urlVer = (window.BASE_URL || '<?php echo BASE_URL; ?>') + 'includes/menu.php?view=' + encodeURIComponent('views/documentos/versiones.php') + '&doc=' + encodeURIComponent(String(id));
                window.location.href = urlVer;
                return;
            }
            const elDel = act('[data-action="eliminar"]');
            if (elDel) {
                const id = parseInt(elDel.getAttribute('data-id'));
                const confirmarEliminar = () => {
                    const fd = new URLSearchParams({ accion:'eliminar', id_documento: String(id) });
                    standardFetch(url, { method:'POST', body: fd })
                        .then(j => { if (j && j.success) listarDocumentos(); else { ModalHandler.error((j && j.message) || 'Error al eliminar el documento.'); } });
                };
                if (typeof ModalHandler !== 'undefined') {
                    ModalHandler.confirm(
                        'Confirmar eliminación', 
                        '¿Deseas eliminar este registro?<br><small class="text-muted">Esta acción no se puede deshacer.</small>', 
                        'warning', 
                        confirmarEliminar
                    );
                } else {
                    if (window.confirm('¿Eliminar este registro?')) { confirmarEliminar(); }
                }
                return;
            }
            const elEdit = act('[data-action="editar"]');
            if (elEdit) {
                const id = parseInt(elEdit.getAttribute('data-id'));
                const doc = (documentosCache||[]).find(d => parseInt(d.id_documento) === id) || {};
                let permitirDescarga = true;
                try {
                  const p = doc && typeof doc.permisos === 'string' ? JSON.parse(doc.permisos) : (doc && typeof doc.permisos === 'object' ? doc.permisos : null);
                  if (p && Object.prototype.hasOwnProperty.call(p, 'descarga')) {
                    permitirDescarga = parseInt(p.descarga) === 1;
                  }
                } catch(_){}
                abrirModalEditarDocumento({
                  id: id,
                  nombre: doc.nombre_original || '',
                  nombrePortal: doc.nombre_portal || '',
                  tipoNombre: doc.tipo || '',
                  estadoNombre: doc.estado || '',
                  versionTxt: doc.version || '',
                  vigenciaTxt: doc.fecha_vigencia || '',
                  descripcion: doc.descripcion || '',
                  esPublico: parseInt(doc.es_publico || 0) === 1,
                  destacado: parseInt(doc.destacado || 0) === 1,
                  comunicado: parseInt(doc.comunicado || 0) === 1,
                  idCarpeta: parseInt(doc.id_carpeta || 0) || 0,
                  rutaFisica: doc.ruta_fisica || '',
                  nombreOriginal: doc.nombre_original || '',
                  permitirDescarga: permitirDescarga
                });
                return;
            }
        };
        cont.addEventListener('click', cont._docClickHandler);
    };

    const listarDocumentos = () => {
        return standardFetch(url, {
            method: 'POST',
            body: new URLSearchParams({ accion: 'listar' })
        }).then(j => {
            if (j && j.success) {
                // Soporte para respuesta { docs: [...], vistos: [...] } o array simple
                const docs = (j.data && Array.isArray(j.data.docs)) ? j.data.docs : (Array.isArray(j.data) ? j.data : []);
                renderListado(docs);
            }
        }).catch(() => {});
    };

    listarDocumentos();

    // Cargar catálogos y poblar selects del modal
    window.cargarCatalogos = () => {
        const fd = new FormData();
        fd.append('accion','catalogos');
        return standardFetch(url, {
            method: 'POST',
            body: fd
        });
    };
    
    // Helper para roles como checkboxes
    const renderRolesCheckboxes = (container, roles, selectedIds = []) => {
        if(!container) return;
        if(!roles || roles.length === 0) {
            container.innerHTML = '<div class="text-muted small text-center">No hay roles disponibles</div>';
            return;
        }
        container.innerHTML = roles.map(r => `
            <div class="form-check my-1">
                <input class="form-check-input role-check" type="checkbox" name="roles[]" value="${r.id_rol}" id="role_${container.id}_${r.id_rol}" ${selectedIds.includes(parseInt(r.id_rol)) ? 'checked' : ''} style="cursor:pointer;">
                <label class="form-check-label w-100" for="role_${container.id}_${r.id_rol}" style="cursor:pointer;">
                    ${r.nombre}
                </label>
            </div>
        `).join('');
    };

    window.abrirModalDocumento = function(){
        const modalEl = document.getElementById('modalNuevoDocumento');
        const bs = bootstrap.Modal.getOrCreateInstance(modalEl);
        const form = document.getElementById('formNuevoDocumento');
        if (form) {
            form.reset();
            form.classList.remove('was-validated');
            // Reset custom alerts
            const alertEl = document.getElementById('newDocAlert');
            if(alertEl) { alertEl.classList.add('d-none'); alertEl.textContent = ''; }
            const rolesFeedback = document.getElementById('newRolesFeedback');
            if(rolesFeedback) rolesFeedback.classList.add('d-none');
            const rolesCont = document.getElementById('newRolesContainer');
            if(rolesCont) rolesCont.classList.remove('border-danger');
        }
        const tipoSel = document.getElementById('docTipo');
        const catSel = document.getElementById('docCategoria');
        const estSel = document.getElementById('docEstado');
        const secSel = document.getElementById('docCarpeta');
        const fileInput = document.querySelector('#formNuevoDocumento input[type="file"][name="archivo"]');
        const carruselChk = document.getElementById('newDestacado');
        const comunicadoChk = document.getElementById('newComunicado');
        const body = document.querySelector('#formNuevoDocumento .modal-body');
        if (tipoSel) tipoSel.innerHTML = '<option value="" selected>Seleccione...</option>';
        if (estSel) estSel.innerHTML = '<option value="" selected>Seleccione...</option>';
        if (secSel) secSel.innerHTML = '<option value="" selected>Sin carpeta</option>';
        if (body) {
            const prevWarning = body.querySelector('.alert.alert-warning');
            if (prevWarning) prevWarning.remove();
        }
        const rolesCont = document.getElementById('newRolesContainer');
        if(rolesCont) rolesCont.innerHTML = '<div class="text-muted small text-center">Cargando roles...</div>';

        bs.show();
        cargarCatalogos().then(j => {
            if (!j.success || !j.data) return;
            const { tipos = [], estados = [], carpetas = [], roles = [] } = j.data;
            const fill = (selectId, items, idKey, labelKey) => {
                const sel = document.getElementById(selectId);
                if (!sel) return;
                sel.innerHTML = '<option value="" selected>Seleccione...</option>' + items.map(it => `<option value="${it[idKey]}">${it[labelKey]}</option>`).join('');
            };
            fill('docTipo', tipos, 'id_tipo', 'nombre');

            fill('docEstado', estados, 'id_estado', 'nombre');
            if (secSel) {
                // Use recursive builder for hierarchy
                secSel.innerHTML = '<option value="" selected>Sin carpeta</option>' + window.buildFolderOptions(carpetas);
            }
            
            renderRolesCheckboxes(rolesCont, roles);

            const esPubChk = document.getElementById('newEsPublico');
            const toggleRoles = () => {
                 const isPublic = esPubChk && esPubChk.checked;
                 const inputs = rolesCont ? rolesCont.querySelectorAll('input') : [];
                 inputs.forEach(inp => {
                     inp.disabled = isPublic;
                     if(isPublic) inp.checked = false;
                 });
                 if(rolesCont) rolesCont.style.opacity = isPublic ? '0.5' : '1';
            };

            if (esPubChk) {
                esPubChk.checked = false;
                esPubChk.onchange = toggleRoles;
                toggleRoles();
            }
            
            const submitBtn = document.querySelector('#formNuevoDocumento button[type="submit"]');
            const warning = document.createElement('div');
            warning.className = 'alert alert-warning mt-3';
            warning.textContent = 'Antes de dar de alta documentos, configure Tipo y Estado en el catálogo.';
            
            if (tipos.length === 0 || estados.length === 0) {
                if (submitBtn) submitBtn.disabled = true;
                if (body) body.appendChild(warning);
            } else {
                if (submitBtn) submitBtn.disabled = false;
            }
            const focusEl = document.getElementById('docTipo');
            if (focusEl) focusEl.focus();
        }).catch(() => {});

        if (IS_ADMIN && (carruselChk || comunicadoChk)) {
            carruselChk.checked = false;
            carruselChk.disabled = true;
            if (comunicadoChk) { comunicadoChk.checked = false; comunicadoChk.disabled = true; }
            const isImageName = (name) => /\.(png|jpe?g|webp|gif|bmp)$/i.test(String(name || ''));
            const isVideoName = (name) => /\.(mp4|mov|m4v|webm|ogg)$/i.test(String(name || ''));
            if (fileInput) {
                fileInput.onchange = function() {
                    const f = fileInput.files && fileInput.files[0];
                    const ok = f && isImageName(f.name);
                    carruselChk.disabled = !ok;
                    if (!ok) carruselChk.checked = false;
                    const okComm = f && (isImageName(f.name) || isVideoName(f.name));
                    if (comunicadoChk) {
                      comunicadoChk.disabled = !okComm;
                      if (!okComm) comunicadoChk.checked = false;
                    }
                };
            }
        }
    };

    function matchSelectByLabel(selectEl, label){
        if (!selectEl) return;
        const opts = Array.from(selectEl.options || []);
        const found = opts.find(o => String(o.text||'').trim().toLowerCase() === String(label||'').trim().toLowerCase());
        if (found) { selectEl.value = found.value; }
    }

    window.abrirModalEditarDocumento = function(info){
        const modalEl = document.getElementById('modalEditarDocumento');
        const bs = bootstrap.Modal.getOrCreateInstance(modalEl);
        const form = document.getElementById('formEditarDocumento');
        if (form) { form.reset(); }
        document.getElementById('editIdDoc').value = String(info.id||'');
        document.getElementById('editNombreOriginal').value = info.nombre || '';
        document.getElementById('editNombrePortal').value = info.nombrePortal || '';
        document.getElementById('editVersion').value = info.versionTxt || '';
        document.getElementById('editFechaVigencia').value = info.vigenciaTxt || '';
        const destChk = document.getElementById('editDestacado');
        const commChk = document.getElementById('editComunicado');
        if (destChk) { destChk.checked = !!info.destacado; }
        if (IS_ADMIN && (destChk || commChk)) {
            const isImageName = (name) => /\.(png|jpe?g|webp|gif|bmp)$/i.test(String(name || ''));
            const isVideoName = (name) => /\.(mp4|mov|m4v|webm|m4v|ogg)$/i.test(String(name || ''));
            const canCarrusel = isImageName(info.rutaFisica) || isImageName(info.nombreOriginal) || isImageName(info.nombre);
            destChk.disabled = !canCarrusel;
            if (!canCarrusel) destChk.checked = false;
            const canComm = isImageName(info.rutaFisica) || isImageName(info.nombreOriginal) || isImageName(info.nombre) || isVideoName(info.rutaFisica) || isVideoName(info.nombreOriginal) || isVideoName(info.nombre);
            if (commChk) {
              commChk.disabled = !canComm;
              commChk.checked = !!info.comunicado && canComm;
              if (!canComm) commChk.checked = false;
            }
        }
        const tipoSel = document.getElementById('editTipo');
        const estSel = document.getElementById('editEstado');
        const secSel = document.getElementById('editCarpeta');
        const body = document.querySelector('#formEditarDocumento .modal-body');
        if (tipoSel) tipoSel.innerHTML = '<option value="" selected>Seleccione...</option>';
        if (estSel) estSel.innerHTML = '<option value="" selected>Seleccione...</option>';
        if (secSel) secSel.innerHTML = '<option value="" selected>Sin carpeta</option>';
        
        const rolesCont = document.getElementById('editRolesContainer');
        if(rolesCont) rolesCont.innerHTML = '<div class="text-muted small text-center">Cargando roles...</div>';

        bs.show();
        cargarCatalogos().then(j => {
            if (!j.success || !j.data) return;
            const { tipos = [], estados = [], carpetas = [], roles = [] } = j.data;
            const fill = (selectEl, items, idKey, labelKey) => {
                if (!selectEl) return;
                selectEl.innerHTML = '<option value="" selected>Seleccione...</option>' + items.map(it => `<option value="${it[idKey]}">${it[labelKey]}</option>`).join('');
            };
            fill(tipoSel, tipos, 'id_tipo', 'nombre');
            fill(estSel, estados, 'id_estado', 'nombre');
            if (secSel) {
                secSel.innerHTML = '<option value="" selected>Sin carpeta</option>' + window.buildFolderOptions(carpetas);
                const sid = parseInt(info.idCarpeta || 0);
                if (sid > 0) secSel.value = String(sid);
            }
            matchSelectByLabel(tipoSel, info.tipoNombre);
            matchSelectByLabel(estSel, info.estadoNombre);
            
            // Render roles initially unchecked
            renderRolesCheckboxes(rolesCont, roles, []);

            const esPubChk = document.getElementById('editEsPublico');
            const toggleRoles = () => {
                 const isPublic = esPubChk && esPubChk.checked;
                 const inputs = rolesCont ? rolesCont.querySelectorAll('input') : [];
                 inputs.forEach(inp => {
                     inp.disabled = isPublic;
                     if(isPublic) inp.checked = false;
                 });
                 if(rolesCont) rolesCont.style.opacity = isPublic ? '0.5' : '1';
            };

            if (esPubChk) {
                esPubChk.checked = !!info.esPublico;
                esPubChk.onchange = toggleRoles;
                toggleRoles();
            }

            if (info && info.id) {
                const fdAcl = new FormData();
                fdAcl.append('accion', 'obtener_acl');
                fdAcl.append('id_documento', String(info.id));
                standardFetch(url, { method: 'POST', body: fdAcl }).then(jAcl => {
                    if (!jAcl || !jAcl.success || !jAcl.data) return;
                    if (esPubChk) {
                        // Si hay acl_disponible, usarlo, sino usar info.esPublico
                        if(jAcl.data.acl_disponible){
                            const isPublic = parseInt(jAcl.data.es_publico || 0) === 1;
                            esPubChk.checked = isPublic;
                        }
                        toggleRoles();
                    }
                    const rids = Array.isArray(jAcl.data.roles) ? jAcl.data.roles.map(x => parseInt(x)) : [];
                    if (rolesCont && !(esPubChk && esPubChk.checked)) {
                         // Re-render with checked
                         renderRolesCheckboxes(rolesCont, roles, rids);
                    }
                }).catch(()=>{});
            }
        document.getElementById('editDescripcion').value = info.descripcion || '';
        document.getElementById('editDescripcion').focus();
        const chkDl = document.getElementById('editPermitirDescarga');
        if (chkDl) { chkDl.checked = (info && Object.prototype.hasOwnProperty.call(info,'permitirDescarga')) ? !!info.permitirDescarga : true; }
        }).catch(()=>{});
    };

    const formEditar = document.getElementById('formEditarDocumento');
    if (formEditar) {
        formEditar.addEventListener('submit', function(e){
            e.preventDefault();
            const btn = formEditar.querySelector('button[type="submit"]');
            const originalText = btn ? btn.innerHTML : '';
            const esPubChk = document.getElementById('editEsPublico');
            const rolesCont = document.getElementById('editRolesContainer');
            const isPublic = esPubChk ? !!esPubChk.checked : false;
            const hasRole = rolesCont ? (rolesCont.querySelectorAll('input:checked').length > 0) : true;
            if (!isPublic && !hasRole) {
                ModalHandler.error('Selecciona al menos un rol o marca el documento como público');
                return;
            }
            const fd = new FormData(formEditar);
            (function(){ 
                const chk = document.getElementById('editPermitirDescarga'); 
                const allow = chk ? !!chk.checked : true; 
                try { fd.set('permisos', JSON.stringify({ descarga: allow ? 1 : 0 })); } catch(_){ fd.set('permisos','{"descarga":1}'); } 
            })();
            fd.append('accion','actualizar');
            if(btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Guardando...'; }
            standardFetch(url, { method:'POST', body: fd }).then(j => {
                if (j && j.success) {
                    const modalEl = document.getElementById('modalEditarDocumento');
                    const inst = bootstrap.Modal.getInstance(modalEl);
                    if (inst) inst.hide();
                    listarDocumentos();
                    ModalHandler.success('Documento actualizado');
                } else {
                    ModalHandler.error((j && j.message) || 'No se pudo actualizar');
                }
            }).catch(()=> ModalHandler.error('Error al actualizar documento')).finally(() => {
                if(btn) { btn.disabled = false; btn.innerHTML = originalText; }
            });
        });
    }

    const formNuevo = document.getElementById('formNuevoDocumento');
    if (formNuevo) {
        formNuevo.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Reset custom validation states
            const alertEl = document.getElementById('newDocAlert');
            const rolesFeedback = document.getElementById('newRolesFeedback');
            const rolesCont = document.getElementById('newRolesContainer');
            
            if(alertEl) alertEl.classList.add('d-none');
            if(rolesFeedback) rolesFeedback.classList.add('d-none');
            if(rolesCont) rolesCont.classList.remove('border-danger');

            // Standard HTML5/Bootstrap Validation
            if (!formNuevo.checkValidity()) {
                e.stopPropagation();
                formNuevo.classList.add('was-validated');
                return;
            }

            // Custom Validation: Roles vs Public
            const esPubChk = document.getElementById('newEsPublico');
            const isPublic = esPubChk ? !!esPubChk.checked : false;
            const hasRole = rolesCont ? (rolesCont.querySelectorAll('input:checked').length > 0) : true;
            
            if (!isPublic && !hasRole) {
                if(rolesFeedback) rolesFeedback.classList.remove('d-none');
                if(rolesCont) rolesCont.classList.add('border-danger');
                return;
            }

            formNuevo.classList.add('was-validated');

            const fd = new FormData(formNuevo);
            (function(){ 
                const chk = document.getElementById('newPermitirDescarga'); 
                const allow = chk ? !!chk.checked : true; 
                try { fd.set('permisos', JSON.stringify({ descarga: allow ? 1 : 0 })); } catch(_){ fd.set('permisos','{"descarga":1}'); } 
            })();
            fd.append('accion','crear');
            
            // Disable button
            const btn = formNuevo.querySelector('button[type="submit"]');
            const originalText = btn ? btn.innerHTML : '';
            if(btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Guardando...'; }

            standardFetch(url, {
                method: 'POST',
                body: fd
            }).then(j => {
                if (j && j.success) {
                    const modalEl = document.getElementById('modalNuevoDocumento');
                    const inst = bootstrap.Modal.getInstance(modalEl);
                    if (inst) inst.hide();
                    listarDocumentos();
                    ModalHandler.success('Documento creado correctamente');
                } else {
                    const msg = (j && j.message) || 'No se pudo crear el documento';
                    if(alertEl) {
                        alertEl.textContent = msg;
                        alertEl.classList.remove('d-none');
                    } else {
                        ModalHandler.error(msg);
                    }
                }
            }).catch(() => {
                const msg = 'Error de conexión o servidor';
                 if(alertEl) {
                        alertEl.textContent = msg;
                        alertEl.classList.remove('d-none');
                 } else {
                        ModalHandler.error(msg);
                 }
            }).finally(() => {
                if(btn) { btn.disabled = false; btn.innerHTML = originalText; }
            });
        });
    }
    // Preview modal
    function abrirPreview(src){
        const modalEl = document.getElementById('previewDocModal');
        const embedEl = document.getElementById('previewDocEmbed');
        const fallbackEl = document.getElementById('previewDocFallback');
        const fallbackBtn = document.getElementById('previewDocFallbackBtn');
        const fallbackMsg = document.getElementById('previewDocFallbackMsg');

        // Clean params for check
        const cleanSrc = src.split('?')[0].toLowerCase();
        // Check for Office files
        const isOffice = /\.(doc|docx|xls|xlsx|ppt|pptx)$/.test(cleanSrc);

        if (isOffice) {
            // Verificar si estamos en localhost o IP privada
            const isLocalhost = window.location.hostname === 'localhost' || 
                              window.location.hostname === '127.0.0.1' || 
                              window.location.hostname.startsWith('192.168.') || 
                              window.location.hostname.startsWith('10.');
            
            if (isLocalhost) {
                // En entorno local, mostramos mensaje de que Office Viewer requiere acceso público
                if(embedEl) embedEl.classList.add('d-none');
                if(fallbackEl) {
                    fallbackEl.classList.remove('d-none');
                    
                    if(fallbackBtn) {
                        const newBtn = fallbackBtn.cloneNode(true);
                        fallbackBtn.parentNode.replaceChild(newBtn, fallbackBtn);
                        newBtn.onclick = () => window.open(src, '_blank');
                    }
                    
                    if(fallbackMsg) {
                        fallbackMsg.innerHTML = `
                            La vista previa online de Microsoft requiere que el sitio sea público.<br>
                            Como estás en una red local (${window.location.hostname}), no se puede usar el visor externo.<br>
                            <small class="text-muted">El archivo se descargará o abrirá según la configuración de tu equipo.</small>
                        `;
                    }
                }
            } else {
                // En producción/público, intentamos usar el visor de Office
                const officeViewerUrl = `https://view.officeapps.live.com/op/embed.aspx?src=${encodeURIComponent(src)}`;
                if(embedEl) {
                    embedEl.classList.remove('d-none');
                    embedEl.src = officeViewerUrl;
                }
                if(fallbackEl) fallbackEl.classList.add('d-none');
            }
        } else {
            // Show Embed standard
            if(fallbackEl) fallbackEl.classList.add('d-none');
            if(embedEl) {
                embedEl.classList.remove('d-none');
                embedEl.src = src; 
            }
        }

        const bs = bootstrap.Modal.getOrCreateInstance(modalEl);
        bs.show();
    }
    function registrarPreview(id){
        if (!id || !Number.isInteger(id)) return Promise.resolve();
        const fd = new URLSearchParams({ accion:'registrar_preview', id_documento:String(id) });
        return standardFetch(url, { method:'POST', body: fd }).catch(()=>{});
    }

    window.abrirPreviewVideo = function(src){
        console.log('Intentando abrir modal de video con src:', src);
        const modalEl = document.getElementById('videoModal');
        if (!modalEl) { console.error('Modal videoModal no encontrado'); return; }
        
        const iframe = document.getElementById('videoIframe');
        const videoTag = document.getElementById('videoPlayer');
        const videoWrapper = document.getElementById('videoPlayerWrapper');
        
        // Limpiar estados
        if(iframe) { iframe.style.display = 'none'; iframe.src = ''; }
        if(videoWrapper) videoWrapper.style.display = 'none';
        if(videoTag) { videoTag.pause(); videoTag.src = ''; }
        
        // Regex para video
        const isVideo = (p) => /\.(mp4|mov|m4v|webm|ogg)(\?.*)?$/i.test(String(p||''));
        
        if (isVideo(src) || src.startsWith('local:')) {
             const videoSrc = src.replace(/^local:/,'');
             if(videoWrapper && videoTag) {
                 videoWrapper.style.display = 'flex';
                 videoTag.src = videoSrc;
                 videoTag.load();
                 modalEl.addEventListener('hidden.bs.modal', function () {
                    videoTag.pause();
                    videoTag.src = "";
                 }, { once:true });
             }
        } else {
             if(iframe) {
                 iframe.style.display = 'block';
                 iframe.src = src;
             }
        }
        
        const bs = bootstrap.Modal.getOrCreateInstance(modalEl);
        bs.show();
    };
})();
</script>
<div class="modal fade" id="modalEditarDocumento" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalEditarDocumentoLabel">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalEditarDocumentoLabel"><i class="bi bi-pencil-square me-2"></i>Editar documento</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="formEditarDocumento">
        <div class="modal-body py-2">
          <input type="hidden" name="id_documento" id="editIdDoc" />
          
          <div class="row">
              <!-- Columna Izquierda -->
              <div class="col-lg-8 border-end">
                  <div class="row g-2 mb-2">
                      <div class="col-md-8">
                        <label class="form-label small mb-1">Nombre</label>
                        <input type="text" class="form-control form-control-sm" name="nombre_original" id="editNombreOriginal" required minlength="2" />
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small mb-1">Versión</label>
                        <input type="text" class="form-control form-control-sm" name="version" id="editVersion" />
                      </div>
                  </div>

                  <div class="mb-2">
                    <label class="form-label small mb-1">Nombre Visual (Portal)</label>
                    <input type="text" class="form-control form-control-sm" name="nombre_portal" id="editNombrePortal" placeholder="Nombre corto" />
                    <div class="form-text" style="font-size: 0.75rem; margin-top: 2px;">Si vacío, usa nombre original.</div>
                  </div>

                  <div class="row g-2 mb-2">
                    <div class="col-md-6">
                      <label class="form-label small mb-1">Tipo</label>
                      <select class="form-select form-select-sm" name="id_tipo" id="editTipo" required>
                        <option value="" selected>Seleccione...</option>
                      </select>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label small mb-1">Estado</label>
                      <select class="form-select form-select-sm" name="id_estado" id="editEstado" required>
                        <option value="" selected>Seleccione...</option>
                      </select>
                    </div>
                  </div>
                   <div class="row g-2 mb-2">
                     <div class="col-md-8">
                        <label class="form-label small mb-1">Fecha de vigencia</label>
                        <input type="datetime-local" class="form-control form-control-sm" name="fecha_vigencia" id="editFechaVigencia" />
                     </div>
                  </div>

                  <div class="row g-2 mb-2">
                      <div class="col-md-8">
                          <label class="form-label small mb-1">Carpeta de archivo</label>
                          <div class="input-group input-group-sm">
                              <span class="input-group-text"><i class="bi bi-folder2-open"></i></span>
                              <select class="form-select" name="id_carpeta" id="editCarpeta">
                                <option value="" selected>Sin carpeta</option>
                              </select>
                              <button class="btn btn-outline-primary" type="button" onclick="abrirGestionCarpetas()" title="Gestionar Carpetas">
                                  <i class="bi bi-plus-circle me-1"></i>
                              </button>
                          </div>
                      </div>
                      <div class="col-md-4 d-flex align-items-end">
                          <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="destacado" id="editDestacado" value="1" <?php echo $isAdmin ? '' : 'disabled'; ?>>
                            <label class="form-check-label small" for="editDestacado">Carrusel</label>
                          </div>
                      </div>
                  </div>
                  <div class="row g-2 mb-2">
                      <div class="col-md-8"></div>
                      <div class="col-md-4 d-flex align-items-end">
                          <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="comunicado" id="editComunicado" value="1" <?php echo $isAdmin ? '' : 'disabled'; ?>>
                            <label class="form-check-label small" for="editComunicado">Comunicados</label>
                          </div>
                      </div>
                  </div>

                  <div class="mb-2">
                    <label class="form-label small mb-1">Descripción</label>
                    <textarea class="form-control form-control-sm" name="descripcion" id="editDescripcion" rows="2"></textarea>
                  </div>
              </div>
              
              <!-- Columna Derecha -->
              <div class="col-lg-4">
                          <div class="card bg-light border-0 h-100">
                              <div class="card-body p-2 d-flex flex-column">
                                  <div class="d-flex align-items-center justify-content-between mb-2">
                                    <label class="form-label small mb-0 fw-bold">Visibilidad</label>
                                    <div class="form-check form-switch m-0">
                                      <input class="form-check-input" type="checkbox" name="es_publico" id="editEsPublico" value="1">
                                      <label class="form-check-label small" for="editEsPublico">Público (Todos)</label>
                                    </div>
                                  </div>
                                  <label class="form-label small mb-1 text-muted">Roles con acceso:</label>
                                  <div id="editRolesContainer" class="border rounded bg-white p-2 flex-grow-1" style="overflow-y: auto; min-height: 200px;">
                                      <div class="text-muted small text-center">Cargando roles...</div>
                                  </div>
                                  <div class="form-check mt-2">
                                      <input class="form-check-input" type="checkbox" id="editPermitirDescarga">
                                      <label class="form-check-label small" for="editPermitirDescarga">Permitir descarga</label>
                                  </div>
                              </div>
                          </div>
                      </div>
                  </div>
                </div>
        <div class="modal-footer py-1">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
        </div>
      </form>
    </div>
  </div>
</div>
<div class="modal fade" id="previewDocModal" tabindex="-1" aria-labelledby="previewDocModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="previewDocModalLabel"><i class="bi bi-eye me-2"></i>Vista previa</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" style="height:75vh">
        <embed id="previewDocEmbed" src="" type="application/pdf" width="100%" height="100%" />
        <div id="previewDocFallback" class="d-none h-100 d-flex flex-column align-items-center justify-content-center">
            <i class="bi bi-file-earmark-x display-1 text-muted mb-3"></i>
            <h4 class="mb-2">Vista previa no disponible</h4>
            <p class="text-muted mb-4" id="previewDocFallbackMsg">Este archivo no se puede visualizar directamente en el navegador.</p>
            <button id="previewDocFallbackBtn" class="btn btn-primary btn-lg rounded-pill px-5">
                <i class="bi bi-download me-2"></i> Descargar Archivo
            </button>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="bi bi-x-circle me-1"></i>Cerrar</button>
      </div>
    </div>
  </div>
</div>
<div class="modal fade" id="videoModal" tabindex="-1" aria-labelledby="videoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
      <div class="modal-content bg-dark text-white border-0 shadow-lg rounded-4 overflow-hidden">
        <div class="modal-header border-0 position-absolute top-0 end-0" style="z-index:10;">
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-0 d-flex align-items-center justify-content-center" style="height: 70vh; background: black;">
            <!-- Iframe para YouTube/Vimeo -->
            <iframe id="videoIframe" style="width:100%; height:100%; border:none; display:none;" allowfullscreen></iframe>
            <!-- Video tag para archivos locales -->
            <div id="videoPlayerWrapper" style="width:100%; height:100%; display:none; align-items:center; justify-content:center;">
                <video id="videoPlayer" controls autoplay style="max-width: 100%; max-height: 100%; width: auto; height: auto;">
                    Tu navegador no soporta la reproducción de video.
                </video>
            </div>
        </div>
      </div>
    </div>
</div>
