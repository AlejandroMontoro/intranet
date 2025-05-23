<!-- menus.php -->
<div class="container mt-4">
    <h2>Gestión de Menús</h2>
    <button class="btn btn-primary mb-3" onclick="abrirModal()">Agregar Menú</button>

    <div id="tablaMenus">
        <div class="text-center my-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Cargando...</span>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="modalMenu" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content" id="modalContent">
            <!-- Contenido cargado dinámicamente -->
        </div>
    </div>
</div>

<script src="../assets/js/menus.js"></script>
