// Normalizar BASE_URL para asegurar barra final y evitar rutas incorrectas
if (typeof window !== 'undefined') {
  var __baseRaw = window.BASE_URL || '/';
  window.BASE_URL = __baseRaw.endsWith('/') ? __baseRaw : (__baseRaw + '/');
}

function initDataTable(selector, options = {}) {
  // Verificar si jQuery y DataTables están disponibles
  if (typeof $ === 'undefined' || typeof $.fn.DataTable === 'undefined') {
    console.warn('jQuery o DataTables no están disponibles');
    return null;
  }
  
  // Destruir tabla existente si existe
  if ($.fn.DataTable.isDataTable(selector)) {
    $(selector).DataTable().destroy();
  }
  
  // Configuración por defecto
  const defaultConfig = {
    responsive: true,
    autoWidth: false,
    dom: 'lfrtip',
    pageLength: 10,
    processing: true,
    language: {
      url: window.BASE_URL + 'assets/libs/datatables/i18n/es-ES.json',
      processing: '<div class="d-flex justify-content-center align-items-center"><div class="spinner-border text-primary me-2" role="status"><span class="visually-hidden">Cargando...</span></div>Cargando datos...</div>'
    }
  };
  
  // Si el usuario pasa botones y el plugin Buttons está disponible, ajustar DOM
  const hasButtonsRequested = options && Array.isArray(options.buttons) && options.buttons.length > 0;
  const buttonsAvailable = typeof $.fn.dataTable !== 'undefined' && $.fn.dataTable.Buttons;

  // Copia superficial primero
  const config = Object.assign({}, defaultConfig, options);
  if (hasButtonsRequested && buttonsAvailable) {
    // Insertar bloque de botones en el DOM sin romper el estándar
    // Mantener orden de controles: length, Buttons, filter, table, info, pagination
    config.dom = 'lBfrtip';
  } else if (hasButtonsRequested && !buttonsAvailable) {
    console.warn('DataTables Buttons no está disponible; los botones de exportación serán ignorados.');
    // Eliminar buttons para evitar errores en DataTables
    delete config.buttons;
  }
  
  // Inicializar DataTable
  return $(selector).DataTable(config);
}

// Exposición global de la función
window.initDataTable = initDataTable;