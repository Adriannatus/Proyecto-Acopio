const solicitudInsumo = document.querySelector('select[name="insumo_origen_id"]');
const solicitudCantidad = document.getElementById('solicitud-cantidad');

solicitudInsumo?.addEventListener('change', () => {
    const stockDisponible = solicitudInsumo.selectedOptions[0]?.dataset.stock;
    if (solicitudCantidad && stockDisponible) {
        solicitudCantidad.max = stockDisponible;
    }
});

document.querySelectorAll('.acopio-request-actions').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (event.submitter?.value !== 'aprobar') return;
        if (!window.confirm('¿Aprobar esta solicitud y transferir los insumos desde el inventario de tu sede?')) {
            event.preventDefault();
        }
    });
});
