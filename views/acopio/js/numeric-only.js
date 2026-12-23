document.addEventListener('input', (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || !input.matches('[data-numeric-only]')) return;

    input.value = input.value.replace(/\D/g, '');
    const minimum = Number(input.dataset.min ?? 0);
    input.setCustomValidity(
        input.value !== '' && Number(input.value) < minimum
            ? `Ingresa una cantidad igual o mayor que ${minimum}.`
            : ''
    );
});
