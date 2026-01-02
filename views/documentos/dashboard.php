<?php
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../../config/config.php';
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Recuperar datos de sesión soportando estructura antigua y nueva
$userData = isset($_SESSION['user_data']) ? $_SESSION['user_data'] : [];
// Asegurar que rol_id esté disponible
if (!isset($userData['rol_id']) && isset($_SESSION['rol_id'])) {
    $userData['rol_id'] = $_SESSION['rol_id'];
}
// Asegurar que id_usuario esté disponible
if (!isset($userData['id_usuario']) && isset($_SESSION['user_id'])) {
    $userData['id_usuario'] = $_SESSION['user_id'];
}
?>
<script>
    window.user_data = <?php echo json_encode($userData); ?>;
</script>

<style>
    :root {
      --bs-body-bg: #f8f9fa;
      --primary-color: #0f172a;
      --accent-color: #3b82f6;
      --header-height: 60px; /* Altura estimada del header del core */
    }
    /* Note: Body styles removed as they should be handled by the main layout */
    
    /* Utilities */
    .text-balance { text-wrap: balance; }
    .fw-semibold { font-weight: 600 !important; }
    
    /* Glassmorphism Header */
    .glass-header {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border-bottom: 1px solid rgba(226, 232, 240, 0.8);
      transition: all 0.3s ease;
      position: sticky;
      top: var(--header-height, 60px); /* Adjusted to account for main navbar */
      z-index: 1020;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }

    /* Filter Pills */
    .filter-bar { overflow-x: auto; -webkit-overflow-scrolling: touch; scrollbar-width: none; padding: 0.5rem 0; }
    .filter-bar::-webkit-scrollbar { display: none; }
    .filter-chip { 
      white-space: nowrap; border-radius: 50rem; padding: 0.5rem 1.25rem; font-size: 0.875rem; font-weight: 500;
      border: 1px solid #e2e8f0; background: white; color: #64748b; transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
      display: flex; align-items: center; gap: 0.5rem;
    }
    .filter-chip:hover { background: #f8fafc; color: #1e293b; border-color: #cbd5e1; transform: translateY(-1px); }
    .filter-chip.active { 
      background: var(--primary-color); color: white; border-color: var(--primary-color); 
      box-shadow: 0 4px 6px -1px rgba(15, 23, 42, 0.15), 0 2px 4px -1px rgba(15, 23, 42, 0.1); 
    }
    
    .badge-new {
        background-color: #ef4444; color: white; font-size: 0.7rem; padding: 0.15rem 0.5rem; border-radius: 1rem; font-weight: 700;
    }

    /* Zone Separation */
    .dashboard-zone {
        position: relative;
        padding: 2rem;
        background: white;
        border-radius: 1.5rem;
        border: 1px solid #f1f5f9;
        margin-bottom: 2rem;
    }
    .zone-label {
        position: absolute;
        top: -12px;
        left: 2rem;
        background: var(--primary-color);
        color: white;
        padding: 0.25rem 1rem;
        border-radius: 0.5rem;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    .zone-header {
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .zone-title { font-size: 1.25rem; font-weight: 700; color: #1e293b; }
    .zone-subtitle { font-size: 0.875rem; color: #64748b; }

    /* Stats Cards */
    .stat-card {
      background: white; border: 1px solid rgba(0,0,0,0.04); border-radius: 1rem; padding: 1.5rem;
      box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05); transition: transform 0.2s;
    }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-icon {
      width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center;
      font-size: 1.5rem; margin-bottom: 1rem;
    }

    /* Document Cards */
    .doc-card { 
      background: white; border: 1px solid rgba(226, 232, 240, 0.8); border-radius: 1rem; overflow: hidden; 
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); height: 100%; position: relative;
    }
    .doc-card:hover { 
      transform: translateY(-6px); 
      box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.05), 0 10px 10px -5px rgba(0, 0, 0, 0.02); 
      border-color: rgba(59, 130, 246, 0.3);
    }
    .doc-thumb-container { position: relative; padding-top: 56.25%; background: #f1f5f9; overflow: hidden; }
    .doc-thumb { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s; }
    .doc-card:hover .doc-thumb { transform: scale(1.05); }

    .gallery-tile { position: relative; width: 100%; padding-top: 100%; border-radius: 0.75rem; overflow: hidden; background: #f1f5f9; border: 1px solid rgba(226, 232, 240, 0.8); cursor: pointer; }
    .gallery-tile img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .gallery-tile:hover img { transform: scale(1.03); transition: transform 0.25s ease; }
    .gallery-overlay { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0) 40%, rgba(0,0,0,0.55) 100%); opacity: 0; transition: opacity 0.2s ease; }
    .gallery-tile:hover .gallery-overlay { opacity: 1; }
    .gallery-label { position: absolute; left: 10px; bottom: 10px; right: 10px; color: #fff; font-weight: 700; font-size: 0.75rem; text-shadow: 0 2px 6px rgba(0,0,0,0.35); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    .video-panel { position: relative; height: 360px; border-radius: 1rem; overflow: hidden; background: #0b1220; }
    .video-panel .carousel,
    .video-panel .carousel-inner,
    .video-panel .carousel-item { height: 100%; }
    .video-panel video,
    .video-panel iframe { width: 100%; height: 100%; border: 0; display: block; }
    
    .type-badge {
      position: absolute; top: 12px; right: 12px; padding: 4px 10px; border-radius: 6px;
      font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;
      background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(4px);
      box-shadow: 0 2px 4px rgba(0,0,0,0.1); z-index: 2;
    }
    
    .doc-card-body { padding: 1.5rem; }
    .doc-title { font-size: 1rem; font-weight: 600; color: #1e293b; line-height: 1.5; margin-bottom: 0.5rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 3rem; }
    .doc-meta { font-size: 0.85rem; color: #64748b; display: flex; align-items: center; gap: 0.5rem; }
    
    /* Section Headers */
    .section-header { display: flex; align-items: center; margin-bottom: 2rem; margin-top: 1rem; }
    .section-title { font-size: 1.5rem; font-weight: 700; color: #1e293b; letter-spacing: -0.025em; }
    .section-line { flex-grow: 1; height: 2px; background: #f1f5f9; margin-left: 1.5rem; border-radius: 2px; }

    /* Table */
    .table-modern { background: white; border-radius: 1rem; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05); border: 1px solid #e2e8f0; }
    .table-modern thead th { background: #f8fafc; color: #64748b; font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.05em; border-bottom: 1px solid #e2e8f0; padding: 1.25rem 1rem; }
    .table-modern tbody td { padding: 1.25rem 1rem; vertical-align: middle; border-bottom: 1px solid #f1f5f9; font-size: 0.95rem; color: #334155; }
    .table-modern tbody tr:last-child td { border-bottom: none; }
    .table-modern tbody tr:hover { background: #f8fafc; }

    /* Skeleton Loader */
    .skeleton { background: #e2e8f0; border-radius: 4px; animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
    @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: .5; } }
    
    /* Timeline */
    .timeline-container { position: relative; padding-left: 2rem; border-left: 2px solid #e2e8f0; margin-left: 1rem; }
    .timeline-item { position: relative; margin-bottom: 2rem; }
    .timeline-dot { 
        position: absolute; left: -2.6rem; top: 0; width: 1.2rem; height: 1.2rem; border-radius: 50%; 
        background: var(--accent-color); border: 3px solid white; box-shadow: 0 0 0 2px #e2e8f0; 
    }
    .timeline-date { font-size: 0.85rem; font-weight: 600; color: #64748b; margin-bottom: 0.5rem; }
    
    /* Masonry */
    .masonry-grid { column-count: 1; column-gap: 1.5rem; }
    @media (min-width: 768px) { .masonry-grid { column-count: 2; } }
    @media (min-width: 992px) { .masonry-grid { column-count: 3; } }
    .masonry-item { break-inside: avoid; margin-bottom: 1.5rem; }
    
    /* Kanban */
    .kanban-container { display: flex; gap: 1.5rem; overflow-x: auto; padding-bottom: 1rem; scroll-behavior: smooth; }
    .kanban-column { min-width: 300px; max-width: 300px; flex-shrink: 0; background: #f8fafc; border-radius: 1rem; padding: 1rem; border: 1px solid #e2e8f0; }
    .kanban-header { font-weight: 700; color: #1e293b; margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center; }
    
    /* Tree View */
    .tree-view ul { list-style: none; padding-left: 1.5rem; }
    .tree-view li { margin-bottom: 0.5rem; position: relative; }
    .tree-view .folder-toggle { cursor: pointer; display: flex; align-items: center; gap: 0.5rem; color: #475569; font-weight: 500; transition: color 0.2s; }
    .tree-view .folder-toggle:hover { color: var(--accent-color); }
    
    /* Calendar (Agenda) */
    .calendar-day { display: flex; gap: 1rem; padding: 1rem; border-bottom: 1px solid #f1f5f9; }
    .calendar-date { flex-shrink: 0; width: 60px; text-align: center; }
    .calendar-day-num { font-size: 1.5rem; font-weight: 700; line-height: 1; color: var(--primary-color); }
    .calendar-day-month { font-size: 0.75rem; text-transform: uppercase; font-weight: 600; color: #64748b; }
    .calendar-events { flex-grow: 1; }

    /* Wiki */
    .wiki-article { max-width: 800px; margin: 0 auto; background: white; padding: 3rem; border-radius: 1px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
    .wiki-title { font-size: 2rem; font-weight: 800; color: #1e293b; margin-bottom: 1rem; border-bottom: 2px solid #f1f5f9; padding-bottom: 1rem; }
    .wiki-meta { font-size: 0.875rem; color: #64748b; margin-bottom: 2rem; font-style: italic; }

    /* Custom Scrollbar */
    ::-webkit-scrollbar { width: 8px; height: 8px; }
    ::-webkit-scrollbar-track { background: #f1f5f9; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
</style>

  <!-- LOADER OVERLAY -->
  <div id="mainLoader" class="position-fixed top-0 start-0 w-100 h-100 bg-white d-flex flex-column align-items-center justify-content-center" style="z-index: 9999; transition: opacity 0.5s;">
    <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;"></div>
    <div class="text-muted fw-medium animate-pulse"><?php echo getMsg('views.documentos.dashboard.loading', 'Cargando portal documental...'); ?></div>
  </div>

  <!-- ENCABEZADO -->
  <div class="bg-white pt-3 pb-3">
    <div class="container-fluid px-4 px-lg-5">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center">
          <div class="bg-primary bg-opacity-10 p-2 rounded-3 me-3 text-primary">
            <i class="bi bi-grid-1x2-fill fs-4"></i>
          </div>
          <div>
            <h5 class="mb-0 fw-bold text-dark"><?php echo getMsg('views.documentos.dashboard.title', 'Portal Documental'); ?></h5>
            <div class="small text-muted"><?php echo getMsg('views.documentos.dashboard.subtitle', 'Gestión centralizada de archivos'); ?></div>
          </div>
        </div>

        <div class="d-flex align-items-center gap-3 flex-grow-1 justify-content-end">
          <div class="input-group" style="max-width: 400px;">
            <span class="input-group-text bg-white border-end-0 ps-3"><i class="bi bi-search text-muted"></i></span>
            <input id="buscarInput" type="search" class="form-control border-start-0 ps-2 py-2" placeholder="<?php echo getMsg('views.documentos.dashboard.searchPlaceholder', 'Buscar documentos, normativas...'); ?>" style="box-shadow:none;">
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- STICKY NAV -->
  <div class="glass-header sticky-top">
    <div class="container-fluid px-4 px-lg-5">
      <div class="d-flex align-items-center py-3">
        <div class="fw-bold me-4 text-dark small text-uppercase tracking-wider d-none d-md-block"><?php echo getMsg('views.documentos.dashboard.filters', 'Filtros:'); ?></div>
        <div class="filter-bar d-flex gap-2 flex-grow-1" id="carpetasFilterBar">
          <!-- Pills dinámicos -->
        </div>
      </div>
    </div>
  </div>

  <!-- CONTENIDO PRINCIPAL -->
  <main class="container-fluid px-4 px-lg-5 py-4">
    <section class="dashboard-zone border-0 bg-transparent p-0">
      <div class="dashboard-zone mb-4 bg-white">
        <div class="zone-label bg-warning text-dark"><i class="bi bi-star-fill me-1"></i><?php echo getMsg('views.documentos.dashboard.zone.carousel', 'Carrusel'); ?></div>
        <div id="destacadosContainer" style="display:none;">
          <div id="carouselDestacados" class="carousel slide rounded-4 overflow-hidden" data-bs-ride="carousel" data-bs-interval="8000" data-bs-pause="hover">
            <div class="carousel-inner"></div>
            <button class="carousel-control-prev" type="button" data-bs-target="#carouselDestacados" data-bs-slide="prev">
              <span class="carousel-control-prev-icon"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#carouselDestacados" data-bs-slide="next">
              <span class="carousel-control-next-icon"></span>
            </button>
          </div>
        </div>
        <div id="noDestacadosMsg" class="text-center py-5 text-muted d-none">
          <i class="bi bi-bookmark-star fs-1 d-block mb-2 opacity-25"></i>
          <?php echo getMsg('views.documentos.dashboard.noFeatured', 'No hay documentos destacados'); ?>
        </div>
      </div>

      <div class="row g-4 mb-4">
        <div class="col-lg-6">
          <div class="dashboard-zone h-100 mb-0 bg-white">
            <div class="zone-label bg-info text-dark"><i class="bi bi-images me-1"></i><?php echo getMsg('views.documentos.dashboard.zone.images', 'Imágenes'); ?></div>
            <div id="presentacionImagenes" style="display:none;">
              <div class="row g-2" id="imagenesGrid"></div>
            </div>
            <div id="noImagenesMsg" class="text-center py-5 text-muted d-none">
              <i class="bi bi-image fs-1 d-block mb-2 opacity-25"></i>
              <?php echo getMsg('views.documentos.dashboard.noImages', 'No hay imágenes'); ?>
            </div>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="dashboard-zone h-100 mb-0 bg-white">
            <div class="zone-label bg-primary"><i class="bi bi-play-circle me-1"></i><?php echo getMsg('views.documentos.dashboard.zone.videos', 'Videos'); ?></div>
            <div id="presentacionVideosCarousel" class="video-panel" style="display:none;">
              <div id="carouselVideos" class="carousel slide h-100" data-bs-ride="carousel" data-bs-interval="12000" data-bs-pause="hover">
                <div class="carousel-indicators" id="carouselVideosIndicators"></div>
                <div class="carousel-inner" id="carouselVideosInner"></div>
                <button class="carousel-control-prev" type="button" data-bs-target="#carouselVideos" data-bs-slide="prev">
                  <span class="carousel-control-prev-icon"></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#carouselVideos" data-bs-slide="next">
                  <span class="carousel-control-next-icon"></span>
                </button>
              </div>
            </div>
            <div id="noVideosMsg" class="text-center py-5 text-muted d-none">
              <i class="bi bi-play-btn fs-1 d-block mb-2 opacity-25"></i>
              <?php echo getMsg('views.documentos.dashboard.noVideos', 'No hay videos'); ?>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <div class="col-lg-2">
          <div class="dashboard-zone h-100 mb-0 bg-white">
            <div class="zone-label bg-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i><?php echo getMsg('views.documentos.dashboard.zone.expiring', 'Próximos a Vencer'); ?></div>
            <div class="list-group list-group-flush" id="vencimientosUl"></div>
            <div id="noVencimientosMsg" class="text-center py-5 text-muted d-none">
              <i class="bi bi-check2-circle fs-1 d-block mb-2 opacity-25"></i>
              <?php echo getMsg('views.documentos.dashboard.noAlerts', 'Sin alertas'); ?>
            </div>
          </div>
        </div>
        <div class="col-lg-10">
          <div class="dashboard-zone h-100 mb-0 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
              <div>
                <div class="zone-title mb-1"><?php echo getMsg('views.documentos.dashboard.fileList.title', 'Listado de Archivos'); ?></div>
                <div class="zone-subtitle"><?php echo getMsg('views.documentos.dashboard.fileList.subtitle', 'Cambia la vista a Listado, Tabla o Explorador jerárquico'); ?></div>
              </div>
              <div class="btn-group btn-group-sm" role="group" aria-label="Vista de archivos">
                <button id="btnVistaListado" type="button" class="btn btn-outline-primary active"><?php echo getMsg('views.documentos.dashboard.view.list', 'Listado'); ?></button>
                <button id="btnVistaTabla" type="button" class="btn btn-outline-primary"><?php echo getMsg('views.documentos.dashboard.view.table', 'Tabla'); ?></button>
                <button id="btnVistaExplorador" type="button" class="btn btn-outline-primary"><?php echo getMsg('views.documentos.dashboard.view.explorer', 'Explorador'); ?></button>
              </div>
            </div>

            <div id="mainViewListado">
              <div class="list-group list-group-flush" id="listadoArchivosUl"></div>
            </div>

            <div id="mainViewTabla" class="d-none">
              <div class="table-modern table-responsive">
                <table class="table mb-0" id="tablaArchivosTable">
                  <thead>
                    <tr>
                      <th><?php echo getMsg('generales.tabla.id', 'ID'); ?></th>
                      <th><?php echo getMsg('views.documentos.dashboard.table.document', 'Documento'); ?></th>
                      <th><?php echo getMsg('views.documentos.dashboard.table.type', 'Tipo'); ?></th>
                      <th><?php echo getMsg('views.documentos.dashboard.table.folder', 'Carpeta'); ?></th>
                      <th><?php echo getMsg('views.documentos.dashboard.table.validity', 'Vigencia'); ?></th>
                      <th class="text-end"><?php echo getMsg('generales.tabla.acciones', 'Acciones'); ?></th>
                    </tr>
                  </thead>
                  <tbody id="tablaArchivos"></tbody>
                </table>
              </div>
            </div>

            <div id="mainViewExplorador" class="d-none">
              <div id="presentacionTree">
                <div class="card p-4 border-0 shadow-sm" id="treeDocs"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

  </main>

  <!-- MODALES -->
  <div class="modal fade" id="visorUniversal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-fullscreen-md-down">
      <div class="modal-content border-0 shadow-lg rounded-4">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold"><?php echo getMsg('views.documentos.dashboard.modal.preview', 'Vista Previa'); ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-0" style="height: 85vh;">
            <!-- Contenedor para Iframe/Embed -->
            <div id="visorEmbedContainer" class="w-100 h-100 d-none">
                <iframe id="visorIframe" class="w-100 h-100 border-0" allowfullscreen></iframe>
            </div>
            
            <!-- Fallback para Office Local -->
            <div id="visorFallback" class="w-100 h-100 d-none d-flex flex-column align-items-center justify-content-center text-center bg-light p-4">
                <i class="bi bi-file-earmark-text display-1 text-secondary mb-3 opacity-50">
                </i>
                <h4 class="fw-bold text-dark mb-2"><?php echo getMsg('views.documentos.dashboard.modal.preview_unavailable', 'Vista previa no disponible'); ?></h4>
                <p class="text-muted mb-4" id="visorFallbackMsg">
                    La vista previa online de Microsoft requiere que el sitio sea público.<br>
                    Como estás en una red local, no se puede usar el visor externo.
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
                    <?php echo getMsg('views.documentos.dashboard.video.no_support', 'Tu navegador no soporta la reproducción de video.'); ?>
                </video>
            </div>
        </div>
      </div>
    </div>
  </div>

  <!-- SCRIPTS -->
  <script>
    (function(){
    if (!window.__docDashboardBound__) { window.__docDashboardBound__ = true; }
    var __baseRaw = window.BASE_URL || '/';
    window.BASE_URL = __baseRaw.endsWith('/') ? __baseRaw : (__baseRaw + '/');
    var BASE = window.BASE_URL;
    
    // APIs
    var docAPI = BASE + 'controllers/DocumentosController.php';
    
    // Localization
    const I18N = {
        ver: "<?php echo getMsg('views.documentos.dashboard.btn.ver', 'Ver'); ?>",
        ver_documento: "<?php echo getMsg('views.documentos.dashboard.btn.ver_documento', 'Ver Documento'); ?>",
        ver_detalle: "<?php echo getMsg('views.documentos.dashboard.btn.ver_detalle', 'Ver Detalle'); ?>",
        ver_evento: "<?php echo getMsg('views.documentos.dashboard.btn.ver_evento', 'Ver Evento'); ?>",
        explorar: "<?php echo getMsg('views.documentos.dashboard.btn.explorar', 'Explorar'); ?>",
        leer_documento: "<?php echo getMsg('views.documentos.dashboard.btn.leer_documento', 'Leer Documento'); ?>",
        reproducir: "<?php echo getMsg('views.documentos.dashboard.btn.reproducir', 'Reproducir'); ?>",
        visitar: "<?php echo getMsg('views.documentos.dashboard.btn.visitar', 'Visitar'); ?>",
        descargar_abrir: "<?php echo getMsg('views.documentos.dashboard.btn.descargar_abrir', 'Descargar / Abrir'); ?>",
        sin_descripcion: "<?php echo getMsg('views.documentos.dashboard.msg.sin_descripcion', 'Sin descripción'); ?>",
        sin_descripcion_detallada: "<?php echo getMsg('views.documentos.dashboard.msg.sin_descripcion_detallada', 'Sin descripción detallada.'); ?>",
        sin_carpeta: "<?php echo getMsg('views.documentos.dashboard.msg.sin_carpeta', 'Sin carpeta'); ?>",
        todo: "<?php echo getMsg('views.documentos.dashboard.filter.todo', 'Todo'); ?>",
        general: "<?php echo getMsg('views.documentos.dashboard.filter.general', 'General'); ?>",
        explorador_documentos: "<?php echo getMsg('views.documentos.dashboard.title.explorador', 'Explorador de Documentos'); ?>",
        carpeta: "<?php echo getMsg('views.documentos.dashboard.title.carpeta', 'Carpeta'); ?>",
        doc: "<?php echo getMsg('views.documentos.dashboard.type.doc', 'Doc'); ?>",
        documento_destacado: "<?php echo getMsg('views.documentos.dashboard.label.destacado', 'Documento Destacado'); ?>",
        publicado_el: "<?php echo getMsg('views.documentos.dashboard.label.publicado_el', 'Publicado el'); ?>",
        en: "<?php echo getMsg('views.documentos.dashboard.label.en', 'en'); ?>",
        adjunto: "<?php echo getMsg('views.documentos.dashboard.label.adjunto', 'Adjunto'); ?>",
        vence: "<?php echo getMsg('views.documentos.dashboard.label.vence', 'Vence:'); ?>",
        vigencia: "<?php echo getMsg('views.documentos.dashboard.label.vigencia', 'Vigencia:'); ?>",
        popup: "<?php echo getMsg('views.documentos.dashboard.label.popup', 'POPUP'); ?>",
        error_cargar: "<?php echo getMsg('views.documentos.dashboard.error.cargar', 'Error al cargar datos'); ?>",
        fallback_office_local: "<?php echo getMsg('views.documentos.dashboard.msg.fallback_office_local', 'La vista previa online de Microsoft requiere que el sitio sea público.<br>Como estás en una red local ({host}), no se puede usar el visor externo.<br><small class=\'text-muted\'>El archivo se descargará o abrirá según la configuración de tu equipo.</small>'); ?>"
    };
    
    var rolId = (window.user_data && window.user_data.rol_id) ? parseInt(window.user_data.rol_id) : null;

    // Helpers
    function postJSON(url, body){
      return fetch(url, { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: new URLSearchParams(body) })
        .then(r => r.json()).catch(e => ({success:false, message:String(e)}));
    }
    function isPDF(p){ return /\.pdf(\?.*)?$/i.test(String(p||'')); }
    function isImage(p){ return /\.(png|jpg|jpeg|gif|webp)(\?.*)?$/i.test(String(p||'')); }
    function isOffice(p){ return /\.(docx?|xlsx?|pptx?)(\?.*)?$/i.test(String(p||'')); }
    function isVideo(p){ return /\.(mp4|mov|m4v|webm|ogg)(\?.*)?$/i.test(String(p||'')); }
    function extFromName(n){ const parts = String(n||'').split('.'); return parts.length>1 ? parts.pop().toUpperCase() : 'DOC'; }
    function formatDate(d){ if(!d) return '—'; return new Date(d).toLocaleDateString('es-ES', { year:'numeric', month:'short', day:'numeric' }); }
    function norm(s){ return String(s||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,''); }
    function resolveSrc(p){
      const s0 = String(p||'').replace(/\\/g,'/');
      if(s0.startsWith('local:')) return s0;
      if(s0.startsWith('data:')) return s0;
      if(/^https?:\/\//i.test(s0) || s0.startsWith('//')) return s0;
      return BASE + s0.replace(/^\/+/,'');
    }
    
    // Estado Global
    const state = { documentos: [], carpetas: [], maps: {}, vistos: [], ui: { mainView: 'listado' } };
    let currentCarpeta = 'all';

    // UI Elements
    const loader = document.getElementById('mainLoader');
    
    // Template Computer
    function computeTemplateKey(name){ 
      const n = norm(name); 
      if(n.includes('carrusel')) return 'carousel'; 
      if(n.includes('banner')) return 'banner';
      if(n.includes('video')) return 'multimedia'; 
      if(n.includes('popup')) return 'popup';
      if(n.includes('lista')) return 'simple_list'; 
      if(n.includes('tabla')) return 'table';
      if(n.includes('acordeon')) return 'accordion';
      if(n.includes('arbol')) return 'tree';
      if(n.includes('timeline')) return 'timeline';
      if(n.includes('calendario')) return 'calendar';
      if(n.includes('masonry')) return 'masonry';
      if(n.includes('kanban')) return 'kanban';
      if(n.includes('wiki')) return 'wiki';
      return 'card'; 
    }

    function getDocCarpetaKey(d){
      // Preferir ID de carpeta si existe
      if (d?.id_carpeta && d.id_carpeta !== '0') return String(d.id_carpeta);
      
      const carp = String(d?.carpeta || '').trim();
      if (carp) return carp;
      
      const tipo = String(d?.tipo || '').trim();
      if (tipo) return tipo;
      
      return 'General';
    }

    function isExcludedFromDashboard(d){
      return false;
    }

    function computeCarpetasFromDocs(){
      const map = new Map();
      (state.documentos || []).forEach(d => {
        if (!d) return;
        const key = getDocCarpetaKey(d);
        if (!map.has(key)) {
            let nombre = key;
            // Si la llave es el ID y tenemos el nombre en el doc, usarlo
            if (String(d.id_carpeta) === String(key) && d.carpeta) {
                nombre = d.carpeta;
            } else if (String(d.tipo) === String(key)) {
                nombre = d.tipo; // Fallback a tipo si se usó como llave
            }
            map.set(key, { id_carpeta: key, nombre: nombre });
        }
      });
      state.carpetas = Array.from(map.values()).sort((a,b) => norm(a.nombre).localeCompare(norm(b.nombre)));
    }

    // Inicialización
    function initMaps(){
      state.maps.docById = {};
      state.maps.carpById = {};
      state.maps.templateByPresId = {};
      state.documentos.forEach(d => { if (d && d.id_documento) state.maps.docById[d.id_documento] = d; });
      (state.carpetas || []).forEach(s => { if (s && s.id_carpeta) state.maps.carpById[s.id_carpeta] = s; });
    }

    // Carga de Datos
    async function loadData(){
      try {
        const [docs] = await Promise.all([
          postJSON(docAPI, {accion:'listar'})
        ]);
        
        state.documentos = (docs.data && docs.data.docs && Array.isArray(docs.data.docs)) ? docs.data.docs : (Array.isArray(docs.data) ? docs.data : []);
        state.vistos = (docs.data && docs.data.vistos && Array.isArray(docs.data.vistos)) ? docs.data.vistos : [];
        computeCarpetasFromDocs();
        initMaps();
        updateStats();
        renderAll(null);
        
        // Ocultar loader
        if(loader) {
          loader.style.opacity = '0';
          setTimeout(() => loader.remove(), 500);
        }
        
      } catch(e) { console.error(e); if(loader) loader.innerHTML = '<div class="text-danger">Error al cargar datos</div>'; }
    }

    function updateStats(){
      const visibleDocs = (state.documentos || []).filter(d => d);
      const elTotal = document.getElementById('statTotalDocs');
      if(elTotal) elTotal.textContent = visibleDocs.length;
      
      // Nuevos 30 dias
      const now = new Date();
      const thirtyDaysAgo = new Date(now.setDate(now.getDate() - 30));
      const newDocs = visibleDocs.filter(d => new Date(d.fecha_alta) >= thirtyDaysAgo).length;
      const elNew = document.getElementById('statNewDocs');
      if(elNew) elNew.textContent = newDocs;
      
      // Por vencer 15 dias
      const today = new Date();
      const warningDate = new Date(today.setDate(today.getDate() + 15));
      const expiring = visibleDocs.filter(d => {
        if(!d.fecha_vigencia) return false;
        const v = new Date(d.fecha_vigencia);
        return v >= new Date() && v <= warningDate;
      }).length;
      const elExp = document.getElementById('statExpiring');
      if(elExp){
        elExp.textContent = expiring;
        if(expiring > 0) elExp.classList.add('text-danger');
      }
    }

    // Filtrado y Agrupación
    function matchesQueryDoc(q, d){ 
      if (!q) return true; 
      const nq = norm(q); 
      const fields = [ d && d.nombre_portal, d && d.nombre_original, d && d.nombre, d && d.descripcion, d && d.tipo, d && d.carpeta ]; 
      for (var i=0;i<fields.length;i++){ var f = fields[i]; if (f && norm(f).includes(nq)) return true; } 
      return false; 
    }

    function filterGroupedByQuery(grouped, q){ 
      if (!q) return grouped; 
      const out = {}; 
      Object.keys(grouped).forEach(function(k){ 
        const arr = (grouped[k]||[]).filter(function(it){ return matchesQueryDoc(q, it.doc); }); 
        if (arr.length) out[k] = arr; 
      }); 
      return out; 
    }

    function filterByCarpeta(list){
      if(currentCarpeta === 'all') return list;
      return list.filter(item => {
        const cid = item?.carpetaKey || item?.it?.carpetaKey || getDocCarpetaKey(item?.doc || item?.it?.doc);
        return String(cid) === String(currentCarpeta);
      });
    }

    function groupByPresentation(){
      const grouped = {};
      (state.documentos || []).forEach(d => {
        if (!d) return;
        const carpetaKey = getDocCarpetaKey(d);
        const key = carpetaKey || 'General';
        if(!grouped[key]) grouped[key] = [];
        grouped[key].push({ doc: d, carpetaKey: key });
      });
      return grouped;
    }

    // Renderers
    function isNew(doc) {
        if (!doc || !doc.fecha_alta) return false;
        
        // Si ya fue visto, no es nuevo para el usuario
        if (state.vistos.includes(parseInt(doc.id_documento))) return false;

        const d = new Date(doc.fecha_alta);
        const now = new Date();
        const diff = now - d;
        return diff < (7 * 24 * 60 * 60 * 1000); // 7 days
    }

    function renderCarpetas(){
      const el = document.getElementById('carpetasFilterBar');
      if(!el) return;

      // Helper to count new
      const getNewCount = (sid) => {
          let c = 0;
          const countedDocs = new Set();
          
          (state.documentos || []).forEach(d => {
              if (!d || isExcludedFromDashboard(d)) return;
              if (countedDocs.has(d.id_documento)) return;
              if(!isNew(d)) return;
              const docSid = getDocCarpetaKey(d);
              if (sid === 'all' || String(docSid) === String(sid)) {
                  c++;
                  countedDocs.add(d.id_documento);
              }
          });
          return c;
      };

      const totalNew = getNewCount('all');

      let html = `<button class="filter-chip ${currentCarpeta==='all'?'active':''}" data-id="all">
        ${I18N.todo} ${totalNew > 0 ? `<span class="badge-new">${totalNew}</span>` : ''}
      </button>`;
      
      state.carpetas.forEach(s => {
        const active = String(currentCarpeta) === String(s.id_carpeta) ? 'active' : '';
        const count = getNewCount(s.id_carpeta);
        html += `<button class="filter-chip ${active}" data-id="${s.id_carpeta}">
            ${s.nombre}
            ${count > 0 ? `<span class="badge-new">${count}</span>` : ''}
        </button>`;
      });
      el.innerHTML = html;
      
      // Update Library Title
      const libTitle = document.getElementById('libraryTitle');
      if(libTitle) {
          if(currentCarpeta === 'all') libTitle.textContent = I18N.explorador_documentos;
          else {
              const s = state.maps.carpById[currentCarpeta];
              libTitle.textContent = s ? s.nombre : String(currentCarpeta || I18N.carpeta);
          }
      }
    }

    function renderGridVisuales(grouped){
      const el = document.getElementById('gridVisuales');
      if(!el) return;
      const list = [];
      Object.keys(grouped).forEach(k => {
        const tpl = state.maps.templateByPresId[k] || 'card';
        if(tpl === 'carousel' || tpl === 'banner') return;
 
        (grouped[k]||[]).forEach(it => {
           const src = BASE + (it.doc.ruta_fisica||'').replace(/^\/+/,'');
           // Incluir si es imagen O si es POPUP (aunque no sea imagen, para mostrarlo como tarjeta destacada)
           if(isImage(src) || tpl === 'popup') list.push({it, tpl});
        });
      });
      
      const filtered = filterByCarpeta(list.map(x=>x.it)).slice(0,12);
      const container = document.getElementById('presentacionGrid');
      if(container) container.style.display = filtered.length ? '' : 'none';
      
      el.innerHTML = filtered.map(it => {
        const d = it.doc;
        // Recuperar tpl específico para este item
        const tpl = 'card';
        
        const src = BASE + (d.ruta_fisica||'').replace(/^\/+/,'');
        const ext = extFromName(d.nombre_original);
        const carpName = it.carpetaKey || getDocCarpetaKey(d);
        const title = d.nombre_portal || d.nombre_original;
        
        let badgeHtml = `<div class="type-badge text-primary bg-white shadow-sm">${ext}</div>`;
        if(tpl === 'popup'){
            badgeHtml = `<div class="type-badge text-white bg-danger shadow-sm"><i class="bi bi-window-stack me-1"></i>${I18N.popup}</div>`;
        }

        // Si es popup y no es imagen, usar placeholder
        let imgHtml = '';
        if(isImage(src)){
            imgHtml = `<img src="${src}" class="doc-thumb" alt="${title}">`;
        } else {
            imgHtml = `
            <div class="doc-thumb bg-light d-flex align-items-center justify-content-center text-muted">
                <i class="bi bi-file-earmark-text display-4 opacity-50"></i>
            </div>`;
        }
        
        return `
          <div class="col-12 col-md-6 col-lg-3">
            <div class="doc-card">
              ${badgeHtml}
              <div class="doc-thumb-container">
                ${imgHtml}
              </div>
              <div class="doc-card-body">
                <div class="doc-title" title="${title}">${title}</div>
                <div class="doc-meta mb-3"><i class="bi bi-folder2-open"></i> ${carpName}</div>
                <div class="d-flex gap-2">
                  <button class="btn btn-light btn-sm flex-grow-1 text-primary fw-medium" onclick="openPreview('${src}','${isImage(src)?'img':'file'}', ${d.id_documento})">${I18N.ver}</button>
                  <a class="btn btn-light btn-sm text-muted" href="${docAPI}?accion=descargar&id_documento=${d.id_documento}"><i class="bi bi-download"></i></a>
                </div>
              </div>
            </div>
          </div>`;
      }).join('');
    }

    function renderListasSimples(grouped){
        const ul = document.getElementById('listaSimpleUl');
        const container = document.getElementById('presentacionListasSimples');
        if(!ul || !container) return;

        const list = [];
        Object.keys(grouped).forEach(k => {
            const tpl = state.maps.templateByPresId[k];
            if(tpl === 'simple_list'){
                (grouped[k]||[]).forEach(it => list.push(it));
            }
        });

        const filtered = filterByCarpeta(list);
        container.style.display = filtered.length ? '' : 'none';

        ul.innerHTML = filtered.map(it => {
            const d = it.doc;
            const src = BASE + (d.ruta_fisica||'').replace(/^\/+/,'');
            const title = d.nombre_portal || d.nombre_original;
            const type = isPDF(src) ? 'pdf' : (isOffice(src) ? 'office' : 'file');
            
            let icon = 'bi-file-earmark-text';
            if(type === 'pdf') icon = 'bi-file-earmark-pdf text-danger';
            if(type === 'office') icon = 'bi-file-earmark-word text-primary';

            return `
            <li class="list-group-item d-flex align-items-center justify-content-between p-3 hover-bg-light transition-all">
                <div class="d-flex align-items-center gap-3 overflow-hidden">
                    <i class="bi ${icon} fs-4"></i>
                    <div class="text-truncate">
                        <div class="fw-medium text-dark text-truncate">${title}</div>
                        <div class="small text-muted">${d.descripcion || I18N.sin_descripcion}</div>
                    </div>
                </div>
                <div class="flex-shrink-0 ms-3">
                     <button class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="openPreview('${src}','${type}', ${d.id_documento})">${I18N.ver}</button>
                </div>
            </li>`;
        }).join('');
    }

    function renderTabla(grouped){
      const tbody = document.getElementById('tablaNormativos');
      if(!tbody) return;
      const list = [];
      Object.keys(grouped).forEach(k => {
        const tpl = state.maps.templateByPresId[k] || 'card';
        const items = grouped[k]||[];
        
        // 1. Tipos explícitos de tabla
        if(['table','normativo','politica'].includes(tpl)){
           items.forEach(it => list.push(it));
        } 
        // 2. Fallback: Tipos genéricos (card) que NO son visuales ni videos ni popups
        else if(tpl === 'card'){
           items.forEach(it => {
               const src = it.doc.ruta_fisica || '';
               if(!isImage(src) && !isVideo(src)) list.push(it);
           });
        }
      });
      
      const filtered = filterByCarpeta(list).slice(0,100);
      const container = document.getElementById('presentacionTabla');
      if(container) container.style.display = filtered.length ? '' : 'none';
      
      tbody.innerHTML = filtered.map(it => {
        const d = it.doc;
        const src = BASE + (d.ruta_fisica||'').replace(/^\/+/,'');
        const type = isPDF(src) ? 'pdf' : (isOffice(src) ? 'office' : 'file');
        const title = d.nombre_portal || d.nombre_original;
        return `
          <tr>
            <td class="text-muted small">#${d.id_documento}</td>
            <td class="fw-medium text-dark">
              <div class="d-flex align-items-center gap-2">
                <i class="bi bi-file-earmark-text text-primary"></i> ${title}
              </div>
            </td>
            <td><span class="badge bg-light text-dark border fw-normal">${d.tipo||I18N.doc}</span></td>
            <td class="text-muted small">${state.maps.carpById[d.id_carpeta]?.nombre || '—'}</td>
            <td class="text-muted small">${formatDate(d.fecha_vigencia)}</td>
            <td class="text-end">
              <button class="btn btn-sm btn-icon text-primary" onclick="openPreview('${src}','${type}', ${d.id_documento})"><i class="bi bi-eye"></i></button>
              <a class="btn btn-sm btn-icon text-secondary" href="${docAPI}?accion=descargar&id_documento=${d.id_documento}"><i class="bi bi-download"></i></a>
            </td>
          </tr>`;
      }).join('');
    }

    function renderDestacados(grouped){
      const elContainer = document.getElementById('destacadosContainer');
      const elMsg = document.getElementById('noDestacadosMsg');
      const elInner = document.querySelector('#carouselDestacados .carousel-inner');
      const carouselEl = document.getElementById('carouselDestacados');
      
      if(!elContainer || !elInner || !carouselEl) return;
      const picks = (state.documentos || [])
        .filter(d => d)
        .filter(d => parseInt(d.destacado || 0) === 1)
        .filter(d => {
          const raw = String(d?.ruta_fisica || '');
          const name = String(d?.nombre_original || '');
          return isImage(raw) || isImage(name);
        })
        .map(d => ({ doc: d, carpetaKey: getDocCarpetaKey(d) }));
      
      const filteredPicks = filterByCarpeta(picks);

      if(filteredPicks.length === 0){ 
          elContainer.style.display = 'none'; 
          if(elMsg) elMsg.classList.remove('d-none');
          return; 
      }
      
      elContainer.style.display = '';
      if(elMsg) elMsg.classList.add('d-none');
      
      elInner.innerHTML = filteredPicks.map((it, idx) => {
        const raw = String(it.doc?.ruta_fisica || '');
        const name = String(it.doc?.nombre_original || '');
        const src = (isImage(raw) || isImage(name)) ? (docAPI + '?accion=descargar&inline=1&id_documento=' + it.doc.id_documento) : resolveSrc(raw);
        const active = idx === 0 ? 'active' : '';
        const title = it.doc.nombre_portal || it.doc.nombre_original;
        return `
          <div class="carousel-item ${active}">
            <img src="${src}" class="d-block w-100" alt="${title}" style="height: 360px; object-fit: cover;">
            <div class="carousel-caption d-none d-md-block p-4 rounded-3 bg-dark bg-opacity-50 backdrop-blur-sm">
              <h5 class="fw-bold mb-1">${title}</h5>
              <p class="small mb-0 opacity-75">${I18N.documento_destacado}</p>
            </div>
          </div>`;
      }).join('');

      const showControls = filteredPicks.length > 1;
      const prevBtn = carouselEl.querySelector('.carousel-control-prev');
      const nextBtn = carouselEl.querySelector('.carousel-control-next');
      if(prevBtn) prevBtn.classList.toggle('d-none', !showControls);
      if(nextBtn) nextBtn.classList.toggle('d-none', !showControls);

      const interval = showControls ? 8000 : false;
      const instance = bootstrap.Carousel.getOrCreateInstance(carouselEl, { interval, ride: showControls ? 'carousel' : false, pause: 'hover', wrap: true, touch: true });
      try { instance.to(0); } catch(e){}
      setTimeout(() => { try { showControls ? instance.cycle() : instance.pause(); } catch(e){} }, 50);
    }

    function renderVideos(grouped){
      const el = document.querySelector('#presentacionVideos .row');
      if(!el) return;
      const list = [];
      Object.keys(grouped).forEach(k => {
        const tpl = state.maps.templateByPresId[k] || 'card';
        // Allow videos from 'multimedia', 'card' AND 'popup' templates to appear here
        if(tpl === 'multimedia' || tpl === 'card' || tpl === 'popup'){
           (grouped[k]||[]).forEach(it => {
             const src = BASE + (it.doc.ruta_fisica||'').replace(/^\/+/,'');
             if(isVideo(src) || /youtube|vimeo/i.test(src)) list.push({it, src});
           });
        }
      });
      
      const filtered = filterByCarpeta(list).slice(0,8);
      const container = document.getElementById('presentacionVideos');
      if(container) container.style.display = filtered.length ? '' : 'none';
      
      el.innerHTML = filtered.map(({it, src}) => {
        const title = it.doc.nombre_portal || it.doc.nombre_original;
        const isLocal = isVideo(src);
        let thumbContent = '';

        if (isLocal) {
            const vSrc = src + (src.includes('?') ? '&' : '?') + 'inline=1';
            thumbContent = `
                <video src="${vSrc}" class="doc-thumb" muted loop onmouseover="this.play()" onmouseout="this.pause();this.currentTime=0;"></video>
                <div class="position-absolute top-50 start-50 translate-middle pe-none">
                    <i class="bi bi-play-circle-fill text-white display-4 opacity-75 drop-shadow"></i>
                </div>
            `;
        } else {
            thumbContent = `
                <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark opacity-50"></div>
                <i class="bi bi-play-circle-fill text-white display-4 position-relative z-2"></i>
            `;
        }

        return `
          <div class="col-12 col-md-6 col-lg-4">
            <div class="doc-card border-0 shadow-sm">
              <div class="doc-thumb-container bg-dark d-flex align-items-center justify-content-center group position-relative overflow-hidden">
                ${thumbContent}
              </div>
              <div class="doc-card-body">
                <div class="doc-title mb-2">${title}</div>
                <button class="btn btn-primary w-100 btn-sm rounded-pill" onclick="playVideo('${src}', ${it.doc.id_documento})">
                  <i class="bi bi-play-fill me-1"></i> Reproducir
                </button>
              </div>
            </div>
          </div>`;
      }).join('');
    }

    function renderVideosDoble(grouped){
      const elA = document.getElementById('videosAList');
      const elB = document.getElementById('videosBList');
      if(!elA || !elB) return;

      const wrapA = document.getElementById('presentacionVideosA');
      const wrapB = document.getElementById('presentacionVideosB');
      const msgA = document.getElementById('noVideosAMsg');
      const msgB = document.getElementById('noVideosBMsg');

      const list = [];
      Object.keys(grouped).forEach(k => {
        const tpl = state.maps.templateByPresId[k] || 'card';
        if(tpl === 'multimedia' || tpl === 'card' || tpl === 'popup'){
          (grouped[k]||[]).forEach(it => {
            const src = BASE + (it.doc.ruta_fisica||'').replace(/^\/+/,'');
            if(isVideo(src) || /youtube|vimeo/i.test(src)) list.push({it, src});
          });
        }
      });

      const filtered = filterByCarpeta(list).slice(0,8);
      const mid = Math.ceil(filtered.length / 2);
      const left = filtered.slice(0, mid);
      const right = filtered.slice(mid);

      const renderCell = ({it, src}) => {
        const title = it.doc.nombre_portal || it.doc.nombre_original;
        const isLocal = isVideo(src);
        let thumbContent = '';

        if (isLocal) {
          const vSrc = src + (src.includes('?') ? '&' : '?') + 'inline=1';
          thumbContent = `
                <video src="${vSrc}" class="doc-thumb" muted loop onmouseover="this.play()" onmouseout="this.pause();this.currentTime=0;"></video>
                <div class="position-absolute top-50 start-50 translate-middle pe-none">
                    <i class="bi bi-play-circle-fill text-white display-4 opacity-75 drop-shadow"></i>
                </div>
            `;
        } else {
          thumbContent = `
                <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark opacity-50"></div>
                <i class="bi bi-play-circle-fill text-white display-4 position-relative z-2"></i>
            `;
        }

        return `
          <div class="col-12 col-md-6">
            <div class="doc-card border-0 shadow-sm">
              <div class="doc-thumb-container bg-dark d-flex align-items-center justify-content-center group position-relative overflow-hidden">
                ${thumbContent}
              </div>
              <div class="doc-card-body">
                <div class="doc-title mb-2">${title}</div>
                <button class="btn btn-primary w-100 btn-sm rounded-pill" onclick="playVideo('${src}', ${it.doc.id_documento})">
                  <i class="bi bi-play-fill me-1"></i> Reproducir
                </button>
              </div>
            </div>
          </div>`;
      };

      elA.innerHTML = left.map(renderCell).join('');
      elB.innerHTML = right.map(renderCell).join('');

      const showA = left.length > 0;
      const showB = right.length > 0;

      if(wrapA) wrapA.style.display = showA ? '' : 'none';
      if(wrapB) wrapB.style.display = showB ? '' : 'none';

      if(msgA) msgA.classList.toggle('d-none', showA);
      if(msgB) msgB.classList.toggle('d-none', showB);
    }

    function renderImagenesGaleria(grouped){
      const grid = document.getElementById('imagenesGrid');
      if(!grid) return;
      const wrap = document.getElementById('presentacionImagenes');
      const msg = document.getElementById('noImagenesMsg');

      const items = [];
      Object.keys(grouped).forEach(k => {
        (grouped[k]||[]).forEach(it => {
          const raw = String(it.doc?.ruta_fisica || '');
          const name = String(it.doc?.nombre_original || '');
          const src = resolveSrc(raw);
          if(isImage(raw) || isImage(name) || isImage(src)) items.push(it);
        });
      });

      const filtered = uniqueItems(filterByCarpeta(items)).slice(0, 120);
      const show = filtered.length > 0;
      if(wrap) wrap.style.display = show ? '' : 'none';
      if(msg) msg.classList.toggle('d-none', show);

      grid.innerHTML = filtered.map(it => {
        const d = it.doc;
        const title = d.nombre_portal || d.nombre_original;
        const thumb = docAPI + '?accion=descargar&inline=1&id_documento=' + d.id_documento;
        return `
          <div class="col-4 col-sm-3 col-md-3 col-lg-2">
            <div class="gallery-tile" onclick="openPreview('${thumb}','img', ${d.id_documento})">
              <img src="${thumb}" alt="${title}">
              <div class="gallery-overlay"></div>
              <div class="gallery-label">${title}</div>
            </div>
          </div>`;
      }).join('');
    }

    function toEmbedUrl(u){
      const url = String(u||'').trim();
      if(!url) return url;
      if(/youtube\.com\/embed\//i.test(url) || /player\.vimeo\.com\/video\//i.test(url)) return url;

      const yt1 = url.match(/(?:youtube\.com\/watch\?v=|youtube\.com\/shorts\/|youtu\.be\/)([a-zA-Z0-9_-]{6,})/i);
      if(yt1 && yt1[1]) return 'https://www.youtube.com/embed/' + yt1[1];

      const vm = url.match(/vimeo\.com\/(\d+)/i);
      if(vm && vm[1]) return 'https://player.vimeo.com/video/' + vm[1];

      return url;
    }

    function renderVideosCarousel(grouped){
      const wrap = document.getElementById('presentacionVideosCarousel');
      const inner = document.getElementById('carouselVideosInner');
      const indicators = document.getElementById('carouselVideosIndicators');
      const msg = document.getElementById('noVideosMsg');
      const carouselEl = document.getElementById('carouselVideos');
      if(!wrap || !inner || !indicators || !carouselEl) return;

      const list = [];
      Object.keys(grouped).forEach(k => {
        (grouped[k]||[]).forEach(it => {
          const raw = String(it.doc?.ruta_fisica || '');
          const name = String(it.doc?.nombre_original || '');
          const src = resolveSrc(raw);
          if(
            raw.startsWith('local:') ||
            src.startsWith('local:') ||
            isVideo(raw) ||
            isVideo(name) ||
            isVideo(src) ||
            /youtube|youtu\.be|vimeo/i.test(src)
          ){
            list.push({it, src});
          }
        });
      });

      const filtered = filterByCarpeta(list).slice(0, 30);
      const show = filtered.length > 0;
      wrap.style.display = show ? '' : 'none';
      if(msg) msg.classList.toggle('d-none', show);

      if(!show){
        inner.innerHTML = '';
        indicators.innerHTML = '';
        return;
      }

      indicators.innerHTML = filtered.map((x, idx) => {
        const active = idx === 0 ? 'class="active" aria-current="true"' : '';
        return `<button type="button" data-bs-target="#carouselVideos" data-bs-slide-to="${idx}" ${active} aria-label="Slide ${idx+1}"></button>`;
      }).join('');

      inner.innerHTML = filtered.map(({it, src}, idx) => {
        const d = it.doc;
        const active = idx === 0 ? 'active' : '';
        const title = d.nombre_portal || d.nombre_original;
        const raw = String(d?.ruta_fisica || '');
        const name = String(d?.nombre_original || '');
        const isLocal = raw.startsWith('local:') || src.startsWith('local:') || isVideo(raw) || isVideo(name) || isVideo(src);

        if(isLocal){
          const secure = docAPI + '?accion=descargar&inline=1&id_documento=' + d.id_documento;
          return `
            <div class="carousel-item ${active}">
              <video controls playsinline preload="metadata" src="${secure}"></video>
            </div>`;
        }

        const embed = toEmbedUrl(src);
        const dataSrc = embed + (embed.includes('?') ? '&' : '?') + 'autoplay=0&muted=0';
        const iframeSrc = idx === 0 ? dataSrc : '';
        return `
          <div class="carousel-item ${active}">
            <iframe src="${iframeSrc}" data-src="${dataSrc}" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen title="${title}"></iframe>
          </div>`;
      }).join('');

      const controls = carouselEl.querySelectorAll('.carousel-control-prev, .carousel-control-next, .carousel-indicators');
      controls.forEach(el => el.classList.toggle('d-none', filtered.length <= 1));

      const sync = () => {
        const items = carouselEl.querySelectorAll('.carousel-item');
        items.forEach(item => {
          const isActive = item.classList.contains('active');
          item.querySelectorAll('video').forEach(v => {
            try {
              if(!isActive) { v.pause(); v.currentTime = 0; }
            } catch(e){}
          });
          item.querySelectorAll('iframe').forEach(f => {
            const ds = f.getAttribute('data-src') || '';
            if(isActive){
              const current = f.getAttribute('src') || '';
              if(ds && current !== ds) f.setAttribute('src', ds);
            } else {
              if(f.getAttribute('src') !== null) f.removeAttribute('src');
            }
          });
        });

        const activeItem = carouselEl.querySelector('.carousel-item.active');
        if(activeItem){
          const activeVideo = activeItem.querySelector('video');
          const activeIframe = activeItem.querySelector('iframe');
          const instance = bootstrap.Carousel.getOrCreateInstance(carouselEl);

          if(activeVideo){
            if(!activeVideo.dataset.bound){
              activeVideo.dataset.bound = '1';
              activeVideo.addEventListener('play', () => { try { instance.pause(); } catch(e){} });
              activeVideo.addEventListener('pause', () => { try { instance.cycle(); } catch(e){} });
              activeVideo.addEventListener('ended', () => { try { instance.next(); instance.cycle(); } catch(e){} });
            }
          } else if(activeIframe){
            try { instance.cycle(); } catch(e){}
          } else {
            try { instance.cycle(); } catch(e){}
          }
        }
      };

      if(!carouselEl.dataset.bound){
        carouselEl.dataset.bound = '1';
        carouselEl.addEventListener('slid.bs.carousel', sync);
      }
      sync();
      const interval = filtered.length > 1 ? 12000 : false;
      bootstrap.Carousel.getOrCreateInstance(carouselEl, { interval, ride: filtered.length > 1 ? 'carousel' : false, pause: 'hover', wrap: true, touch: true });
    }

    function uniqueItems(list){
      const seen = new Set();
      const out = [];
      list.forEach(it => {
        const id = it?.doc?.id_documento;
        if(!id) return;
        if(seen.has(String(id))) return;
        seen.add(String(id));
        out.push(it);
      });
      return out;
    }

    function flattenGrouped(grouped){
      const list = [];
      Object.keys(grouped).forEach(k => (grouped[k]||[]).forEach(it => list.push(it)));
      return list;
    }

    function renderVencimientos(grouped){
      const ul = document.getElementById('vencimientosUl');
      if(!ul) return;
      const msg = document.getElementById('noVencimientosMsg');

      const now = new Date();
      now.setHours(0,0,0,0);
      const limit = new Date();
      limit.setDate(limit.getDate() + 15);

      const list = uniqueItems(filterByCarpeta(flattenGrouped(grouped)))
        .filter(it => it.doc && it.doc.fecha_vigencia)
        .map(it => ({ it, v: new Date(it.doc.fecha_vigencia) }))
        .filter(x => x.v >= now && x.v <= limit)
        .sort((a,b) => a.v - b.v)
        .slice(0, 12);

      if(msg) msg.classList.toggle('d-none', list.length > 0);
      ul.innerHTML = list.map(({it, v}) => {
        const d = it.doc;
        const src = BASE + (d.ruta_fisica||'').replace(/^\/+/,'');
        const title = d.nombre_portal || d.nombre_original;
        const date = v.toLocaleDateString('es-ES', { year:'numeric', month:'short', day:'numeric' });

        let type = 'file';
        if(isPDF(src)) type = 'pdf';
        else if(isOffice(src)) type = 'office';
        else if(isVideo(src)) type = 'video';
        else if(isImage(src)) type = 'img';

        return `
          <a href="#" class="list-group-item list-group-item-action d-flex flex-column gap-1 py-3" onclick="openPreview('${src}','${type}', ${d.id_documento}); return false;">
            <div class="fw-semibold text-dark text-truncate">${title}</div>
            <div class="small text-danger"><i class="bi bi-hourglass-split me-1"></i>${date}</div>
          </a>`;
      }).join('');
    }

    function renderListadoArchivos(grouped){
      const ul = document.getElementById('listadoArchivosUl');
      if(!ul) return;

      const list = uniqueItems(filterByCarpeta(flattenGrouped(grouped)))
        .sort((a,b) => {
          const an = norm(a?.doc?.nombre_portal || a?.doc?.nombre_original || '');
          const bn = norm(b?.doc?.nombre_portal || b?.doc?.nombre_original || '');
          return an.localeCompare(bn);
        })
        .slice(0, 200);

      ul.innerHTML = list.map(it => {
        const d = it.doc;
        let src = BASE + (d.ruta_fisica||'').replace(/^\/+/,'');
        src = src.replace(/\\/g, '/');

        let type = 'file';
        if(isPDF(src)) type = 'pdf';
        else if(isOffice(src)) type = 'office';
        else if(isVideo(src)) type = 'video';
        else if(isImage(src)) type = 'img';

        let icon = 'bi-file-earmark-text';
        if(type === 'video') icon = 'bi-play-circle';
        else if(type === 'pdf') icon = 'bi-file-earmark-pdf';
        else if(type === 'office') icon = 'bi-file-earmark-word';
        else if(type === 'img') icon = 'bi-file-earmark-image';

        const title = d.nombre_portal || d.nombre_original;
        const carpName = state.maps.carpById[d.id_carpeta]?.nombre || '—';
        const vig = formatDate(d.fecha_vigencia);

        return `
          <div class="list-group-item d-flex justify-content-between align-items-center p-3 border-bottom border-light">
            <div class="d-flex align-items-center gap-3 overflow-hidden">
              <div class="bg-primary bg-opacity-10 rounded-circle p-2 text-primary d-flex align-items-center justify-content-center" style="width:40px;height:40px">
                <i class="bi ${icon}"></i>
              </div>
              <div class="overflow-hidden">
                <div class="fw-semibold text-dark text-truncate">${title}</div>
                <div class="small text-muted text-truncate">${carpName} · ${I18N.vigencia} ${vig}</div>
              </div>
            </div>
            <div class="d-flex gap-2 flex-shrink-0 ms-3">
              <button class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="openPreview('${src}','${type}', ${d.id_documento})">${I18N.ver}</button>
              <a class="btn btn-sm btn-light" href="${docAPI}?accion=descargar&id_documento=${d.id_documento}"><i class="bi bi-download"></i></a>
            </div>
          </div>`;
      }).join('');
    }

    function renderTablaArchivos(grouped){
      const tbody = document.getElementById('tablaArchivos');
      if(!tbody) return;

      const list = uniqueItems(filterByCarpeta(flattenGrouped(grouped))).slice(0, 200);

      tbody.innerHTML = list.map(it => {
        const d = it.doc;
        const src = BASE + (d.ruta_fisica||'').replace(/^\/+/,'');
        const type = isPDF(src) ? 'pdf' : (isOffice(src) ? 'office' : (isVideo(src) ? 'video' : (isImage(src) ? 'img' : 'file')));
        const title = d.nombre_portal || d.nombre_original;
        const carpName = state.maps.carpById[d.id_carpeta]?.nombre || '—';
        return `
          <tr>
            <td class="text-muted small">#${d.id_documento}</td>
            <td class="fw-medium text-dark">
              <div class="d-flex align-items-center gap-2">
                <i class="bi bi-file-earmark-text text-primary"></i> ${title}
              </div>
            </td>
            <td><span class="badge bg-light text-dark border fw-normal">${d.tipo||I18N.doc}</span></td>
            <td class="text-muted small">${carpName}</td>
            <td class="text-muted small">${formatDate(d.fecha_vigencia)}</td>
            <td class="text-end">
              <button class="btn btn-sm btn-icon text-primary" onclick="openPreview('${src}','${type}', ${d.id_documento})"><i class="bi bi-eye"></i></button>
              <a class="btn btn-sm btn-icon text-secondary" href="${docAPI}?accion=descargar&id_documento=${d.id_documento}"><i class="bi bi-download"></i></a>
            </td>
          </tr>`;
      }).join('');
    }

    function applyMainView(){
      const vList = document.getElementById('mainViewListado');
      const vTable = document.getElementById('mainViewTabla');
      const vTree = document.getElementById('mainViewExplorador');
      const bList = document.getElementById('btnVistaListado');
      const bTable = document.getElementById('btnVistaTabla');
      const bTree = document.getElementById('btnVistaExplorador');
      if(!vList || !vTable || !vTree || !bList || !bTable || !bTree) return;

      const mode = state.ui.mainView || 'listado';
      vList.classList.toggle('d-none', mode !== 'listado');
      vTable.classList.toggle('d-none', mode !== 'tabla');
      vTree.classList.toggle('d-none', mode !== 'explorador');

      bList.classList.toggle('active', mode === 'listado');
      bTable.classList.toggle('active', mode === 'tabla');
      bTree.classList.toggle('active', mode === 'explorador');
    }

    function setMainView(mode){
      state.ui.mainView = mode;
      applyMainView();
    }

    function renderRecientes(grouped){
      const ul = document.getElementById('listaRecientesUl');
      if(!ul) return;
      const list = [];
      Object.keys(grouped).forEach(k => { (grouped[k]||[]).forEach(it => list.push(it)); });
      list.sort((a,b) => new Date(b.doc.fecha_alta) - new Date(a.doc.fecha_alta));
      
      const filtered = filterByCarpeta(list).slice(0,6);
      const container = document.getElementById('presentacionLista');
      if(container) container.style.display = filtered.length ? '' : 'none';
      
      ul.innerHTML = filtered.map(it => {
        const d = it.doc;
        let src = BASE + (d.ruta_fisica||'').replace(/^\/+/,'');
        // Fix windows paths in JS strings
        src = src.replace(/\\/g, '/');
        
        let type = 'file';
        if(isPDF(src)) type = 'pdf';
        else if(isOffice(src)) type = 'office';
        else if(isVideo(src)) type = 'video';
        else if(isImage(src)) type = 'img';
        
        const title = d.nombre_portal || d.nombre_original;
        
        // Icono según tipo
        let icon = 'bi-file-earmark-text';
        if(type === 'video') icon = 'bi-play-circle';
        else if(type === 'pdf') icon = 'bi-file-earmark-pdf';
        else if(type === 'office') icon = 'bi-file-earmark-word';
        else if(type === 'img') icon = 'bi-file-earmark-image';

        return `
          <li class="list-group-item d-flex justify-content-between align-items-center p-3 border-bottom border-light hover-bg-light transition-all">
            <div class="d-flex align-items-center gap-3">
              <div class="bg-primary bg-opacity-10 rounded-circle p-2 text-primary d-flex align-items-center justify-content-center" style="width:40px;height:40px">
                <i class="bi ${icon}"></i>
              </div>
              <div>
                <div class="fw-semibold text-dark text-truncate" style="max-width: 250px;">${title}</div>
                <div class="small text-muted">${formatDate(d.fecha_alta)}</div>
              </div>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-icon text-muted hover-text-primary" onclick="openPreview('${src}','${type}', ${d.id_documento})">
                  <i class="bi ${type==='video'?'bi-play-fill':'bi-eye'}"></i>
                </button>
                <a href="${docAPI}?accion=descargar&id_documento=${d.id_documento}" class="btn btn-icon text-muted hover-text-primary">
                  <i class="bi bi-download"></i>
                </a>
            </div>
          </li>`;
      }).join('');
    }

    function renderAccordion(grouped){
        const container = document.getElementById('presentacionAccordion');
        const wrapper = document.getElementById('accordionDocs');
        if(!container || !wrapper) return;
        
        const list = [];
        Object.keys(grouped).forEach(k => {
            if(state.maps.templateByPresId[k] === 'accordion') (grouped[k]||[]).forEach(it => list.push(it));
        });
        const filtered = filterByCarpeta(list);
        container.style.display = filtered.length ? '' : 'none';
        
        wrapper.innerHTML = filtered.map((it, idx) => {
            const d = it.doc;
            const src = BASE + (d.ruta_fisica||'').replace(/^\/+/,'');
            const id = `acc-${d.id_documento}`;
            return `
            <div class="accordion-item border-0 mb-3 shadow-sm rounded-3 overflow-hidden">
                <h2 class="accordion-header" id="head-${id}">
                    <button class="accordion-button ${idx===0?'':'collapsed'} fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#${id}">
                        ${d.nombre_portal || d.nombre_original}
                    </button>
                </h2>
                <div id="${id}" class="accordion-collapse collapse ${idx===0?'show':''}" data-bs-parent="#accordionDocs">
                    <div class="accordion-body text-muted">
                        <p>${d.descripcion || I18N.sin_descripcion_detallada}</p>
                        <div class="mt-3">
                             <button class="btn btn-sm btn-primary rounded-pill px-4" onclick="openPreview('${src}','file', ${d.id_documento})">${I18N.ver_documento}</button>
                        </div>
                    </div>
                </div>
            </div>`;
        }).join('');
    }

    function renderTree(grouped){
        const container = document.getElementById('presentacionTree');
        const wrapper = document.getElementById('treeDocs');
        if(!container || !wrapper) return;

        const filtered = uniqueItems(filterByCarpeta(flattenGrouped(grouped)));
        container.style.display = filtered.length ? '' : 'none';

        const escapeHtml = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        const getFolderParts = (d, carpetaKey) => {
          const raw = String(d?.ruta_fisica || '').replace(/\\/g,'/').replace(/^\/+/,'');
          let parts = raw.split('/').filter(Boolean);
          if (parts[0] === 'storage') parts = parts.slice(1);
          if (parts.length && /\.[a-z0-9]{1,8}$/i.test(parts[parts.length - 1])) parts = parts.slice(0, -1);
          if (currentCarpeta === 'all') return [carpetaKey || getDocCarpetaKey(d), ...parts];
          return parts.length ? parts : [I18N.sin_carpeta];
        };

        const root = { children: Object.create(null), docs: [] };
        filtered.forEach(it => {
          const d = it.doc;
          const carpetaKey = it.carpetaKey || getDocCarpetaKey(d);
          const parts = getFolderParts(d, carpetaKey);
          let node = root;
          parts.forEach(p => {
              const name = String(p);
              if (!node.children[name]) node.children[name] = { children: Object.create(null), docs: [] };
              node = node.children[name];
          });
          node.docs.push(it);
      });

        let folderSeq = 0;
        const renderNode = (node, depth) => {
          const keys = Object.keys(node.children || {}).sort((a,b) => norm(a).localeCompare(norm(b)));
          const docs = (node.docs || []).slice().sort((a,b) => {
            const an = norm(a?.doc?.nombre_portal || a?.doc?.nombre_original || '');
            const bn = norm(b?.doc?.nombre_portal || b?.doc?.nombre_original || '');
            return an.localeCompare(bn);
          });
          let html = '';
          keys.forEach(k => {
            const child = node.children[k];
            const ulId = 'tree-ul-' + (++folderSeq);
            const collapsed = depth >= 1 ? 'd-none' : '';
            html += `
              <li>
                <div class="folder-toggle mb-1" onclick="document.getElementById('${ulId}').classList.toggle('d-none')">
                  <i class="bi ${depth===0 ? 'bi-folder-fill' : 'bi-folder'} text-warning"></i> ${escapeHtml(k)}
                </div>
                <ul id="${ulId}" class="${collapsed} border-start ms-2 ps-3">
                  ${renderNode(child, depth + 1)}
                </ul>
              </li>`;
          });
          docs.forEach(it => {
            const d = it.doc;
            const src = BASE + String(d.ruta_fisica||'').replace(/^\/+/,'');
            const title = escapeHtml(d.nombre_portal || d.nombre_original);
            html += `
              <li class="d-flex align-items-center gap-2 py-1">
                <i class="bi bi-file-text text-secondary"></i>
                <a href="#" class="text-decoration-none text-dark hover-primary" onclick="openPreview('${src}','file', ${d.id_documento}); return false;">
                  ${title}
                </a>
              </li>`;
          });
          return html;
        };

        wrapper.innerHTML = `<div class="tree-view"><ul>${renderNode(root, 0)}</ul></div>`;
    }

    function renderTimeline(grouped){
        const container = document.getElementById('presentacionTimeline');
        const wrapper = document.getElementById('timelineDocs');
        if(!container || !wrapper) return;

        const list = [];
        Object.keys(grouped).forEach(k => {
            if(state.maps.templateByPresId[k] === 'timeline') (grouped[k]||[]).forEach(it => list.push(it));
        });
        const filtered = filterByCarpeta(list).sort((a,b) => new Date(b.doc.fecha_alta) - new Date(a.doc.fecha_alta));
        container.style.display = filtered.length ? '' : 'none';

        wrapper.innerHTML = filtered.map(it => {
            const d = it.doc;
            const src = BASE + (d.ruta_fisica||'').replace(/^\/+/,'');
            const date = new Date(d.fecha_alta).toLocaleDateString('es-ES', { day: 'numeric', month: 'long', year: 'numeric' });
            return `
            <div class="timeline-item">
                <div class="timeline-dot"></div>
                <div class="timeline-date">${date}</div>
                <div class="card border-0 shadow-sm p-3">
                    <h6 class="fw-bold mb-1">${d.nombre_portal || d.nombre_original}</h6>
                    <p class="small text-muted mb-2">${d.descripcion || ''}</p>
                    <button class="btn btn-sm btn-outline-primary" onclick="openPreview('${src}','file', ${d.id_documento})">Ver Evento</button>
                </div>
            </div>`;
        }).join('');
    }

    function renderCalendar(grouped){
        const container = document.getElementById('presentacionCalendar');
        const wrapper = document.getElementById('calendarDocs');
        if(!container || !wrapper) return;

        const list = [];
        Object.keys(grouped).forEach(k => {
            if(state.maps.templateByPresId[k] === 'calendar') (grouped[k]||[]).forEach(it => list.push(it));
        });
        const filtered = filterByCarpeta(list).sort((a,b) => new Date(b.doc.fecha_alta) - new Date(a.doc.fecha_alta));
        container.style.display = filtered.length ? '' : 'none';

        wrapper.innerHTML = filtered.map(it => {
            const d = it.doc;
            const src = BASE + (d.ruta_fisica||'').replace(/^\/+/,'');
            const dateObj = new Date(d.fecha_vigencia || d.fecha_alta);
            const day = dateObj.getDate();
            const month = dateObj.toLocaleString('es-ES', { month: 'short' });
            
            return `
            <div class="calendar-day">
                <div class="calendar-date">
                    <div class="calendar-day-num">${day}</div>
                    <div class="calendar-day-month">${month}</div>
                </div>
                <div class="calendar-events">
                    <div class="card border-0 bg-light p-3 mb-2">
                        <div class="fw-bold text-dark">${d.nombre_portal || d.nombre_original}</div>
                        <div class="small text-muted mb-2">${I18N.vence} ${formatDate(d.fecha_vigencia)}</div>
                         <button class="btn btn-sm btn-white border shadow-sm" onclick="openPreview('${src}','file', ${d.id_documento})">${I18N.ver_detalle}</button>
                    </div>
                </div>
            </div>`;
        }).join('');
    }

    function renderMasonry(grouped){
        const container = document.getElementById('presentacionMasonry');
        const wrapper = document.getElementById('masonryDocs');
        if(!container || !wrapper) return;

        const list = [];
        Object.keys(grouped).forEach(k => {
            if(state.maps.templateByPresId[k] === 'masonry') (grouped[k]||[]).forEach(it => list.push(it));
        });
        const filtered = filterByCarpeta(list);
        container.style.display = filtered.length ? '' : 'none';

        wrapper.innerHTML = filtered.map(it => {
            const d = it.doc;
            const src = BASE + (d.ruta_fisica||'').replace(/^\/+/,'');
            const height = Math.floor(Math.random() * (400 - 200 + 1) + 200); // Random height for masonry effect demo
            const img = isImage(src) ? `<img src="${src}" class="w-100 rounded mb-3" style="display:block">` : '';
            
            return `
            <div class="masonry-item card border-0 shadow-sm p-3">
                ${img}
                <h6 class="fw-bold mb-2">${d.nombre_portal || d.nombre_original}</h6>
                <p class="small text-muted">${d.descripcion || '...'}</p>
                 <button class="btn btn-sm btn-light w-100 mt-2" onclick="openPreview('${src}','file', ${d.id_documento})">${I18N.explorar}</button>
            </div>`;
        }).join('');
    }

    function renderKanban(grouped){
        const container = document.getElementById('presentacionKanban');
        const wrapper = document.getElementById('kanbanDocs');
        if(!container || !wrapper) return;

        const list = [];
        Object.keys(grouped).forEach(k => {
            if(state.maps.templateByPresId[k] === 'kanban') (grouped[k]||[]).forEach(it => list.push(it));
        });
        const filtered = filterByCarpeta(list);
        container.style.display = filtered.length ? '' : 'none';

        // Group by State (Estado) or Section if no state. Assuming state is simple text.
        const cols = {};
        filtered.forEach(it => {
            const st = it.doc.estado || 'General'; // Assuming 'estado' field exists or use generic
            if(!cols[st]) cols[st] = [];
            cols[st].push(it);
        });

        wrapper.innerHTML = Object.keys(cols).map(colName => {
            return `
            <div class="kanban-column">
                <div class="kanban-header">
                    <span>${colName}</span>
                    <span class="badge bg-white text-dark shadow-sm">${cols[colName].length}</span>
                </div>
                <div class="d-flex flex-column gap-2">
                    ${cols[colName].map(it => {
                        const d = it.doc;
                        const src = BASE + (d.ruta_fisica||'').replace(/^\/+/,'');
                        return `
                        <div class="card border-0 shadow-sm p-2 cursor-pointer hover-shadow" onclick="openPreview('${src}','file', ${d.id_documento})">
                            <div class="small fw-bold mb-1">${d.nombre_portal || d.nombre_original}</div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge bg-light text-muted border">ID ${d.id_documento}</span>
                                <i class="bi bi-arrow-right-short text-primary"></i>
                            </div>
                        </div>`;
                    }).join('')}
                </div>
            </div>`;
        }).join('');
    }

    function renderWiki(grouped){
        const container = document.getElementById('presentacionWiki');
        const wrapper = document.getElementById('wikiDocs');
        if(!container || !wrapper) return;

        const list = [];
        Object.keys(grouped).forEach(k => {
            if(state.maps.templateByPresId[k] === 'wiki') (grouped[k]||[]).forEach(it => list.push(it));
        });
        const filtered = filterByCarpeta(list);
        container.style.display = filtered.length ? '' : 'none';

        wrapper.innerHTML = filtered.map(it => {
            const d = it.doc;
            const src = BASE + (d.ruta_fisica||'').replace(/^\/+/,'');
            return `
            <div class="wiki-article mb-5">
                <div class="wiki-title">${d.nombre_portal || d.nombre_original}</div>
                <div class="wiki-meta">
                    ${I18N.publicado_el} ${formatDate(d.fecha_alta)} ${I18N.en} ${state.maps.carpById[d.id_carpeta]?.nombre || I18N.general}
                </div>
                <div class="lead text-dark mb-4">${d.descripcion || ''}</div>
                <div class="bg-light p-4 rounded border">
                    <h6 class="fw-bold mb-3"><i class="bi bi-paperclip me-2"></i>${I18N.adjunto}</h6>
                    <div class="d-flex align-items-center justify-content-between bg-white p-3 rounded border">
                        <div class="d-flex align-items-center gap-3">
                            <i class="bi bi-file-earmark-pdf fs-3 text-danger"></i>
                            <div>${d.nombre_original}</div>
                        </div>
                        <button class="btn btn-primary btn-sm" onclick="openPreview('${src}','file', ${d.id_documento})">${I18N.leer_documento}</button>
                    </div>
                </div>
            </div>`;
        }).join('');
    }

    function renderEnlaces(grouped){
      const el = document.querySelector('#presentacionEnlaces .row');
      if(!el) return;
      const list = [];
      Object.keys(grouped).forEach(k => {
         (grouped[k]||[]).forEach(it => {
           if(it.doc.enlace) list.push(it);
         });
      });
      
      const filtered = filterByCarpeta(list).slice(0,8);
      const container = document.getElementById('presentacionEnlaces');
      if(container) container.style.display = filtered.length ? '' : 'none';
      
      el.innerHTML = filtered.map(it => {
        const title = it.doc.nombre_portal || it.doc.nombre_original;
        return `
          <div class="col-md-4 col-lg-3">
            <div class="doc-card text-center p-4 h-100 d-flex flex-column align-items-center justify-content-center hover-lift">
              <div class="mb-3 text-primary bg-primary bg-opacity-10 p-3 rounded-circle">
                <i class="bi bi-link-45deg fs-2"></i>
              </div>
              <div class="fw-bold mb-3 text-dark">${title}</div>
              <a href="${it.doc.enlace}" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-4">${I18N.visitar}</a>
            </div>
          </div>`;
      }).join('');
    }

    // Global Render
    function renderAll(q){
      state.searchQuery = q || null;
      const grouped0 = groupByPresentation();
      const grouped = filterGroupedByQuery(grouped0, q); 
      
      // Update Debug Info
      if(document.getElementById('dbgDocs')) document.getElementById('dbgDocs').textContent = state.documentos.length;
      if(document.getElementById('dbgVincs')) document.getElementById('dbgVincs').textContent = '0';
      if(document.getElementById('dbgCarpeta')) document.getElementById('dbgCarpeta').textContent = currentCarpeta;
      let totalVisible = 0;
      Object.keys(grouped).forEach(k => totalVisible += (grouped[k]||[]).length);
      if(document.getElementById('dbgVisible')) document.getElementById('dbgVisible').textContent = totalVisible;

      renderCarpetas();
      renderDestacados(grouped);
      renderTree(grouped);
      renderImagenesGaleria(grouped);
      renderVideosCarousel(grouped);
      renderVencimientos(grouped);
      renderListadoArchivos(grouped);
      renderTablaArchivos(grouped);
      applyMainView();
    }
    
    window.playVideo = function(src, id){
       if(id) postJSON(docAPI, {accion:'registrar_preview', id_documento: id});
       
       const modalEl = document.getElementById('videoModal');
       const iframe = document.getElementById('videoIframe');
       const videoTag = document.getElementById('videoPlayer');
       const videoWrapper = document.getElementById('videoPlayerWrapper');
       
       // Limpiar estados previos
       iframe.style.display = 'none';
       iframe.src = '';
       if(videoWrapper) videoWrapper.style.display = 'none';
       if(videoTag) {
           videoTag.pause();
           videoTag.src = '';
       }

       // Detectar tipo de contenido
       // Si es archivo de video directo (mp4, webm, etc.) o local
       if(isVideo(src) || src.startsWith('local:')){
          const videoSrc = src.replace(/^local:/,'');
          if(videoWrapper && videoTag) {
              videoWrapper.style.display = 'flex';
              videoTag.src = videoSrc;
              videoTag.load();
              // Limpiar al cerrar
              modalEl.addEventListener('hidden.bs.modal', function () {
                videoTag.pause();
                videoTag.src = "";
              }, { once:true });
          }
       } else {
          // YouTube, Vimeo, u otros embeds
          iframe.style.display = 'block';
          iframe.src = src;
       }
       
       new bootstrap.Modal(modalEl).show();
    };


    // Event Listeners
    const filterBar = document.getElementById('carpetasFilterBar');
    if(filterBar){
      filterBar.addEventListener('click', e => {
        if(e.target.classList.contains('filter-chip')){
          e.preventDefault();
          e.stopPropagation();
          currentCarpeta = e.target.dataset.id;
          renderAll(state.searchQuery);
        }
      });
    }
    
    // Search Listener
    const searchInput = document.getElementById('buscarInput');
    if(searchInput){
      searchInput.addEventListener('input', e => {
         renderAll(e.target.value);
      });
    }

    const btnVistaListado = document.getElementById('btnVistaListado');
    const btnVistaTabla = document.getElementById('btnVistaTabla');
    const btnVistaExplorador = document.getElementById('btnVistaExplorador');
    if(btnVistaListado && btnVistaTabla && btnVistaExplorador){
      btnVistaListado.addEventListener('click', () => setMainView('listado'));
      btnVistaTabla.addEventListener('click', () => setMainView('tabla'));
      btnVistaExplorador.addEventListener('click', () => setMainView('explorador'));
      applyMainView();
    }

    // Exponer globalmente para onclicks
    window.openPreview = function(src, type, id){
      // Normalize src just in case
      src = src.replace(/\\/g, '/');
      const secureUrl = docAPI + '?accion=descargar&inline=1&id_documento=' + id;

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

      if(type==='video'){
        if(videoC && video) {
            videoC.classList.remove('d-none');
            video.src = secureUrl;
            video.load();
        }
      } else {
        // Verificar Office
        // Podemos usar el 'type' que ya viene clasificado o comprobar extensión
        const isOfficeFile = (type === 'office') || /\.(doc|docx|xls|xlsx|ppt|pptx)$/.test(src.split('?')[0].toLowerCase());

        if (isOfficeFile) {
            // Registrar preview
            if(id) postJSON(docAPI, {accion:'registrar_preview', id_documento: id});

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
                        newBtn.onclick = () => window.open(secureUrl, '_blank');
                    }
                    if(fallbackMsg) {
                        fallbackMsg.innerHTML = I18N.fallback_office_local.replace('{host}', window.location.hostname);
                    }
                }
            } else {
                // Office Online Viewer
                if(embedC && iframe) {
                    embedC.classList.remove('d-none');
                    // IMPORTANTE: El src debe ser una URL pública absoluta
                    // Si 'secureUrl' es relativa, hay que completarla.
                    // Pero como el controller autentica sesión, Office Online NO podrá acceder si hay login.
                    // Asumimos que si está público, la URL directa al archivo (src) es accesible o el controller permite acceso público temporal.
                    // Usualmente Office Viewer necesita acceso directo al archivo estático o un endpoint sin auth.
                    // Por ahora usamos secureUrl esperando que sea accesible o src directo si es publico.
                    // Si requiere auth, Office Viewer fallará. 
                    // Usaremos src directo (ruta física expuesta) si está disponible en la variable, 
                    // o secureUrl si el controller maneja tokens en url.
                    
                    // Nota: src original viene de d.ruta_web ?
                    // Vamos a construir una URL absoluta basada en el src recibido
                    const absoluteSrc = src.startsWith('http') ? src : (window.location.origin + '/' + src.replace(/^\//,''));
                    iframe.src = 'https://view.officeapps.live.com/op/embed.aspx?src=' + encodeURIComponent(absoluteSrc);
                }
            }
        } else {
            // PDF, Imagen, etc
            if(embedC && iframe) {
                embedC.classList.remove('d-none');
                iframe.src = secureUrl;
            }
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
    
    // Iniciar carga
    loadData();

    })();
  </script>

