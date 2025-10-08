/**
 * Gestión de Modales Informativos - Versión Simplificada
 * DEPRECATED: Este archivo será reemplazado por modal-unified.js
 * Solo mantiene configuración básica para compatibilidad
 */

document.addEventListener('DOMContentLoaded', function() {
    console.log('⚠️ info-modals.js está deprecated. Usar modal-unified.js para nueva funcionalidad.');
    
    // Solo configurar atributos básicos - el manejo de eventos lo hace modal-unified.js
    const infoModals = document.querySelectorAll('[id^="infoModal"], #modalInfoPerfil');
    
    infoModals.forEach(modal => {
        // Solo configurar atributos, sin event listeners
        modal.setAttribute('data-bs-backdrop', 'static');
        modal.setAttribute('data-bs-keyboard', 'false');
    });
    
    console.log('Modales informativos configurados (solo atributos)');
});