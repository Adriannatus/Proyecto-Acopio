//esto es 100% no esta probado este archivo tiene la idea de funcionar como un validador de sedes para que el usuario no se equivoque 
document.addEventListener("DOMContentLoaded", async () => {
    const form = document.querySelector("form");
    const sedeInput = document.getElementById("sede");
    let sedes;

    try {
        const respuesta = await fetch("../../data/data_acopio/inventario.json");
        if (!respuesta.ok) {
            throw new Error(`No se pudo cargar el inventario (${respuesta.status}).`);
        }

        const inventario = await respuesta.json();
        if (!Array.isArray(inventario)) {
            throw new Error("El inventario no tiene el formato esperado.");
        }

        sedes = inventario
            .map((registro) => registro.sede)
            .filter((sede) => typeof sede === "string");
    } catch (error) {
        console.error("Error al consultar las sedes del inventario:", error);
        form.addEventListener("submit", (event) => event.preventDefault());
        alert("No se pudo consultar el inventario. Intenta de nuevo más tarde.");
        return;
    }

    form.addEventListener("submit", (event) => {
        const sedeIngresada = sedeInput.value.trim();
        const sedeEncontrada = sedes.find(
            (sede) => sede.toLocaleLowerCase() === sedeIngresada.toLocaleLowerCase()
        );

        if (!sedeEncontrada) {
            event.preventDefault();
            alert(`La sede no existe en el inventario. Sedes disponibles: ${sedes.join(", ")}`);
            return;
        }

        sedeInput.value = sedeEncontrada;
    });
});

