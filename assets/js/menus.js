cargarTablaMenus();

function cargarTablaMenus() {
    const formData = new FormData();
    formData.append('accion', 'obtener');

    fetch('../controllers/GestionMenusController.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(response => {
        if (!response.success || !Array.isArray(response.data)) {
            throw new Error('Respuesta no válida');
        }

        var html = `
            <table class="table table-bordered table-striped table-sm table-hover">
                <thead>
                    <tr>
                        <th class="text-center">ID</th>
                        <th class="text-center">Nombre</th>
                        <th class="text-center">Orden</th>
                        <th class="text-center">Padre</th>
                        <th class="text-center">¿Submenú?</th>
                        <th class="text-center">URL</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    ${response.data.map(menu => `
                        <tr>
                            <td class="text-center">${menu.id}</td>
                            <td>${menu.nombre_menu}</td>
                            <td class="text-center">${menu.orden}</td>
                            <td class="text-center">${menu.menu_padre_id || '-'}</td>
                            <td class="text-center">${menu.es_submenu ? 'Sí' : 'No'}</td>
                            <td>${menu.data_url || '-'}</td>
                            <td class="text-center">
                                <button class="btn btn-warning btn-xs btn-sm" onclick="abrirModal(${menu.id})">Editar</button>
                                <button class="btn btn-danger btn-xs btn-sm" onclick="eliminarMenu(${menu.id})">Eliminar</button>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;
        document.getElementById('tablaMenus').innerHTML = html;
    })
    .catch(() => {
        document.getElementById('tablaMenus').innerHTML = `
            <div class="alert alert-danger">Error al cargar los menús.</div>
        `;
    });
}

function abrirModal(id = null) {
    const formData = new FormData();
    formData.append('accion', 'obtener');
    fetch('../controllers/GestionMenusController.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(response => {
        const menusPadre = response.data;  // Incluir todos los menús (submenús y principales)

        if (id) {
            const formDataById = new FormData();
            formDataById.append('accion', 'obtener');
            formDataById.append('id', id);

            fetch('../controllers/GestionMenusController.php', {
                method: 'POST',
                body: formDataById
            })
            .then(res => res.json())
            .then(response => renderModal(response.data, menusPadre));
        } else {
            renderModal({}, menusPadre);
        }
    });
}

function renderModal(menu = {}, menusPadre = []) {
    console.log('Datos de menú que llegan al modal:', menu);
    document.getElementById('modalContent').innerHTML = `
        <div class="modal-header" data-bs-backdrop="static" data-bs-keyboard="false">
            <h5 class="modal-title">${menu.id ? 'Editar' : 'Agregar'} Menú</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form onsubmit="guardarMenu(event)">
            <input type="hidden" name="id" value="${menu.id || ''}">
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nombre</label>
                    <input type="text" name="nombre_menu" class="form-control" value="${menu.nombre_menu || ''}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Orden</label>
                    <input type="number" name="orden" class="form-control" value="${menu.orden || ''}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Menú Padre</label>
                    <select name="menu_padre_id" class="form-select">
                        <option value="">Ninguno</option>
                        ${menusPadre.map(m => `
                            <option value="${m.id}" ${String(menu.menu_padre_id) === String(m.id) ? 'selected' : ''}>
                                ${m.nombre_menu}
                            </option>
                        `).join('')}
                    </select>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="es_submenu" id="submenuCheck" ${menu.es_submenu ? 'checked' : ''}>
                    <label class="form-check-label" for="submenuCheck">¿Es submenú?</label>
                </div>
                <div class="mb-3">
                    <label class="form-label">URL</label>
                    <input type="text" name="data_url" class="form-control" value="${menu.data_url || ''}" placeholder="./view/archivo.php">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">Guardar</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            </div>
        </form>
    `;

    new bootstrap.Modal(document.getElementById('modalMenu'), {backdrop: 'static', keyboard: false}).show();
}


function guardarMenu(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('accion', 'guardar');
    formData.append('icono', '');

    fetch('../controllers/GestionMenusController.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('modalMenu')).hide();
            cargarTablaMenus();
            ModalHandler.success(data.message || 'Guardado correctamente');
        } else {
            ModalHandler.error(data.message || 'Error desconocido.');
        }
    })
    .catch(() => ModalHandler.error('Error al guardar el menú.'));
}

function eliminarMenu(id) {
    ModalHandler.show('Eliminar', '¿Seguro que deseas eliminar este menú?', 'warning', () => {
        const formData = new FormData();
        formData.append('accion', 'eliminar');
        formData.append('id', id);

        fetch('../controllers/GestionMenusController.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                cargarTablaMenus();
                ModalHandler.success('Menú eliminado correctamente.');
            } else {
                ModalHandler.error(data.message || 'Error al eliminar.');
            }
        })
        .catch(() => ModalHandler.error('Error al procesar la eliminación.'));
    });
}
