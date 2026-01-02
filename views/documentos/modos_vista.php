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
                <h2 class="mb-0 me-2"><i class="bi bi-layout-text-window"></i> <?php echo getMsg('views.documentos.modos_vista.titulo','Modos de Vista'); ?></h2>
                <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalPresentaciones" title="¿Qué puedes hacer aquí?">
                    <i class="bi bi-info-circle fs-5"></i>
                </button>
                <button type="button" class="btn btn-primary ms-2" data-bs-toggle="modal" data-bs-target="#modalPresentacion">
                    <i class="bi bi-plus-circle me-2"></i><?php echo getMsg('views.documentos.modos_vista.btnNueva','Nuevo modo de vista'); ?>
                </button>
            </div>
            <p class="text-muted mb-4"><?php echo getMsg('views.documentos.modos_vista.descripcion','Administra los modos de vista para los documentos.'); ?></p>
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Listado</h5>
                </div>
                <div class="card-body">
                    <div id="tablaPresentaciones" class="w-100">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Cargando...</span>
                            </div>
                            <p class="mt-2 text-muted"><?php echo getMsg('views.documentos.modos_vista.msg.cargando', 'Cargando modos de vista...'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPresentacion" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalPresentacionLabel">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalPresentacionLabel"><i class="bi bi-plus-circle me-2"></i><?php echo getMsg('views.documentos.modos_vista.modal.nueva','Nuevo modo de vista'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formPresentacion">
                <div class="modal-body">
                    <input type="hidden" name="id" id="presentacionId" />
                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" class="form-control" name="nombre" id="presentacionNombre" required minlength="2" maxlength="100" />
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="presentacionActivo" name="activo" checked>
                        <label class="form-check-label" for="presentacionActivo">Activo</label>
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

<div class="modal fade" id="infoModalPresentaciones" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="infoModalPresentacionesLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="infoModalPresentacionesLabel"><i class="bi bi-info-circle me-2"></i><?php echo getMsg('common.ayudaQuePuedesHacerAqui','¿Qué puedes hacer aquí?'); ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <ul class="list-unstyled mb-0">
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?php echo getMsg('views.documentos.modos_vista.ayuda.crearEditarEliminar','Crear, editar y eliminar modos de vista'); ?></li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?php echo getMsg('views.documentos.modos_vista.ayuda.activarDesactivar','Activar o desactivar modos de vista'); ?></li>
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
    const url = '<?php echo BASE_URL; ?>controllers/DocumentosModoVistaController.php';
    const cont = document.getElementById('tablaPresentaciones');
    const I18N = {
        error_eliminar: '<?php echo getMsg('generales.error.eliminar', 'No se pudo eliminar'); ?>',
        error_guardar: '<?php echo getMsg('generales.error.guardar', 'No se pudo guardar'); ?>',
        confirm_titulo: '<?php echo getMsg('generales.modal.confirmarTitulo', 'Confirmar acción'); ?>',
        confirm_status_pre: '<?php echo getMsg('generales.modal.confirmarStatusPre', '¿Deseas '); ?>',
        confirm_status_post: '<?php echo getMsg('generales.modal.confirmarStatusPost', ' este registro?'); ?>',
        activar: '<?php echo getMsg('generales.accionActivar', 'Activar'); ?>',
        desactivar: '<?php echo getMsg('generales.accionDesactivar', 'Desactivar'); ?>',
        confirm_del_titulo: '<?php echo getMsg('generales.modal.confirmarEliminacionTitulo', 'Confirmar eliminación'); ?>',
        confirm_del_msg: '<?php echo getMsg('generales.modal.confirmarEliminacionMensaje', '¿Deseas eliminar este registro?<br><small class="text-muted">Esta acción no se puede deshacer.</small>'); ?>',
        confirm_del_simple: '<?php echo getMsg('generales.modal.confirmarEliminacionSimple', '¿Eliminar este registro?'); ?>'
    };
    
    // API Functions
    const listar = () => standardFetch(url, { method:'POST', body:new URLSearchParams({ accion:'listar' })});
    const obtener = (id) => standardFetch(url, { method:'POST', body:new URLSearchParams({ accion:'obtener', id })});
    const crear = (fd) => standardFetch(url, { method:'POST', body:fd });
    const eliminar = (id) => standardFetch(url, { method:'POST', body:new URLSearchParams({ accion:'eliminar', id })})
        .then(j=>{ 
            if(j.success){ 
                listar().then(r=>{ if(r.success) renderListado(r.data||[]); }); 
            } else { 
                if (typeof ModalHandler !== 'undefined') { ModalHandler.error(j.message||'No se pudo eliminar'); } 
                else { alert(j.message||'No se pudo eliminar'); } 
            } 
            if (typeof ModalHandler !== 'undefined' && typeof ModalHandler.close === 'function') { try { ModalHandler.close(); } catch(_){} } 
        });

    // Helper for confirmation
    const confirmarEliminar = (id) => {
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.confirm('Confirmar eliminación', '¿Deseas eliminar este registro?<br><small class="text-muted">Esta acción no se puede deshacer.</small>', 'warning', function(){ eliminar(id); });
        } else {
            if (window.confirm('¿Eliminar este registro?')) { eliminar(id); }
        }
    };

    // Render Function
    const renderListado = (datos) => {
        if (!Array.isArray(datos)) datos = [];
        let html = `
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm align-middle" id="tablaPresentacionesTable">
                    <thead>
                        <tr>
                            <th><?php echo getMsg('generales.tabla.id','#'); ?></th>
                            <th><?php echo getMsg('generales.tabla.nombre','Nombre'); ?></th>
                            <th><?php echo getMsg('generales.tabla.estatus','Estatus'); ?></th>
                            <th><?php echo getMsg('generales.tabla.acciones','Acciones'); ?></th>
                        </tr>
                    </thead>
                    <tbody>`;
        datos.forEach(d => {
            const estAct = (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.estatus && MESSAGES.generales.estatus.activo) || 'Activo';
            const estDes = (window.MESSAGES && MESSAGES.generales && MESSAGES.generales.estatus && MESSAGES.generales.estatus.desactivado) || 'Desactivado';
            const est = (parseInt(d.activo) === 1
                ? '<div class="d-flex align-items-center justify-content-center"><span class="status-dot status-dot--active" title="'+estAct+'"></span><span class="status-dot__label text-success fw-semibold small ms-2">'+estAct+'</span></div>'
                : '<div class="d-flex align-items-center justify-content-center"><span class="status-dot status-dot--disabled" title="'+estDes+'"></span><span class="status-dot__label text-warning fw-semibold small ms-2">'+estDes+'</span></div>');
            const acc = `
                <div class="d-flex gap-1 align-items-center justify-content-center" role="group" aria-label="Acciones">
                  <i class="bi bi-pencil text-primary cursor-pointer action-icon" data-id="${d.id_modo_vista}" data-action="editar" title="Editar"></i>
                  ${parseInt(d.activo)===1 
                    ? `<i class=\"bi bi-toggle-on text-success cursor-pointer action-icon toggle-estado\" data-id=\"${d.id_modo_vista}\" data-activo=\"1\" title=\"Desactivar\"></i>`
                    : `<i class=\"bi bi-toggle-off text-warning cursor-pointer action-icon toggle-estado\" data-id=\"${d.id_modo_vista}\" data-activo=\"0\" title=\"Activar\"></i>`}
                  <i class="bi bi-trash text-danger cursor-pointer action-icon" data-id="${d.id_modo_vista}" data-action="eliminar" title="Eliminar"></i>
                </div>`;
            html += `
                <tr>
                    <td>${d.id_modo_vista}</td>
                    <td>${d.nombre}</td>
                    <td>${est}</td>
                    <td>${acc}</td>
                </tr>`;
        });
        html += `</tbody></table></div>`;
        cont.innerHTML = html;
        
        // Setup Toolbar
        const card = cont.closest('.card');
        const header = card ? card.querySelector('.card-header') : null;
        if (header) {
            const toolbarId = 'presentacionesExportToolbar';
            const prevToolbar = header.querySelector('#' + toolbarId);
            if (prevToolbar) prevToolbar.remove();
            header.insertAdjacentHTML('beforeend', `
                <span id="${toolbarId}" class="float-end">
                  <div class="btn-group btn-group-sm" role="group" aria-label="Exportación">
                    <button type="button" class="btn btn-outline-secondary" id="presentacionesExpCopy" data-bs-toggle="tooltip" title="<?php echo getMsg('generales.accionCopiar','Copiar'); ?>"><i class="bi bi-clipboard"></i></button>
                    <button type="button" class="btn btn-outline-secondary" id="presentacionesExpCsv" data-bs-toggle="tooltip" title="CSV"><i class="bi bi-filetype-csv"></i></button>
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
        
        // Init DataTable
        if (typeof window.initDataTable === 'function') {
            window.initDataTable('#tablaPresentacionesTable', {
                columnDefs: [
                  { targets: -1, orderable: false, className: 'text-center text-nowrap' },
                  { targets: 2, className: 'text-center' }
                ],
                order: [[0,'desc']],
                autoWidth: false
            });
        }
        
        // Export Handlers
        (function prepararExportacionesFallback(items){
            const btnCopy = document.getElementById('presentacionesExpCopy');
            const btnCsv = document.getElementById('presentacionesExpCsv');
            const headers = [('<?php echo getMsg('generales.tabla.id','#'); ?>'),('<?php echo getMsg('generales.tabla.nombre','Nombre'); ?>'),('<?php echo getMsg('generales.tabla.estado','Estado'); ?>')];
            const rows = items.map(d => [
                d.id_modo_vista,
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
                download('documentos_modos_vista.csv', toCSV(), 'text/csv;charset=utf-8');
              });
            }
        })(datos);
    };

    // Event Listener Delegation
    cont.addEventListener('click', function(e){
        const editIcon = e.target.closest('i[data-action="editar"]');
        if (editIcon) { 
            const id = parseInt(editIcon.dataset.id);
            if (typeof window.cargarEditarModoVista === 'function') {
                window.cargarEditarModoVista(id);
            }
            return; 
        }
        const delIcon = e.target.closest('i[data-action="eliminar"]');
        if (delIcon) { confirmarEliminar(parseInt(delIcon.dataset.id)); return; }
        const toggleIcon = e.target.closest('.toggle-estado');
        if (toggleIcon) {
            e.preventDefault();
            const id = parseInt(toggleIcon.dataset.id);
            const activo = parseInt(toggleIcon.dataset.activo);
            const nuevo = activo === 1 ? 0 : 1;
            const botonTexto = nuevo === 1 ? I18N.activar : I18N.desactivar;
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.confirm(I18N.confirm_titulo, I18N.confirm_status_pre + botonTexto.toLowerCase() + I18N.confirm_status_post, 'warning', function(){
                    const fd = new FormData();
                    fd.append('accion','cambiar_estado');
                    fd.append('id', id);
                    fd.append('activo', nuevo);
                    standardFetch(url, { method:'POST', body: fd }).then(j=>{
                        if(j && j.success){
                            listar().then(r=>{ if(r.success) renderListado(r.data||[]); });
                        } else {
                            if (typeof ModalHandler !== 'undefined') { ModalHandler.error((j&&j.message)||'Error al cambiar estatus'); }
                        }
                        if (typeof ModalHandler !== 'undefined' && typeof ModalHandler.close === 'function') { try { ModalHandler.close(); } catch(_){} }
                    });
                }, null, botonTexto);
            }
        }
    });

    // Initial Load
    listar().then(j => { if (j.success) renderListado(j.data || []); });
    
    // Modal Events
    modalEl.addEventListener('show.bs.modal', () => {
        const id = document.getElementById('presentacionId').value;
        if (!id) {
            document.getElementById('modalPresentacionLabel').textContent = '<?php echo getMsg('views.documentos.modos_vista.modal.nueva','Nuevo modo de vista'); ?>';
            form.reset();
            document.getElementById('presentacionId').value = '';
            document.getElementById('presentacionActivo').checked = true;
        }
    });
    form.addEventListener('submit', function(e){
        e.preventDefault();
        const id = document.getElementById('presentacionId').value;
        const fd = new FormData(form);
        fd.append('accion', id ? 'actualizar' : 'crear');
        crear(fd).then(j => {
            if (j.success) { bs().hide(); listar().then(r=>{ if(r.success) renderListado(r.data||[]); }); }
            else { if (typeof ModalHandler !== 'undefined') { ModalHandler.error(j.message||I18N.error_guardar); } else { alert(j.message||I18N.error_guardar); } }
        });
    });
})();
</script>
