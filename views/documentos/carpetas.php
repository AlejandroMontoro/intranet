<?php
require_once __DIR__ . '/../../config/config.php';
checkMaintenanceMode();
if (!isAuthenticated()) { redirect('views/auth/login.php'); exit(); }
$systemConfig = getSystemConfig();
?>
<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center mb-3">
                <h2 class="mb-0 me-2"><i class="bi bi-grid"></i> <?php echo getMsg('views.documentos.carpetas.titulo','Carpetas de Documento'); ?></h2>
                <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalCarpetas" title="¿Qué puedes hacer aquí?">
                    <i class="bi bi-info-circle fs-5"></i>
                </button>
                <button type="button" class="btn btn-primary ms-2" data-bs-toggle="modal" data-bs-target="#modalCarpeta">
                    <i class="bi bi-plus-circle me-2"></i><?php echo getMsg('views.documentos.carpetas.btnNueva','Nueva carpeta'); ?>
                </button>
            </div>
            <p class="text-muted mb-4"><?php echo getMsg('views.documentos.carpetas.descripcion','Administra las carpetas donde se muestran documentos.'); ?></p>
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><?php echo getMsg('views.documentos.carpetas.listado','Listado'); ?></h5>
                </div>
                <div class="card-body">
                    <div id="tablaCarpetas" class="w-100">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden"><?php echo getMsg('generales.cargando','Cargando...'); ?></span>
                            </div>
                            <p class="mt-2 text-muted"><?php echo getMsg('views.documentos.carpetas.cargando','Cargando carpetas...'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalCarpeta" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalCarpetaLabel">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalCarpetaLabel"><i class="bi bi-plus-circle me-2"></i><?php echo getMsg('views.documentos.carpetas.modal.nueva','Nueva carpeta'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCarpeta">
                <div class="modal-body">
                    <input type="hidden" name="id" id="carpetaId" />
                    <div class="mb-3">
                        <label class="form-label"><?php echo getMsg('generales.form.nombre','Nombre'); ?></label>
                        <input type="text" class="form-control" name="nombre" id="carpetaNombre" required minlength="2" maxlength="100" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo getMsg('views.documentos.carpetas.form.padre','Dentro de'); ?></label>
                        <select class="form-select" name="parent_id" id="carpetaParent">
                            <option value=""><?php echo getMsg('views.documentos.carpetas.form.raiz','(Raíz)'); ?></option>
                        </select>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="carpetaActivo" name="activo" checked>
                        <label class="form-check-label" for="carpetaActivo"><?php echo getMsg('generales.form.activo','Activo'); ?></label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-4 me-2" data-bs-dismiss="modal"><i class="bi bi-x-circle me-1"></i><?php echo getMsg('generales.accionCancelar','Cancelar'); ?></button>
                    <button type="submit" class="btn btn-primary btn-sm px-4"><i class="bi bi-save me-1"></i><?php echo getMsg('generales.accionGuardar','Guardar'); ?></button>
                </div>
            </form>
        </div>
    </div>
    </div>

<div class="modal fade" id="infoModalCarpetas" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="infoModalCarpetasLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="infoModalCarpetasLabel"><i class="bi bi-info-circle me-2"></i><?php echo getMsg('common.ayudaQuePuedesHacerAqui','¿Qué puedes hacer aquí?'); ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <ul class="list-unstyled mb-0">
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?php echo getMsg('views.documentos.carpetas.ayuda.crearEditarEliminar','Crear, editar y eliminar carpetas'); ?></li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?php echo getMsg('views.documentos.carpetas.ayuda.activarDesactivar','Activar o desactivar carpetas'); ?></li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal"><?php echo getMsg('common.entendido','Entendido'); ?></button>
            </div>
        </div>
    </div>
</div>

<script>
(function(){
    const I18N = {
        raiz: '<?php echo getMsg('views.documentos.carpetas.form.raiz','(Raíz)'); ?>',
        activo: '<?php echo getMsg('generales.activo', 'Activo'); ?>',
        desactivado: '<?php echo getMsg('generales.desactivado', 'Desactivado'); ?>',
        error_eliminar: '<?php echo getMsg('generales.error.eliminar', 'No se pudo eliminar'); ?>',
        error_guardar: '<?php echo getMsg('generales.error.guardar', 'No se pudo guardar'); ?>',
        error_cambiar_estatus: '<?php echo getMsg('generales.error.cambiarEstatus', 'Error al cambiar estatus'); ?>',
        error_desconocido: '<?php echo getMsg('generales.error.desconocido', 'Error desconocido'); ?>',
        error_conexion: '<?php echo getMsg('generales.error.conexion', 'Error de conexión'); ?>'
    };

    const url = '<?php echo BASE_URL; ?>controllers/DocumentosCarpetaController.php';
    const cont = document.getElementById('tablaCarpetas');
    const modalEl = document.getElementById('modalCarpeta');
    const form = document.getElementById('formCarpeta');
    const bs = () => bootstrap.Modal.getOrCreateInstance(modalEl);
    let allFolders = [];

    // --- API Functions ---
    const listar = () => standardFetch(url, { method:'POST', body:new URLSearchParams({ accion:'listar' })});
    const obtener = (id) => standardFetch(url, { method:'POST', body:new URLSearchParams({ accion:'obtener', id })});
    const crear = (fd) => standardFetch(url, { method:'POST', body:fd });
    const eliminar = (id) => standardFetch(url, { method:'POST', body:new URLSearchParams({ accion:'eliminar', id })});

    // --- Helpers ---
    const buildFolderOptions = (flatList, parentId = null, level = 0) => {
        let html = '';
        const children = flatList.filter(item => {
            const p = item.parent_id;
            if (parentId === null) return !p || p == 0 || p === '0';
            return p == parentId;
        });

        children.forEach(child => {
            let prefix = '';
            if (level > 0) {
                prefix = '&nbsp;&nbsp;&nbsp;&nbsp;'.repeat(level) + '&#x2514;&#x2500;&nbsp;';
            }
            html += `<option value="${child.id_carpeta}">${prefix}📁 ${child.nombre}</option>`;
            html += buildFolderOptions(flatList, child.id_carpeta, level + 1);
        });
        return html;
    };

    const populateParentOptions = (excludeId = null) => {
        const select = document.getElementById('carpetaParent');
        let folders = allFolders;
        // Simple cycle prevention: don't show self in parent list
        if (excludeId) {
            folders = allFolders.filter(f => f.id_carpeta != excludeId);
        }
        select.innerHTML = `<option value="">${I18N.raiz}</option>` + buildFolderOptions(folders);
    };

    const getFlattenedHierarchy = (flatList, parentId = null, level = 0) => {
        let result = [];
        const children = flatList.filter(item => {
            const p = item.parent_id;
            if (parentId === null) return !p || p == 0 || p === '0';
            return p == parentId;
        });

        // Sort children by name for better display within level
        children.sort((a, b) => (a.nombre || '').localeCompare(b.nombre || ''));

        children.forEach(child => {
            // Add current child with level info
            result.push({ ...child, _level: level });
            // Recursively add grandchildren
            result = result.concat(getFlattenedHierarchy(flatList, child.id_carpeta, level + 1));
        });
        return result;
    };

    const cargarEditar = (id) => {
        obtener(id).then(j => {
            if (!j.success) return;
            document.getElementById('modalCarpetaLabel').textContent = '<?php echo getMsg('views.documentos.carpetas.modal.editar','Editar carpeta'); ?>';
            document.getElementById('carpetaId').value = j.data.id_carpeta;
            document.getElementById('carpetaNombre').value = j.data.nombre;
            populateParentOptions(j.data.id_carpeta);
            document.getElementById('carpetaParent').value = j.data.parent_id || '';
            document.getElementById('carpetaActivo').checked = parseInt(j.data.activo) === 1;
            bs().show();
        });
    };

    const confirmarEliminar = (id) => {
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.confirm(
                '<?php echo getMsg('generales.modal.confirmarEliminacionTitulo','Confirmar eliminación'); ?>',
                '<?php echo getMsg('generales.modal.confirmarEliminacion','¿Deseas eliminar este registro?'); ?><br><small class="text-muted"><?php echo getMsg('generales.modal.accionIrreversible','Esta acción no se puede deshacer.'); ?></small>',
                'warning', 
                function(){ 
                    eliminar(id).then(j=>{ 
                        if(j.success){ 
                            listar().then(r=>{ if(r.success) renderListado(r.data); }); 
                        } else { 
                            if (typeof ModalHandler !== 'undefined') { ModalHandler.error(j.message||I18N.error_eliminar); } 
                            else { alert(j.message||I18N.error_eliminar); } 
                        } 
                        if (typeof ModalHandler !== 'undefined' && typeof ModalHandler.close === 'function') { try { ModalHandler.close(); } catch(_){} } 
                    });
                }
            );
        } else {
            if (window.confirm('<?php echo getMsg('generales.modal.confirmarEliminacion','¿Deseas eliminar este registro?'); ?>')) { 
                eliminar(id).then(j=>{ 
                    if(j.success){ listar().then(r=>{ if(r.success) renderListado(r.data); }); } 
                });
            }
        }
    };

    // --- Render ---
    const renderListado = (datos) => {
        if (!Array.isArray(datos)) datos = [];
        allFolders = datos; // Update global list
        
        const hierarchyData = getFlattenedHierarchy(datos);

        let html = `
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm align-middle" id="tablaCarpetasTable">
                    <thead>
                        <tr>
                            <th><?php echo getMsg('generales.tabla.id','#'); ?></th>
                            <th><?php echo getMsg('generales.tabla.nombre','Nombre'); ?></th>
                            <th><?php echo getMsg('generales.tabla.estatus','Estatus'); ?></th>
                            <th><?php echo getMsg('generales.tabla.acciones','Acciones'); ?></th>
                        </tr>
                    </thead>
                    <tbody>`;
        
        hierarchyData.forEach(d => {
            const estAct = (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.estatus && MESSAGES.generales.estatus.activo) || 'Activo';
            const estDes = (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.estatus && MESSAGES.generales.estatus.desactivado) || 'Desactivado';
            const est = (parseInt(d.activo) === 1
                ? '<div class="d-flex align-items-center justify-content-center"><span class="status-dot status-dot--active" title="'+estAct+'"></span><span class="status-dot__label text-success fw-semibold small ms-2">'+estAct+'</span></div>'
                : '<div class="d-flex align-items-center justify-content-center"><span class="status-dot status-dot--disabled" title="'+estDes+'"></span><span class="status-dot__label text-warning fw-semibold small ms-2">'+estDes+'</span></div>');
            const acc = `
                <div class="d-flex gap-1 align-items-center justify-content-center" role="group" aria-label="Acciones">
                  <i class="bi bi-pencil text-primary cursor-pointer action-icon" data-id="${d.id_carpeta}" data-action="editar" title="Editar"></i>
                  ${parseInt(d.activo)===1 
                    ? `<i class=\"bi bi-toggle-on text-success cursor-pointer action-icon toggle-estado\" data-id=\"${d.id_carpeta}\" data-activo=\"1\" title=\"Desactivar\"></i>`
                    : `<i class=\"bi bi-toggle-off text-warning cursor-pointer action-icon toggle-estado\" data-id=\"${d.id_carpeta}\" data-activo=\"0\" title=\"Activar\"></i>`}
                  <i class="bi bi-trash text-danger cursor-pointer action-icon" data-id="${d.id_carpeta}" data-action="eliminar" title="Eliminar"></i>
                </div>`;
            
            // Add visual hierarchy indicator
            let nameContent = d.nombre;
            if (d._level > 0) {
                const indent = '&nbsp;&nbsp;&nbsp;&nbsp;'.repeat(d._level);
                nameContent = `<span class="text-muted">${indent}&#x2514;&#x2500;&nbsp;</span>${d.nombre}`;
            }

            html += `
                <tr>
                    <td>${d.id_carpeta}</td>
                    <td>${nameContent}</td>
                    <td>${est}</td>
                    <td>${acc}</td>
                </tr>`;
        });
        html += `</tbody></table></div>`;
        cont.innerHTML = html;
        const card = cont.closest('.card');
        const header = card ? card.querySelector('.card-header') : null;
        if (header) {
            const toolbarId = 'carpetasExportToolbar';
            const prevToolbar = header.querySelector('#' + toolbarId);
            if (prevToolbar) prevToolbar.remove();
            header.insertAdjacentHTML('beforeend', `
                <span id="${toolbarId}" class="float-end">
                  <div class="btn-group btn-group-sm" role="group" aria-label="Exportación">
                    <button type="button" class="btn btn-outline-secondary" id="carpetasExpCopy" data-bs-toggle="tooltip" title="<?php echo getMsg('generales.accionCopiar','Copiar'); ?>"><i class="bi bi-clipboard"></i></button>
                    <button type="button" class="btn btn-outline-secondary" id="carpetasExpCsv" data-bs-toggle="tooltip" title="CSV"><i class="bi bi-filetype-csv"></i></button>
                  </div>
                </span>
            `);
            try {
              if (typeof bootstrap !== 'undefined' && header.querySelector('[data-bs-toggle="tooltip"]')) {
                const tEls = header.querySelectorAll('[data-bs-toggle="tooltip"]');
                tEls.forEach(el => new bootstrap.Tooltip(el));
              }
            } catch (_) {}
        }
        if (typeof window.initDataTable === 'function') {
            window.initDataTable('#tablaCarpetasTable', {
                columnDefs: [
                  { targets: -1, orderable: false },
                  { targets: 2, className: 'text-center' }
                ],
                ordering: false // Disable sorting to preserve hierarchy order
            });
        }
        (function prepararExportacionesFallback(items){
            const btnCopy = document.getElementById('carpetasExpCopy');
            const btnCsv = document.getElementById('carpetasExpCsv');
            const headers = [('<?php echo getMsg('generales.tabla.id','#'); ?>'),('<?php echo getMsg('generales.tabla.nombre','Nombre'); ?>'),('<?php echo getMsg('generales.tabla.estado','Estado'); ?>')];
            const rows = items.map(d => [
                d.id_carpeta,
                (d.nombre||''),
                (parseInt(d.activo)===1 ? ((window.MESSAGES&&MESSAGES.generales&&MESSAGES.generales.estatus&&MESSAGES.generales.estatus.activo)||'Activo') : ((window.MESSAGES&&MESSAGES.generales&&MESSAGES.generales.estatus&&MESSAGES.generales.estatus.desactivado)||'Desactivado'))
            ]);
            function toCSV(){
              const esc = (val)=>{ const v = String(val).replace(/"/g,'""'); return /[",\n]/.test(v) ? '"'+v+'"' : v; };
              const lines = [];
              lines.push(headers.map(esc).join(','));
              rows.forEach(r=>lines.push(r.map(esc).join(',')));
              return '\uFEFF' + lines.join('\n');
            }
            function download(filename, content, type){
              const blob = new Blob([content], {type});
              const url = URL.createObjectURL(blob);
              const a = document.createElement('a');
              a.href = url; a.download = filename; document.body.appendChild(a); a.click(); URL.revokeObjectURL(url); a.remove();
            }
            if (btnCopy) {
              btnCopy.addEventListener('click', async ()=>{
                try { if (window.sessionManager && typeof window.sessionManager.keepSessionAlive === 'function') { window.sessionManager.keepSessionAlive(); } } catch (_) {}
                try {
                  const text = [headers.join('\t')].concat(rows.map(r=>r.join('\t'))).join('\n');
                  if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(text);
                  } else {
                    const ta = document.createElement('textarea'); ta.value = text; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); ta.remove();
                  }
                } catch (e) { console.warn('No se pudo copiar:', e); }
              });
            }
            if (btnCsv) {
              btnCsv.addEventListener('click', ()=>{
                try { if (window.sessionManager && typeof window.sessionManager.keepSessionAlive === 'function') { window.sessionManager.keepSessionAlive(); } } catch (_) {}
                download('documentos_carpetas.csv', toCSV(), 'text/csv;charset=utf-8');
              });
            }
        })(datos);
    };

    // --- Events ---
    cont.addEventListener('click', function(e){
        const editIcon = e.target.closest('i[data-action="editar"]');
        if (editIcon) { cargarEditar(parseInt(editIcon.dataset.id)); return; }
        
        const delIcon = e.target.closest('i[data-action="eliminar"]');
        if (delIcon) { confirmarEliminar(parseInt(delIcon.dataset.id)); return; }
        
        const toggleIcon = e.target.closest('.toggle-estado');
        if (toggleIcon) {
            e.preventDefault();
            const id = parseInt(toggleIcon.dataset.id);
            const activo = parseInt(toggleIcon.dataset.activo);
            const nuevo = activo === 1 ? 0 : 1;
            const botonTexto = nuevo === 1 ? ((window.MESSAGES&&MESSAGES.generales&&MESSAGES.generales.activar)||'Activar') : ((window.MESSAGES&&MESSAGES.generales&&MESSAGES.generales.desactivar)||'Desactivar');
            
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.confirm(
                    '<?php echo getMsg('generales.modal.cambiarEstatus','Cambiar estatus'); ?>',
                    '<?php echo getMsg('generales.modal.confirmarCambioEstatus','¿Deseas cambiar el estatus de este registro?'); ?>',
                    'warning', 
                    function(){
                        const fd = new FormData();
                        fd.append('accion','cambiar_estado');
                        fd.append('id', id);
                        fd.append('activo', nuevo);
                        standardFetch(url, { method:'POST', body: fd }).then(j=>{
                            if(j && j.success){
                                listar().then(r=>{ if(r.success) renderListado(r.data||[]); });
                            } else {
                                if (typeof ModalHandler !== 'undefined') { ModalHandler.error((j&&j.message)||I18N.error_cambiar_estatus); }
                            }
                            if (typeof ModalHandler !== 'undefined' && typeof ModalHandler.close === 'function') { try { ModalHandler.close(); } catch(_){} }
                        });
                    }, 
                    null, 
                    botonTexto
                );
            }
        }
    });

    modalEl.addEventListener('show.bs.modal', () => {
        const id = document.getElementById('carpetaId').value;
        if (!id) {
            document.getElementById('modalCarpetaLabel').textContent = '<?php echo getMsg('views.documentos.carpetas.modal.nueva','Nueva carpeta'); ?>';
            form.reset();
            document.getElementById('carpetaId').value = '';
            populateParentOptions(null);
            document.getElementById('carpetaActivo').checked = true;
        }
    });

    form.addEventListener('submit', function(e){
        e.preventDefault();
        const id = document.getElementById('carpetaId').value;
        const fd = new FormData(form);
        fd.append('accion', id ? 'actualizar' : 'crear');
        crear(fd).then(j => {
            if (j.success) { bs().hide(); listar().then(r=>{ if(r.success) renderListado(r.data||[]); }); }
            else { if (typeof ModalHandler !== 'undefined') { ModalHandler.error(j.message||I18N.error_guardar); } else { alert(j.message||I18N.error_guardar); } }
        });
    });

    // --- Init ---
    listar().then(j => { 
        if (j.success) {
            renderListado(j.data || []);
        } else {
            console.error('Error al listar carpetas:', j);
            cont.innerHTML = `<div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>${I18N.error_desconocido}: ${j.message || I18N.error_desconocido}</div>`;
        }
    }).catch(e => {
        console.error('Error de red al listar carpetas:', e);
        cont.innerHTML = `<div class="alert alert-danger"><i class="bi bi-wifi-off me-2"></i>${I18N.error_conexion}: ${e.message}</div>`;
    });
})();
</script>
