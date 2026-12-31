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
    const hideToastLater = () => {
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toast.hidden = true; }, 5000);
    };
    if (toast && !toast.hidden) hideToastLater();

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!confirm(form.dataset.confirm)) e.preventDefault();
        });
    });

    // The server checks the size as well; this avoids a long upload that would be refused.
    document.querySelectorAll('input[data-max-bytes]').forEach((input) => {
        input.addEventListener('change', () => {
            const tooLarge = input.files[0]?.size > Number(input.dataset.maxBytes);
            input.setCustomValidity(tooLarge ? input.dataset.tooLarge : '');
            input.reportValidity();
        });
    });

    // A double click must not register the same letter twice.
    document.querySelectorAll('form[data-submit-once]').forEach((form) => {
        const button = form.querySelector('[type=submit]');
        form.addEventListener('submit', (e) => { button.disabled = !e.defaultPrevented; });
        addEventListener('pageshow', () => { button.disabled = false; });
    });

    const account = document.querySelector('.account');
    document.addEventListener('click', (e) => {
        if (account?.open && !account.contains(e.target)) account.open = false;
    });

    document.querySelectorAll('form[data-template-form]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            toast.textContent = toast.dataset.templateText;
            toast.hidden = false;
            hideToastLater();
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
            tooltip.textContent = `${month}\n${chart.dataset.incoming}: ${incoming}\n${chart.dataset.outgoing}: ${outgoing}`;
            tooltip.hidden = false;
            tooltip.style.left = `${index > rows.length / 2 ? x * scale - tooltip.offsetWidth - 12 : x * scale + 12}px`;
        });
        chart.addEventListener('pointerleave', () => {
            crosshair.setAttribute('hidden', '');
            tooltip.hidden = true;
        });
    }
})();
