(() => {
    'use strict';

    const body = document.body;
    const smallScreen = matchMedia('(max-width: 900px)');

    document.querySelector('[data-menu-toggle]')?.addEventListener('click', () => {
        body.classList.toggle(smallScreen.matches ? 'menu-open' : 'menu-collapsed');
    });
    document.querySelector('[data-menu-close]')?.addEventListener('click', () => body.classList.remove('menu-open'));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') body.classList.remove('menu-open');
    });

    // Template forms have no save route yet.
    const toast = document.querySelector('[data-toast]');
    let toastTimer;
    document.querySelectorAll('form[data-template-form]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            toast.textContent = 'Ini paparan templat. Tiada maklumat dihantar atau disimpan.';
            toast.hidden = false;
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => { toast.hidden = true; }, 5000);
        });
    });

    const chart = document.querySelector('[data-chart]');
    if (chart) {
        const svg = chart.querySelector('svg');
        const crosshair = chart.querySelector('[data-crosshair]');
        const tooltip = chart.querySelector('[data-tooltip]');
        const rows = [...document.querySelectorAll('[data-chart-table] tbody tr')]
            .map((tr) => [...tr.cells].map((td) => td.textContent));
        const left = Number(chart.dataset.left);
        const right = Number(chart.dataset.right);
        const step = (right - left) / (rows.length - 1);

        chart.addEventListener('pointermove', (e) => {
            const box = svg.getBoundingClientRect();
            const scale = box.width / svg.viewBox.baseVal.width;
            const nearest = Math.round(((e.clientX - box.left) / scale - left) / step);
            const index = Math.max(0, Math.min(rows.length - 1, nearest));
            const x = left + index * step;
            const [month, incoming, outgoing] = rows[index];

            crosshair.setAttribute('x1', x);
            crosshair.setAttribute('x2', x);
            crosshair.removeAttribute('hidden');
            tooltip.textContent = `${month}\nMasuk: ${incoming}\nKeluar: ${outgoing}`;
            tooltip.hidden = false;
            tooltip.style.left = `${index > rows.length / 2 ? x * scale - tooltip.offsetWidth - 12 : x * scale + 12}px`;
        });
        chart.addEventListener('pointerleave', () => {
            crosshair.setAttribute('hidden', '');
            tooltip.hidden = true;
        });
    }
})();
