document.addEventListener('DOMContentLoaded', function () {
    const btnToggleAsistente = document.getElementById('btnToggleAsistente');
    const btnCloseAsistente = document.getElementById('btnCloseAsistente');
    const cardAsistente = document.getElementById('cardAsistente');
    const selectPregunta = document.getElementById('selectPregunta');
    const respuestaContainer = document.getElementById('respuestaContainer');
    const textoRespuesta = document.getElementById('textoRespuesta');

    // Base de conocimiento temática de Acopio
    const baseConocimiento = {
        "1": "Para actualizar el inventario, dirígete al módulo de gestión de inventario, selecciona el insumo correspondiente en la tabla y haz clic en 'Editar'. Asegúrate de guardar los cambios para reflejar las cantidades correctas.",
        "2": "El registro de un nuevo suministro se realiza desde la sección 'Entrada de Suministro'. Debes rellenar el formulario con el código del insumo, la cantidad recibida, la sede de destino y confirmar la operación.",
        "3": "Los movimientos recientes de entrada y salida de insumos se pueden consultar en el módulo de 'Movimientos', donde se registra un historial detallado con fecha, usuario responsable y cantidades.",
        "4": "La administración de sedes y usuarios está restringida a perfiles con permisos de administrador. Puedes dar de alta nuevos usuarios o asignar sedes desde los paneles de control específicos en el menú de configuración."
    };

    // Mostrar/Ocultar ventana del asistente al hacer clic en el botón flotante
    btnToggleAsistente.addEventListener('click', function () {
        cardAsistente.classList.toggle('d-none');
    });

    // Cerrar ventana con la "X"
    btnCloseAsistente.addEventListener('click', function () {
        cardAsistened.classList.add('d-none'); // Nota: asegurate de usar cardAsistente sin la 'd' extra si lo copias tal cual
    });

    // Manejar la selección de preguntas
    selectPregunta.addEventListener('change', function () {
        const idPregunta = this.value;
        if (baseConocimiento[idPregunta]) {
            textoRespuesta.textContent = baseConocimiento[idPregunta];
            respuestaContainer.classList.remove('d-none');
        }
    });
});