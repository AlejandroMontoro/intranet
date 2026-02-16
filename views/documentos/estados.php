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
                <h2 class="mb-0 me-2"><i class="bi bi-flag"></i> Estados de Documento</h2>
                <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalEstados" title="¿Qué puedes hacer aquí?">
                    <i class="bi bi-info-circle fs-5"></i>
                </button>
                <button type="button" class="btn btn-primary ms-2" data-bs-toggle="modal" data-bs-target="#modalEstado">
                    <i class="bi bi-plus-circle me-2"></i>Nuevo estado
                </button>
            </div>
            <p class="text-muted mb-4">Administra los estados de documentos.</p>
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Listado</h5>
                </div>
                <div class="card-body">
                    <div id="tablaEstados" class="w-100">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Cargando...</span>
                            </div>
                            <p class="mt-2 text-muted">Cargando estados...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEstado" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalEstadoLabel">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEstadoLabel"><i class="bi bi-plus-circle me-2"></i>Nuevo estado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formEstado">
                <div class="modal-body">
                    <input type="hidden" name="id" id="estadoId" />
                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" class="form-control" name="nombre" id="estadoNombre" required minlength="2" maxlength="100" />
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="estadoActivo" name="activo" checked>
                        <label class="form-check-label" for="estadoActivo">Activo</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-4 me-2" data-bs-dismiss="modal"><i class="bi bi-x-circle me-1"></i>Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4"><i class="bi bi-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
    </div>

<div class="modal fade" id="infoModalEstados" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="infoModalEstadosLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="infoModalEstadosLabel"><i class="bi bi-info-circle me-2"></i>¿Qué puedes hacer aquí?</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <ul class="list-unstyled mb-0">
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Crear, editar y eliminar estados</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Activar o desactivar estados</li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>

