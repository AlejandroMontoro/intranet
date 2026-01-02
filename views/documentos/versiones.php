<?php
require_once __DIR__ . '/../../config/config.php';
checkMaintenanceMode();
if (!isAuthenticated()) { redirect('views/auth/login.php'); exit(); }
$systemConfig = getSystemConfig();
?>
<!-- Vista Versiones ajustada al estilo del sistema -->

<div class="container-fluid py-3">
  <div class="d-flex align-items-center mb-2">
    <h2 class="mb-0 me-2"><i class="bi bi-clock-history"></i> <?php echo getMsg('views.documentos.versiones.titulo','Versiones'); ?></h2>
    <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalVersiones" title="¿Qué puedes hacer aquí?">
      <i class="bi bi-info-circle fs-5"></i>
    </button>
  </div>
  <p class="text-muted"><?php echo getMsg('views.documentos.versiones.descripcion','Administra versiones, vistas y descargas.'); ?></p>
  <style>
    #listaDocumentos .doc-name { color: #6c757d; font-size: .9rem; }
    #listaDocumentos .doc-date { color: #6c757d; font-variant-numeric: tabular-nums; font-size: .75rem; }
    .list-group-item.active .doc-name { color: #fff !important; }
    .list-group-item.active .doc-date { color: rgba(255,255,255,.85) !important; }
    .list-group-item.active .badge { background-color: rgba(255,255,255,.15); border-color: rgba(255,255,255,.25); color: #fff; }
    #listaDocumentos .badge { font-weight: 500; font-size: .72rem; padding: .125rem .4rem; }
    #listaDocumentos .list-group-item { padding: .5rem .5rem; }
    #listaDocumentos { max-height: 60vh; overflow-y: auto; overflow-x: hidden; }
    #tablaVersiones { max-height: 60vh; overflow-y: auto; overflow-x: hidden; }
  </style>
  <div class="row g-3">
    <!-- SIDEBAR DOCUMENTOS -->
    <div class="col-12 col-md-4 col-lg-3">
      <div class="card h-100">
        <div class="card-header d-flex align-items-center justify-content-between">
          <h6 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i><?php echo getMsg('views.documentos.versiones.panel.documentos','Documentos'); ?></h6>
          <div class="d-flex align-items-center gap-2">
            <span id="docCountBadge" class="badge bg-light text-secondary border" title="Documentos visibles">0</span>
            <button class="btn btn-outline-secondary btn-sm" id="btnRefreshDocs" title="Refrescar lista"><i class="bi bi-arrow-clockwise"></i></button>
          </div>
        </div>
        <div class="card-body">
          <input type="search" id="searchDocInput" class="form-control form-control-sm mb-2" placeholder="<?php echo getMsg('generales.buscar','Buscar...'); ?>">
          <div id="listaDocumentos" class="list-group list-group-flush" aria-live="polite"></div>
        </div>
      </div>
    </div>

    <!-- CONTENIDO PRINCIPAL -->
    <div class="col-12 col-md-8 col-lg-9 d-flex flex-column">

      <!-- CABECERA DEL DOCUMENTO -->
      <div class="card mb-3">
        <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-start gap-2">
          <div class="w-100">
            <h4 id="docTitulo" class="mb-1 text-truncate"><?php echo getMsg('views.documentos.versiones.msg.sinDocumento','Sin documento seleccionado'); ?></h4>
            <div id="docMeta" class="text-muted small"><?php echo getMsg('views.documentos.versiones.msg.seleccionaDoc','Selecciona un documento en la lista para ver detalles, versiones y acciones.'); ?></div>
            <div id="docChips" class="mt-2"></div>
          </div>

          <div class="d-flex gap-2 align-items-center mt-2 mt-md-0">
            <button class="btn btn-outline-secondary btn-sm" id="btnDownloadAll" disabled data-bs-toggle="tooltip" title="Descargar última versión"><i class="bi bi-download me-1"></i><?php echo getMsg('generales.accionDescargar','Descargar'); ?></button>
          </div>
        </div>
      </div>

      <!-- VERSIONES Y FORM -->
      <div class="row g-3">
        <div class="col-12">
            <div class="card mb-0">
            <div class="card-header">
              <h6 class="mb-0"><?php echo getMsg('views.documentos.versiones.panel.historial','Historial de versiones'); ?></h6>
            </div>
            <div class="card-body">
              <div id="tablaVersiones" class="mb-3">
                  <div class="text-center py-4 text-muted">
                      <i class="bi bi-arrow-left-circle fs-3 d-block mb-2"></i>
                      <?php echo getMsg('views.documentos.versiones.msg.seleccionaParaHistorial','Seleccione un documento para ver su historial'); ?>
                  </div>
              </div>

              <div class="border rounded p-3 bg-light" id="panelNuevaVersion" style="display:none;">
                <form id="formNuevaVersion" class="row g-2" enctype="multipart/form-data">
                  <input type="hidden" name="id_documento" id="idDocSeleccionado" />
                  <div class="col-12 col-md-4">
                    <label class="form-label form-label-sm">Versión <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm" name="version" id="versionInput" placeholder="ej. 1.1" required>
                  </div>
                  <div class="col-12 col-md-5">
                    <label class="form-label form-label-sm">Archivo <span class="text-danger">*</span></label>
                    <input type="file" class="form-control form-control-sm" name="archivo" id="archivoInput"
                      accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg" required>
                    <div class="form-text small-muted">Tipos: PDF, Word, Excel, PowerPoint, PNG, JPG. Máx 20 MB.</div>
                  </div>
                  <div class="col-12 col-md-3">
                    <label class="form-label form-label-sm">Tamaño / Acciones</label>
                    <div class="d-flex gap-2">
                      <button type="button" class="btn btn-secondary btn-sm w-100" id="btnResetForm"><?php echo getMsg('generales.accionLimpiar','Limpiar'); ?></button>
                      <button type="submit" class="btn btn-primary btn-sm w-100" id="btnRegistrarVersion" disabled><?php echo getMsg('generales.accionRegistrar','Registrar'); ?></button>
                    </div>
                  </div>

                </form>
              </div>

            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- Modal: Ayuda -->
<div class="modal fade" id="infoModalVersiones" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="infoModalVersionesLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-info text-white">
        <h5 class="modal-title" id="infoModalVersionesLabel"><i class="bi bi-info-circle me-2"></i><?php echo getMsg('common.ayudaQuePuedesHacerAqui','¿Qué puedes hacer aquí?'); ?></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <ul class="list-unstyled mb-0">
          <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?php echo getMsg('views.documentos.versiones.help.item1', 'Buscar y seleccionar un documento desde el listado lateral'); ?></li>
          <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?php echo getMsg('views.documentos.versiones.help.item2', 'Ver el historial de versiones y realizar acciones'); ?></li>
          <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?php echo getMsg('views.documentos.versiones.help.item3', 'Registrar una nueva versión con archivo y número de versión'); ?></li>
        </ul>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="bi bi-x-circle me-1"></i><?php echo getMsg('common.cerrar','Cerrar'); ?></button>
      </div>
    </div>
  </div>
  </div>

<!-- Modal: Preview -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-eye me-2"></i><?php echo getMsg('views.documentos.versiones.modal.preview', 'Vista previa'); ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-0" style="height:75vh;">
        <!-- Standard Embed/Iframe -->
        <div id="previewEmbedContainer" class="w-100 h-100">
            <iframe id="previewEmbed" class="w-100 h-100 border-0" allowfullscreen></iframe>
        </div>

        <!-- Fallback Office Local -->
        <div id="previewFallback" class="w-100 h-100 d-none d-flex flex-column align-items-center justify-content-center text-center bg-light p-4">
            <i class="bi bi-file-earmark-text display-1 text-secondary mb-3 opacity-50"></i>
            <h4 class="fw-bold text-dark mb-2"><?php echo getMsg('views.documentos.versiones.modal.preview_unavailable', 'Vista previa no disponible'); ?></h4>
            <p class="text-muted mb-4" id="previewFallbackMsg">
                <?php echo getMsg('views.documentos.versiones.msg.fallback_office_local_static', 'La vista previa online de Microsoft requiere que el sitio sea público.<br>Como estás en una red local, no se puede usar el visor externo.'); ?>
            </p>
            <button id="previewFallbackBtn" class="btn btn-primary px-4 py-2 rounded-pill shadow-sm">
                <i class="bi bi-download me-2"></i><?php echo getMsg('views.documentos.versiones.btn.descargar_abrir', 'Descargar / Abrir'); ?>
            </button>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><?php echo getMsg('common.cerrar','Cerrar'); ?></button>
      </div>
    </div>
  </div>
</div>

<!-- Modal: Confirm -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-body text-center">
        <p id="confirmMsg" class="mb-3"></p>
        <div class="d-flex justify-content-center gap-2">
          <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><?php echo getMsg('generales.accionCancelar','Cancelar'); ?></button>
          <button class="btn btn-danger btn-sm" id="confirmOk"><?php echo getMsg('generales.accionConfirmar','Confirmar'); ?></button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const BASE = (window.BASE_URL || '<?php echo BASE_URL; ?>');
  const API = BASE + 'controllers/DocumentosController.php';
  const I18N = {
      label_documento: '<?php echo getMsg('views.documentos.versiones.label.documento', 'Documento'); ?>',
      label_tipo: '<?php echo getMsg('views.documentos.versiones.label.tipo', 'Tipo'); ?>',
      label_vigencia: '<?php echo getMsg('views.documentos.versiones.label.vigencia', 'Vigencia'); ?>',
      label_alta: '<?php echo getMsg('views.documentos.versiones.label.alta', 'Alta'); ?>',
      error_vacio: '<?php echo getMsg('views.documentos.versiones.error.cargar_vacio', 'No se pudo cargar versiones (respuesta vacía)'); ?>',
      error_cargar: '<?php echo getMsg('views.documentos.versiones.error.cargar_generic', 'No se pudo cargar'); ?>',
      descargar: '<?php echo getMsg('generales.accionDescargar', 'Descargar'); ?>',
      preview: '<?php echo getMsg('views.documentos.versiones.btn.preview', 'Vista previa'); ?>'
  };
  const MAX_FILE_SIZE = 20 * 1024 * 1024; // 20MB
  const ALLOWED_MIMES = [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'image/png',
    'image/jpeg'
  ];

  // DOM
  const listaDocumentos = document.getElementById('listaDocumentos');
  const searchDocInput = document.getElementById('searchDocInput');
  const btnRefreshDocs = document.getElementById('btnRefreshDocs');
  const docCountBadge = document.getElementById('docCountBadge');
  const docTitulo = document.getElementById('docTitulo');
  const docMeta = document.getElementById('docMeta');
  const docChips = document.getElementById('docChips');
  const panelNueva = document.getElementById('panelNuevaVersion');
  const formNueva = document.getElementById('formNuevaVersion');
  const idHidden = document.getElementById('idDocSeleccionado');
  const versionInput = document.getElementById('versionInput');
  const archivoInput = document.getElementById('archivoInput');
  const btnRegistrar = document.getElementById('btnRegistrarVersion');
  const btnResetForm = document.getElementById('btnResetForm');
  const tablaVersiones = document.getElementById('tablaVersiones');
  const btnDownloadAll = document.getElementById('btnDownloadAll');

  let documentosCache = [];
  let seleccionado = null;

  // Utility: fetch wrapper fallback (expects JSON)
  function safeFetch(url, opts){
    if (typeof standardFetch === 'function') return standardFetch(url, opts);
    return fetch(url, opts).then(r => r.json());
  }

  // Load documents list
  function cargarDocs(q = ''){
    return safeFetch(API, {
      method: 'POST',
      body: new URLSearchParams({ accion: 'listar', q })
    }).then(res => {
      if (!res) {
        if (listaDocumentos) listaDocumentos.innerHTML = '<div class="text-danger small p-2"><?php echo getMsg('views.documentos.versiones.error.vacia','Error de respuesta vacía.'); ?></div>';
        return;
      }
      if (res.success) {
        const raw = (res.data && Array.isArray(res.data.docs)) ? res.data.docs : (Array.isArray(res.data) ? res.data : []);
        documentosCache = Array.isArray(raw) ? raw : [];
        renderListaDocuments(documentosCache);
      } else {
        console.error('Error listar documentos', res);
        if (listaDocumentos) listaDocumentos.innerHTML = '<div class="text-danger small p-2">Error: ' + escapeHtml(res.message||'<?php echo getMsg('views.documentos.versiones.error.cargar','Error al cargar'); ?>') + '</div>';
      }
      return documentosCache;
    }).catch(err => {
      console.error('Fetch error', err);
      if (listaDocumentos) listaDocumentos.innerHTML = '<div class="text-danger small p-2"><?php echo getMsg('generales.errorConexion','Error de conexión.'); ?></div>';
    });
  }

  // Render sidebar items
  function renderListaDocuments(items){
    const frag = document.createDocumentFragment();
    listaDocumentos.innerHTML = '';
    if (!items || items.length === 0) {
      listaDocumentos.innerHTML = '<div class="text-muted small"><?php echo getMsg('views.documentos.versiones.msg.noDocumentos','No hay documentos'); ?></div>';
      if (docCountBadge) { docCountBadge.textContent = '0'; }
      return;
    }
    // simple sort by id desc
    items.sort((a,b)=> (b.id_documento||0) - (a.id_documento||0));
    items.forEach(d => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center';
      btn.dataset.id = d.id_documento;
      btn.innerHTML = `
        <div>
          <div class="fw-semibold doc-name text-truncate" style="max-width:260px">${escapeHtml(d.nombre_portal||d.nombre_original||'')}</div>
          <div class="doc-date small mt-1">${escapeHtml(d.fecha_alta || '')}</div>
          <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-light text-secondary border">${escapeHtml(d.tipo || '')}</span>
            <span class="badge bg-light text-secondary border">v${escapeHtml(d.version || '-')}</span>
          </div>
        </div>
      `;
      btn.addEventListener('click', () => seleccionarDocumento(d.id_documento));
      frag.appendChild(btn);
    });
    listaDocumentos.appendChild(frag);
    if (docCountBadge) { docCountBadge.textContent = String(items.length); }
    // try preselect from query/hash
    const preId = getPreselectId();
    if (preId) seleccionarDocumento(preId);
  }

  // Select document
  function seleccionarDocumento(id){
    const doc = documentosCache.find(x => Number(x.id_documento) === Number(id));
    if (!doc) return;
    seleccionado = doc;
    // UI updates
    const displayName = doc.nombre_portal || doc.nombre_original || I18N.label_documento;
    const secondaryName = doc.nombre_portal ? doc.nombre_original : '';
    
    docTitulo.innerHTML = `<span>${escapeHtml(displayName)}</span>
                           ${secondaryName ? `<small class="d-block text-muted h6 mt-1 mb-0">${escapeHtml(secondaryName)}</small>` : ''}`;
                           
    docMeta.innerHTML = `<span class="me-2"><strong>${I18N.label_tipo}:</strong> ${escapeHtml(doc.tipo||'-')}</span>
                         <span class="me-2"><strong>${I18N.label_vigencia}:</strong> ${doc.fecha_vigencia ? escapeHtml(doc.fecha_vigencia) : '—'}</span>
                         <span><strong>${I18N.label_alta}:</strong> ${escapeHtml(doc.fecha_alta||'—')}</span>`;
    // chips
    docChips.innerHTML = '';
    const chip = document.createElement('span'); chip.className='badge bg-light text-secondary border me-1'; chip.textContent = `ID ${doc.id_documento}`; docChips.appendChild(chip);
    // enable controls
    panelNueva.style.display = '';
    idHidden.value = String(doc.id_documento);
    btnDownloadAll.disabled = false;
    // highlight active in sidebar
    document.querySelectorAll('#listaDocumentos .list-group-item').forEach(it => it.classList.toggle('active', Number(it.dataset.id)===Number(id)));
    // load versions
    cargarVersiones(id);
    validarForm();
  }

  // Load versions for document
  function cargarVersiones(id){
    const fd = new FormData();
    fd.append('accion','listar_versiones');
    fd.append('id_documento', String(id));
    
    // Show loading
    tablaVersiones.innerHTML = `
      <div class="text-center py-4">
          <div class="spinner-border text-primary" role="status">
              <span class="visually-hidden">Cargando...</span>
          </div>
          <p class="mt-2 text-muted"><?php echo getMsg('views.documentos.versiones.msg.cargandoHistorial','Cargando historial...'); ?></p>
      </div>`;

    return safeFetch(API, { method:'POST', body: fd })
      .then(res => {
        if (!res) {
            tablaVersiones.innerHTML = '<div class="text-muted small">' + I18N.error_vacio + '</div>';
            return;
        }
        if (res.success) {
            const list = (res.data && Array.isArray(res.data.versiones)) ? res.data.versiones : ((Array.isArray(res.data)) ? res.data : []);
            return renderVersiones(list);
        } else {
            tablaVersiones.innerHTML = '<div class="text-danger small">Error: ' + escapeHtml(res.message||I18N.error_cargar) + '</div>';
        }
      }).catch(err => {
        console.error(err);
        tablaVersiones.innerHTML = '<div class="text-danger small"><?php echo getMsg('generales.errorConexion','Error de conexión al cargar versiones'); ?></div>';
      });
  }

  // Render versions table
  function renderVersiones(list){
    if (!Array.isArray(list) || list.length===0) {
      tablaVersiones.innerHTML = '<div class="text-muted small"><?php echo getMsg('views.documentos.versiones.msg.noVersiones','No hay versiones registradas para este documento.'); ?></div>';
      return;
    }
    let html = `<div class="table-responsive"><table class="table table-bordered table-hover table-sm align-middle" id="tablaVersionesTable">
      <thead><tr>
        <th>ID</th><th><?php echo getMsg('views.documentos.versiones.tabla.version','Versión'); ?></th><th><?php echo getMsg('views.documentos.versiones.tabla.archivo','Archivo'); ?></th><th><?php echo getMsg('views.documentos.versiones.tabla.fecha','Fecha'); ?></th><th><?php echo getMsg('views.documentos.versiones.tabla.usuario','Usuario'); ?></th><th class="text-center"><?php echo getMsg('generales.tabla.acciones','Acciones'); ?></th>
      </tr></thead><tbody>`;
    list.forEach(v => {
      const src = v.ruta_fisica ? (BASE + v.ruta_fisica.replace(/^\//,'')) : '';
      html += `<tr>
        <td>${escapeHtml(v.id_version)}</td>
        <td>${escapeHtml(v.version)}</td>
        <td><span class="text-truncate d-inline-block" style="max-width:260px">${escapeHtml(v.ruta_fisica||'')}</span></td>
        <td>${escapeHtml(v.fecha_subida||'')}</td>
        <td>${escapeHtml(v.usuario||'')}</td>
        <td class="text-center">
          <div class="d-flex gap-1 align-items-center justify-content-center text-nowrap" role="group" aria-label="Acciones">
            ${src ? `<i class=\"bi bi-download text-primary cursor-pointer action-icon\" title=\"${I18N.descargar}\" data-bs-toggle=\"tooltip\" data-action=\"descargar\" data-src=\"${src}\"></i>` : ''}
            ${src && src.toLowerCase().endsWith('.pdf') ? `<i class=\"bi bi-eye text-secondary cursor-pointer action-icon\" title=\"${I18N.preview}\" data-bs-toggle=\"tooltip\" data-action=\"preview\" data-src=\"${src}\"></i>` : ''}
          </div>
        </td>
      </tr>`;
    });
    html += `</tbody></table></div>`;
    tablaVersiones.innerHTML = html;

    // init tooltip
    try {
        if (typeof bootstrap !== 'undefined' && tablaVersiones.querySelector('[data-bs-toggle="tooltip"]')) {
            const tEls = tablaVersiones.querySelectorAll('[data-bs-toggle="tooltip"]');
            tEls.forEach(el => new bootstrap.Tooltip(el));
        }
    } catch (_) {}

    // init datatable if exists
    if (typeof window.initDataTable === 'function') {
      window.initDataTable('#tablaVersionesTable', {
        columnDefs: [
          { targets: -1, orderable: false, className: 'text-center text-nowrap' }
        ],
        order: [[0,'desc']],
        autoWidth: false
      });
    }
  }

  // Delegation for table actions
  tablaVersiones.addEventListener('click', function(e){
      const previewIcon = e.target.closest('i[data-action="preview"]');
      if (previewIcon) {
          const src = previewIcon.getAttribute('data-src');
          if (src) abrirPreview(src);
          return;
      }
      const downloadIcon = e.target.closest('i[data-action="descargar"]');
      if (downloadIcon) {
          const src = downloadIcon.getAttribute('data-src');
          if (src) {
              const name = String(src).split('/').pop();
              forceDownload(src, name);
          }
          return;
      }
  });

  // helper: preview
  function abrirPreview(url){
    const modalEl = document.getElementById('previewModal');
    const embedC = document.getElementById('previewEmbedContainer');
    const iframe = document.getElementById('previewEmbed');
    const fallback = document.getElementById('previewFallback');
    const fallbackBtn = document.getElementById('previewFallbackBtn');
    
    // reset
    iframe.src = '';
    embedC.classList.remove('d-none');
    fallback.classList.add('d-none');
    
    // check extension
    const ext = url.split('.').pop().toLowerCase();
    
    // Simple logic: if pdf -> iframe. else if office -> check if online available (local cant use ms viewer)
    // For local env, ms viewer wont work.
    const isLocal = (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1' || window.location.hostname.startsWith('192.168.'));
    
    if (ext === 'pdf' || ['png','jpg','jpeg','gif'].includes(ext)) {
        iframe.src = url;
    } else {
        // office files
        if (isLocal) {
            embedC.classList.add('d-none');
            fallback.classList.remove('d-none');
            fallbackBtn.onclick = () => window.open(url, '_blank');
        } else {
            // try ms viewer
            iframe.src = 'https://view.officeapps.live.com/op/embed.aspx?src=' + encodeURIComponent(url);
        }
    }
    
    const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
    bsModal.show();
  }

  function forceDownload(url, fileName){
    const a = document.createElement('a');
    a.href = url;
    a.download = fileName;
    document.body.appendChild(a);
    a.click();
    a.remove();
  }
  
  function getPreselectId(){
    const p = new URLSearchParams(window.location.search);
    if(p.has('id')) return p.get('id');
    return null;
  }
  
  function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
  }

  // --- FORM HANDLING ---
  function validarForm(){
      const v = versionInput.value.trim();
      const f = archivoInput.files.length > 0;
      const d = idHidden.value;
      btnRegistrar.disabled = !(v && f && d);
  }
  
  versionInput.addEventListener('input', validarForm);
  archivoInput.addEventListener('change', validarForm);
  
  btnResetForm.addEventListener('click', () => {
      formNueva.reset();
      validarForm();
  });
  
  formNueva.addEventListener('submit', function(e){
      e.preventDefault();
      if (!idHidden.value) return;
      
      const file = archivoInput.files[0];
      if (file && file.size > MAX_FILE_SIZE) {
          alert('El archivo es demasiado grande (Máx 20MB).');
          return;
      }
      
      const fd = new FormData(formNueva);
      fd.append('accion', 'nueva_version');
      
      // Spinner in btn
      const originalText = btnRegistrar.innerHTML;
      btnRegistrar.disabled = true;
      btnRegistrar.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Enviando...';
      
      safeFetch(API, { method: 'POST', body: fd })
        .then(res => {
            btnRegistrar.disabled = false;
            btnRegistrar.innerHTML = originalText;
            
            if (res && res.success) {
                // success
                formNueva.reset();
                validarForm();
                cargarVersiones(idHidden.value);
                // tal vez recargar docs para actualizar version badge?
                cargarDocs();
            } else {
                alert('Error: ' + (res.message || 'No se pudo registrar la versión'));
            }
        })
        .catch(err => {
            console.error(err);
            btnRegistrar.disabled = false;
            btnRegistrar.innerHTML = originalText;
            alert('Error de conexión.');
        });
  });

  // --- INIT ---
  cargarDocs();
  
  // Search
  let debounceTimer;
  searchDocInput.addEventListener('input', (e) => {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(() => {
          cargarDocs(e.target.value);
      }, 300);
  });
  
  btnRefreshDocs.addEventListener('click', () => cargarDocs(searchDocInput.value));
  
  btnDownloadAll.addEventListener('click', () => {
      if (seleccionado) {
          // logic to download latest? or open modal? 
          // Assuming standard controller has download action for doc id?
          // Actually, documents usually download latest version.
          // Let's assume we can trigger download via a constructed url or similar.
          // For now, alert or finding latest version link.
          // Better: find latest version in cache or list?
          // Simplest: use the 'listar_versiones' result?
          // We can use a special action 'descargar_ultimo' if exists.
          // Or just find the first row in tablaVersiones?
          // Let's try to find the download link in the table:
          const firstDown = tablaVersiones.querySelector('i[data-action="descargar"]');
          if (firstDown) {
              firstDown.click();
          } else {
              alert('No hay versiones para descargar.');
          }
      }
  });

})();
</script>
