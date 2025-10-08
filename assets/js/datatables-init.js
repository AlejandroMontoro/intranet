function initDataTable(selector) {
  // Verificar si jQuery y DataTables están disponibles
  if (typeof $ === 'undefined' || typeof $.fn.DataTable === 'undefined') {
    console.warn('jQuery o DataTables no están disponibles');
    return;
  }
  
  $(selector).DataTable({
    responsive: true,
    dom: 'Bfrtip',
    buttons: ['copy', 'csv', 'excel', 'pdf', 'print'],
    processing: true,
    language: {
      url: window.BASE_URL + 'assets/libs/datatables/i18n/es-ES.json',
      processing: '<div class="d-flex justify-content-center align-items-center"><div class="spinner-border text-primary me-2" role="status"><span class="visually-hidden">Cargando...</span></div>Cargando datos...</div>'
    }
  });
}