<script>
(function(){
    // I18N removed - Hardcoded Spanish
    const url = '<?php echo BASE_URL; ?>controllers/DocumentosEstadoController.php';
    const cont = document.getElementById('tablaEstados');
    const modalEl = document.getElementById('modalEstado');
    const form = document.getElementById('formEstado');
    const bs = () => bootstrap.Modal.getOrCreateInstance(modalEl);

    // --- API Functions ---
    const listar = () => standardFetch(url, { method:'POST', body:new URLSearchParams({ accion:'listar' })});
    const obtener = (id) => standardFetch(url, { method:'POST', body:new URLSearchParams({ accion:'obtener', id })});
    const crear = (fd) => standardFetch(url, { method:'POST', body:fd });
    const eliminar = (id) => standardFetch(url, { method:'POST', body:new URLSearchParams({ accion:'eliminar', id })});

    // --- Helpers ---
    const cargarEditar = (id) => {
        obtener(id).then(j => {
            if (!j.success) return;
            document.getElementById('modalEstadoLabel').textContent = 'Editar estado';
            document.getElementById('estadoId').value = j.data.id_estado;
            document.getElementById('estadoNombre').value = j.data.nombre;
            document.getElementById('estadoActivo').checked = parseInt(j.data.activo) === 1;
            bs().show();
        });
    };

    const confirmarEliminar = (id) => {
        if (typeof ModalHandler !== 'undefined') {
            ModalHandler.confirm(
                'Confirmar eliminación',
                '¿Deseas eliminar este registro?<br><small class="text-muted">Esta acción no se puede deshacer.</small>',
                'warning',
                function(){ 
                    eliminar(id).then(j=>{ 
                        if(j.success){ 
                            listar().then(r=>{ if(r.success) renderListado(r.data); }); 
                        } else { 
                            if (typeof ModalHandler !== 'undefined') { ModalHandler.error(j.message||'No se pudo eliminar'); } 
                            else { alert(j.message||'No se pudo eliminar'); } 
                        } 
                        if (typeof ModalHandler !== 'undefined' && typeof ModalHandler.close === 'function') { try { ModalHandler.close(); } catch(_){} } 
                    });
                }
            );
        } else {
            if (window.confirm('¿Deseas eliminar este registro?')) { 
                eliminar(id).then(j=>{ 
                     if(j.success){ listar().then(r=>{ if(r.success) renderListado(r.data); }); } 
                });
            }
        }
    };

    // --- Render ---
    const renderListado = (datos) => {
        if (!Array.isArray(datos)) datos = [];
        let html = `
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm align-middle" id="tablaEstadosTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nombre</th>
                            <th>Estatus</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>`;
        datos.forEach(d => {
            const est = (parseInt(d.activo) === 1
                ? `<div class="d-flex align-items-center justify-content-center"><span class="status-dot status-dot--active" title="Activo"></span><span class="status-dot__label text-success fw-semibold small ms-2">Activo</span></div>`
                : `<div class="d-flex align-items-center justify-content-center"><span class="status-dot status-dot--disabled" title="Desactivado"></span><span class="status-dot__label text-warning fw-semibold small ms-2">Desactivado</span></div>`);
            const acc = `
                <div class="d-flex gap-1 align-items-center justify-content-center" role="group" aria-label="Acciones">
                  <i class="bi bi-pencil text-primary cursor-pointer action-icon" data-id="${d.id_estado}" data-action="editar" title="Editar"></i>
                  ${parseInt(d.activo)===1 
                    ? `<i class=\"bi bi-toggle-on text-success cursor-pointer action-icon toggle-estado\" data-id=\"${d.id_estado}\" data-activo=\"1\" title=\"Desactivar\"></i>`
                    : `<i class=\"bi bi-toggle-off text-warning cursor-pointer action-icon toggle-estado\" data-id=\"${d.id_estado}\" data-activo=\"0\" title=\"Activar\"></i>`}
                  <i class="bi bi-trash text-danger cursor-pointer action-icon" data-id="${d.id_estado}" data-action="eliminar" title="Eliminar"></i>
                </div>`;
            html += `
                <tr>
                    <td>${d.id_estado}</td>
                    <td>${d.nombre}</td>
                    <td>${est}</td>
                    <td>${acc}</td>
                </tr>`;
        });
        html += `</tbody></table></div>`;
        cont.innerHTML = html;
        const card = cont.closest('.card');
        const header = card ? card.querySelector('.card-header') : null;
        if (header) {
            const toolbarId = 'estadosExportToolbar';
            const prevToolbar = header.querySelector('#' + toolbarId);
            if (prevToolbar) prevToolbar.remove();
            header.insertAdjacentHTML('beforeend', `
                <span id="${toolbarId}" class="float-end">
                  <div class="btn-group btn-group-sm" role="group" aria-label="Exportación">
                    <button type="button" class="btn btn-outline-secondary" id="estadosExpCopy" data-bs-toggle="tooltip" title="Copiar"><i class="bi bi-clipboard"></i></button>
                    <button type="button" class="btn btn-outline-secondary" id="estadosExpCsv" data-bs-toggle="tooltip" title="CSV"><i class="bi bi-filetype-csv"></i></button>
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
            window.initDataTable('#tablaEstadosTable', {
                columnDefs: [
                  { targets: -1, orderable: false, className: 'text-center text-nowrap' },
                  { targets: 2, className: 'text-center' }
                ],
                order: [[0,'desc']],
                autoWidth: false
            });
        }
        (function prepararExportacionesFallback(items){
            const btnCopy = document.getElementById('estadosExpCopy');
            const btnCsv = document.getElementById('estadosExpCsv');
            const headers = ['ID','Nombre','Estado'];
            const rows = items.map(d => [
                d.id_estado,
                (d.nombre||''),
                (parseInt(d.activo)===1 ? 'Activo' : 'Desactivado')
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
                    download('documentos_estados.csv', toCSV(), 'text/csv;charset=utf-8');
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
            const botonTexto = nuevo === 1 ? 'Activar' : 'Desactivar';
            
            if (typeof ModalHandler !== 'undefined') {
                ModalHandler.confirm(
                    'Cambiar estatus',
                    '¿Deseas cambiar el estatus de este registro?',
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
                                if (typeof ModalHandler !== 'undefined') { ModalHandler.error((j&&j.message)||'Error al cambiar estatus'); }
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
        const id = document.getElementById('estadoId').value;
        if (!id) {
            document.getElementById('modalEstadoLabel').textContent = 'Nuevo estado';
            form.reset();
            document.getElementById('estadoId').value = '';
            document.getElementById('estadoActivo').checked = true;
        }
    });

    form.addEventListener('submit', function(e){
        e.preventDefault();
        const id = document.getElementById('estadoId').value;
        const fd = new FormData(form);
        fd.append('accion', id ? 'actualizar' : 'crear');
        crear(fd).then(j => {
            if (j.success) { bs().hide(); listar().then(r=>{ if(r.success) renderListado(r.data||[]); }); }
            else { if (typeof ModalHandler !== 'undefined') { ModalHandler.error(j.message||'No se pudo guardar'); } else { alert(j.message||'No se pudo guardar'); } }
        });
    });

    // --- Init ---
    listar().then(j => { 
        if (j.success) {
            renderListado(j.data || []);
        } else {
            console.error('Error al listar estados:', j);
            cont.innerHTML = `<div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Error desconocido: ${j.message || 'Error desconocido'}</div>`;
        }
    }).catch(e => {
        console.error('Error de red al listar estados:', e);
        cont.innerHTML = `<div class="alert alert-danger"><i class="bi bi-wifi-off me-2"></i>Error de conexión: ${e.message}</div>`;
    });
})();
</script>
