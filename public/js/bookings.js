(() => {
    const instructions = document.getElementById('payment-instructions');
    if (instructions) {
        const method = document.getElementById('method');
        const update = () => {
            for (const note of instructions.children) note.hidden = note.dataset.payment !== method.value;
        };
        method.addEventListener('change', update);
        update();
    }
    const form = document.getElementById('quote-form');
    const confirmation = document.querySelector('#confirm-quote button');
    if (form && confirmation) form.addEventListener('input', () => {
        confirmation.disabled = true;
        confirmation.textContent = window.CargoI18n?.t('Recalculate after editing') || 'Recalculate after editing';
    });
})();
