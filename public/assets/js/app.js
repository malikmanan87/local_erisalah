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

    const toast = document.querySelector('[data-toast]:not([hidden])');
    if (toast) setTimeout(() => { toast.hidden = true; }, 5000);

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

    // Letters open on the same page. Phones, and browsers without a PDF viewer, follow the link instead.
    const viewer = document.querySelector('[data-pdf-viewer]');
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[data-pdf]');
        if (!link || !viewer || !navigator.pdfViewerEnabled || smallScreen.matches || e.ctrlKey || e.metaKey || e.shiftKey) return;

        e.preventDefault();
        const frame = document.createElement('iframe');
        frame.title = viewer.querySelector('h2').textContent = link.textContent;
        frame.src = viewer.querySelector('[data-pdf-tab]').href = link.href;
        viewer.append(frame);
        viewer.showModal();
    });
    viewer?.addEventListener('click', (e) => {
        if (e.target === viewer) viewer.close();
    });
    viewer?.addEventListener('close', () => viewer.querySelector('iframe')?.remove());

    // A double click must not register the same letter twice.
    document.querySelectorAll('form[data-submit-once]').forEach((form) => {
        const button = form.querySelector('[type=submit]');
        form.addEventListener('submit', (e) => { button.disabled = !e.defaultPrevented; });
        addEventListener('pageshow', () => { button.disabled = false; });
    });

    // Shows what the next letter number will look like while its format is being typed.
    const numbers = document.querySelector('form[data-number-settings]');
    if (numbers) {
        const show = () => numbers.querySelectorAll('[data-preview]').forEach((preview) => {
            const type = preview.dataset.preview;
            const digits = type === 'reference' ? 1 : Number(numbers.elements.number_digits.value);
            preview.textContent = numbers.elements[`${type}_format`].value.trim()
                .replaceAll('{DEPT}', numbers.dataset.code)
                .replaceAll('{YEAR}', numbers.dataset.year)
                .replaceAll('{NO}', (numbers.elements[`${type}_next`]?.value ?? '1').padStart(digits, '0')) || '-';
        });
        numbers.addEventListener('input', show);
        show();
    }

    document.querySelector('[data-print]')?.addEventListener('click', () => print());

    const account = document.querySelector('.account');
    document.addEventListener('click', (e) => {
        if (account?.open && !account.contains(e.target)) account.open = false;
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
