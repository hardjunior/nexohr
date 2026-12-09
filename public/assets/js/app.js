document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-toggle-target]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.getAttribute('data-toggle-target'));
            if (target) {
                target.style.display = target.style.display === 'none' ? 'block' : 'none';
            }
        });
    });

    const kmInput = document.querySelector('[data-km-distance]');
    const kmRate = document.querySelector('[data-km-rate]');
    const kmPreview = document.querySelector('[data-km-preview]');
    if (kmInput && kmRate && kmPreview) {
        const recalc = () => {
            const dist = parseFloat((kmInput.value || '0').replace(',', '.')) || 0;
            const rate = parseFloat(kmRate.getAttribute('data-km-rate') || '0.36') || 0.36;
            kmPreview.textContent = (dist * rate).toFixed(2).replace('.', ',') + ' €';
        };
        kmInput.addEventListener('input', recalc);
        recalc();
    }

    const showcaseTabs = document.querySelectorAll('[data-showcase-tab]');
    const showcasePanels = document.querySelectorAll('[data-showcase-panel]');
    if (showcaseTabs.length && showcasePanels.length) {
        showcaseTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const targetId = tab.getAttribute('data-showcase-tab');
                showcaseTabs.forEach((t) => t.setAttribute('aria-selected', t === tab ? 'true' : 'false'));
                showcasePanels.forEach((p) => {
                    p.classList.toggle('active', p.getAttribute('data-showcase-panel') === targetId);
                });
            });
        });
    }
});
