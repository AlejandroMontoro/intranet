document.addEventListener('DOMContentLoaded', function() {
    const menuLinks = document.querySelectorAll('.sidebar-menu a.nav-link');
    const mainContentContainer = document.querySelector('.main-content .container-fluid');
    const collapsableLinks = document.querySelectorAll('.sidebar-menu a[data-bs-toggle="collapse"]');

    menuLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const url = this.getAttribute('href');

            // Muestra un indicador de carga (opcional)
            mainContentContainer.innerHTML = '<div class="ajax-loader"></div>';

            fetch(url)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.text();
                })
                .then(data => {
                    mainContentContainer.innerHTML = data;
                    // Puedes agregar aquí lógica adicional después de cargar el contenido
                })
                .catch(error => {
                    mainContentContainer.innerHTML = '<div class="alert alert-danger">Error al cargar el contenido. Por favor, intenta de nuevo.</div>';
                    console.error("Error Fetch:", error);
                });
        });
    });

    // Para manejar los submenús colapsables
    collapsableLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    });
});