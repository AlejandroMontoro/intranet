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
    dom: 'lfrtip',
    pageLength: 10,
    processing: true,
    language: {
      url: window.BASE_URL + 'assets/libs/datatables/i18n/es-ES.json',
      processing: '<div class="d-flex justify-content-center align-items-center"><div class="spinner-border text-primary me-2" role="status"><span class="visually-hidden">Cargando...</span></div>Cargando datos...</div>'
    }
  };
  
  // Combinar configuración por defecto con opciones personalizadas
  const config = Object.assign({}, defaultConfig, options);
  
  // Inicializar DataTable
  return $(selector).DataTable(config);
}

// Exposición global de la función
window.initDataTable = initDataTable;