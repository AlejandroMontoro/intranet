/**
 * Bitácora de usuarios — JS
 * Inicializa filtros, consume el controlador y renderiza la tabla con DataTables
 */

// Protección contra carga múltiple del script usando IIFE
(function() {
  'use strict';

  // Normalizar BASE_URL para asegurar barra final
  if (typeof window !== 'undefined') {
    var __baseRaw = window.BASE_URL || '/';
    window.BASE_URL = __baseRaw.endsWith('/') ? __baseRaw : (__baseRaw + '/');
  }

  // Headers de tabla hardcoded
  const H = {
    fecha: 'Fecha',
    usuario: 'Usuario',
    usuario_id: 'Usuario ID',
    modulo: 'Módulo',
    accion: 'Acción',
    estado: 'Estado',
    descripcion: 'Descripción',
    recurso: 'Recurso',
    ruta: 'Ruta',
    ip: 'IP',
    navegador: 'Navegador'
  };

  // Inicialización inmediata para vistas cargadas dinámicamente (sin DOMContentLoaded)
  (function initIfPresent() {
    const contenedor = document.getElementById('tablaBitacoraUsuarios');
    if (contenedor) {
      // Registrar listeners de forma idempotente y cargar datos
      registrarEventListener('btnAplicarFiltros', 'click', onAplicarFiltros);
      registrarEventListener('btnLimpiarFiltros', 'click', onLimpiarFiltros);
      // Autoaplicación de filtros simples
      registrarEventListener('filtroEstado', 'change', onAutoApply);
      registrarEventListener('filtroFechaInicio', 'change', onAutoApply);
      registrarEventListener('filtroFechaFin', 'change', onAutoApply);
      ensureDebouncedInputListener('filtroUsuario', onAutoApply, 500);
      cargarEventos();
    }
  })();

  /**
   * Punto de entrada de la página
   */
  document.addEventListener('DOMContentLoaded', function() {
    // Listeners de filtros (idempotentes usando helper global)
    registrarEventListener('btnAplicarFiltros', 'click', onAplicarFiltros);
    registrarEventListener('btnLimpiarFiltros', 'click', onLimpiarFiltros);
    registrarEventListener('filtroEstado', 'change', onAutoApply);
    registrarEventListener('filtroFechaInicio', 'change', onAutoApply);
    registrarEventListener('filtroFechaFin', 'change', onAutoApply);
    ensureDebouncedInputListener('filtroUsuario', onAutoApply, 500);

    // Cargar datos iniciales (últimos 30 días por defecto)
    cargarEventos();
  });

  /**
   * Handler: aplicar filtros
   */
  function onAplicarFiltros() {
    actualizarBadgeFiltros();
    cargarEventos();
  }

  /**
   * Muestra modal informativo: ¿Qué puedes hacer aquí?
   */
  function mostrarAyudaBitacora() {
    const contenido = `
      <p>Utiliza los filtros para buscar eventos específicos:</p>
      <ul>
        <li><strong>Usuario:</strong> Filtra por nombre de usuario.</li>
        <li><strong>Estado:</strong> Éxito, Error, Advertencia, Info.</li>
        <li><strong>Rango de Fechas:</strong> Filtra por fecha de ocurrencia.</li>
      </ul>
      <p>La tabla muestra los últimos eventos registrados. Puedes exportar los datos visibles a CSV.</p>
    `;
    const titulo = 'Ayuda - Bitácora';
    ModalHandler.show(titulo, contenido, 'info');
  }
  /**
   * Handler: limpiar filtros
   */
  function onLimpiarFiltros() {
    const usuario = document.getElementById('filtroUsuario');
    const estado = document.getElementById('filtroEstado');
    const fechaInicio = document.getElementById('filtroFechaInicio');
    const fechaFin = document.getElementById('filtroFechaFin');

    if (usuario) usuario.value = '';
    if (estado) estado.value = '';
    if (fechaInicio) fechaInicio.value = '';
    if (fechaFin) fechaFin.value = '';
    actualizarBadgeFiltros();
    cargarEventos();
  }

  /**
   * Autoaplicar filtros sin necesidad de presionar botón
   */
  function onAutoApply() {
    actualizarBadgeFiltros();
    cargarEventos();
  }

  /**
   * Actualiza el badge de filtros activos en el header
   */
  function actualizarBadgeFiltros() {
    const badge = document.getElementById('bitacoraFiltrosActivos');
    if (!badge) return;
    const usuarioId = (document.getElementById('filtroUsuario') || {}).value || '';
    const estado = (document.getElementById('filtroEstado') || {}).value || '';
    const fechaInicio = (document.getElementById('filtroFechaInicio') || {}).value || '';
    const fechaFin = (document.getElementById('filtroFechaFin') || {}).value || '';
    let count = 0;
    if (usuarioId) count++;
    if (estado) count++;
    if (fechaInicio) count++;
    if (fechaFin) count++;
    if (count > 0) {
      badge.textContent = count;
      badge.style.display = '';
    } else {
      badge.textContent = '0';
      badge.style.display = 'none';
    }
  }

  /**
   * Pequeño helper de debounce para entradas de texto
   */
  function debounce(fn, wait) {
    let t;
    return function() {
      const ctx = this, args = arguments;
      clearTimeout(t);
      t = setTimeout(function(){ fn.apply(ctx, args); }, wait);
    };
  }

  /**
   * Asegura registro único de listener input con debounce por elemento
   */
  function ensureDebouncedInputListener(elementId, handler, delay) {
    const el = document.getElementById(elementId);
    if (!el) return;
    if (el.dataset && el.dataset.debouncedAttached === 'true') return;
    const debounced = debounce(handler, delay);
    el.addEventListener('input', debounced, { passive: true });
    if (el.dataset) el.dataset.debouncedAttached = 'true';
  }

  /**
   * Realiza la petición al controlador y renderiza la tabla
   */
  function cargarEventos() {
    const contenedor = document.getElementById('tablaBitacoraUsuarios');
    if (!contenedor) return;

    // Mostrar indicador de carga
    contenedor.innerHTML = `
      <div class="text-center py-4">
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Cargando...</span>
        </div>
        <p class="mt-2 text-muted">Cargando eventos...</p>
      </div>
    `;

    // Construir FormData con filtros activos
    const formData = new FormData();
    formData.append('accion', 'listar');

    const usuarioId = (document.getElementById('filtroUsuario') || {}).value || '';
    const estado = (document.getElementById('filtroEstado') || {}).value || '';
    const fechaInicio = (document.getElementById('filtroFechaInicio') || {}).value || '';
    const fechaFin = (document.getElementById('filtroFechaFin') || {}).value || '';

    if (usuarioId) formData.append('usuario_id', usuarioId.trim());
    if (estado) formData.append('estado', estado.trim());
    if (fechaInicio) formData.append('fecha_inicio', fechaInicio.trim());
    if (fechaFin) formData.append('fecha_fin', fechaFin.trim());

    // Actualizar contador de filtros activos visualmente
    actualizarBadgeFiltros();

    // Consumir controlador usando helper estándar
    standardFetch(window.BASE_URL + 'controllers/BitacoraUsuariosController.php', {
      method: 'POST',
      body: formData
    })
    .then(response => {
      const eventos = Array.isArray(response.data) ? response.data : [];
      renderTabla(eventos);
    })
    .catch(error => {
      console.error('Error cargando bitácora:', error);
      contenedor.innerHTML = `
        <div class="alert alert-danger" role="alert">
          <i class="bi bi-x-circle me-2"></i>
          ${error.message || 'Error de conexión al cargar la bitácora'}
        </div>
      `;
    });
  }

  /**
   * Renderiza la tabla con los eventos y aplica DataTables
   * @param {Array} eventos
   */
  function renderTabla(eventos) {
    const contenedor = document.getElementById('tablaBitacoraUsuarios');
    if (!contenedor) return;

    // Fallback si no hay datos
    if (!eventos.length) {
      contenedor.innerHTML = `
        <div class="alert alert-info" role="alert">
          <i class="bi bi-info-circle me-2"></i>
          No hay registros para mostrar
        </div>
      `;
      return;
    }

    // Construir filas
    const filas = eventos.map(evt => `
      <tr>
        <td>${formatearFecha(evt.fecha)}</td>
        <td>${evt.usuario_id || ''}</td>
        <td>${evt.usuario || ''}</td>
        <td>${evt.accion || ''}</td>
        <td class="text-center">${evt.estado || ''}</td>
        <td>${evt.descripcion || ''}</td>
        <td>${evt.recurso || ''}</td>
        <td><small>${evt.ruta || ''}</small></td>
        <td>${evt.ip || ''}</td>
      </tr>
    `).join('');

    // Construir toolbar minimal y ubicarla en el header para menor protagonismo
    const copyTitle = 'Copiar al portapapeles';
    const toolbarHeaderHTML = `
      <span id="bitacoraExportToolbar" class="float-end">
        <div class="btn-group btn-group-sm" role="group" aria-label="Exportación">
          <button type="button" class="btn btn-outline-secondary" id="expCopy" data-bs-toggle="tooltip" title="${copyTitle}"><i class="bi bi-clipboard"></i></button>
          <button type="button" class="btn btn-outline-secondary" id="expCsv" data-bs-toggle="tooltip" title="CSV"><i class="bi bi-filetype-csv"></i></button>
        </div>
      </span>
    `;

    // Plantilla de tabla
    // Usamos H definido globalmente
    const tablaHTML = `
      <table class="table table-bordered table-hover table-sm align-middle" id="bitacoraTable">
        <thead>
          <tr>
            <th>${H.fecha || 'Fecha'}</th>
            <th>${H.usuario_id || 'Usuario ID'}</th>
            <th>${H.usuario || 'Usuario'}</th>
            <th>${H.accion || 'Acción'}</th>
            <th>${H.estado || 'Estado'}</th>
            <th>${H.descripcion || 'Descripción'}</th>
            <th>${H.recurso || 'Recurso'}</th>
            <th>${H.ruta || 'Ruta'}</th>
            <th>${H.ip || 'IP'}</th>
          </tr>
        </thead>
        <tbody>
          ${filas}
        </tbody>
      </table>
    `;

    contenedor.innerHTML = tablaHTML;

    // Inyectar toolbar en el header de la tarjeta si existe
    const card = contenedor.closest('.card');
    const header = card ? card.querySelector('.card-header') : null;
    if (header) {
      // Evitar duplicados si se vuelve a renderizar
      const prevToolbar = header.querySelector('#bitacoraExportToolbar');
      if (prevToolbar) prevToolbar.remove();
      header.insertAdjacentHTML('beforeend', toolbarHeaderHTML);
      // Inicializar tooltips si Bootstrap está disponible
      try {
        if (typeof bootstrap !== 'undefined' && header.querySelector('[data-bs-toggle="tooltip"]')) {
          const tEls = header.querySelectorAll('[data-bs-toggle="tooltip"]');
          tEls.forEach(el => new bootstrap.Tooltip(el));
        }
      } catch (_) {}

      
    }

    // Inicializar DataTables con configuración estándar
    initDataTable('#bitacoraTable', {
      order: [[0, 'desc']],
      pageLength: 10,
      columnDefs: [
        { targets: [4], orderable: false }, // Estado con badge (índice ajustado)
        { targets: [7], render: function(data){ return data; } } // Mantener ruta como texto (índice ajustado)
      ],
      // Sin Buttons: exportación solo por toolbar CSV
    });

    // Fallback de exportación cuando DataTables Buttons no está disponible
    prepararExportacionesFallback(eventos);
  }

  function prepararExportacionesFallback(eventos) {
    const btnCopy = document.getElementById('expCopy');
    const btnCsv = document.getElementById('expCsv');
    

    // Construir filas como texto plano
    const headers = [H.fecha || 'Fecha', H.usuario_id || 'Usuario ID', H.usuario || 'Usuario', H.accion || 'Acción', H.estado || 'Estado', H.descripcion || 'Descripción', H.recurso || 'Recurso', H.ruta || 'Ruta', H.ip || 'IP'];
    const rows = eventos.map(e => [
      formatearFecha(e.fecha),
      (e.usuario_id||''),
      (e.usuario||''),
      (e.accion||''),
      (e.estado||''),
      (e.descripcion||''),
      (e.recurso||''),
      (e.ruta||''),
      (e.ip||'')
    ]);

    function toCSV() {
      const escape = (val) => {
        const v = String(val).replace(/"/g,'""');
        return /[",\n]/.test(v) ? '"'+v+'"' : v;
      };
      const csvLines = [];
      csvLines.push(headers.map(escape).join(','));
      rows.forEach(r => csvLines.push(r.map(escape).join(',')));
      // BOM para mejor compatibilidad con Excel
      return '\uFEFF' + csvLines.join('\n');
    }

    function download(filename, content, type) {
      const blob = new Blob([content], {type});
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      URL.revokeObjectURL(url);
      a.remove();
    }

    if (btnCopy) {
      btnCopy.addEventListener('click', async () => {
        // Mantener sesión activa justo antes de copiar/exportar
        try { if (window.sessionManager && typeof window.sessionManager.keepSessionAlive === 'function') { window.sessionManager.keepSessionAlive(); } } catch (_) {}
        try {
          const text = [headers.join('\t')].concat(rows.map(r => r.join('\t'))).join('\n');
          if (navigator.clipboard && navigator.clipboard.writeText) {
            await navigator.clipboard.writeText(text);
            if (typeof ModalHandler !== 'undefined' && ModalHandler.success) {
              ModalHandler.success('Datos copiados al portapapeles');
            }
          } else {
            const ta = document.createElement('textarea');
            ta.value = text; document.body.appendChild(ta); ta.select();
            document.execCommand('copy'); ta.remove();
          }
        } catch (e) {
          console.warn('No se pudo copiar:', e);
        }
      });
    }

    if (btnCsv) {
      btnCsv.addEventListener('click', () => {
        // Mantener sesión activa justo antes de descargar CSV
        try { if (window.sessionManager && typeof window.sessionManager.keepSessionAlive === 'function') { window.sessionManager.keepSessionAlive(); } } catch (_) {}
        download('bitacora_usuarios.csv', toCSV(), 'text/csv;charset=utf-8');
      });
    }
  }
})();