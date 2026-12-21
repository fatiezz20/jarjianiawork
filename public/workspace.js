const nonNegative = value => Math.max(0, Number(value) || 0);
const toCents = value => Math.round((nonNegative(value) + Number.EPSILON) * 100);

export function calculateInvoice(lines, discount = 0, taxRate = 0, paid = 0) {
    const lineTotals = lines.map(line => Math.round(toCents(line.unitPrice) * nonNegative(line.quantity)));
    const subtotal = lineTotals.reduce((sum, amount) => sum + amount, 0);
    const discountTotal = Math.min(subtotal, toCents(discount));
    const net = subtotal - discountTotal;
    const tax = Math.round(net * Math.min(100, nonNegative(taxRate)) / 100);
    const total = net + tax;
    const paidTotal = Math.min(total, toCents(paid));

    return { lineTotals, subtotal, discount: discountTotal, tax, total, paid: paidTotal, balance: total - paidTotal };
}

function initializeWorkspace() {
    const sidebar = document.querySelector('#workspace-sidebar');
    const toggle = document.querySelector('.open-menu');
    const close = document.querySelector('.close-menu');
    const backdrop = document.querySelector('.menu-backdrop');
    const mobile = window.matchMedia('(max-width: 700px)');

    function setMenuOpen(open, restoreFocus = false) {
        sidebar.classList.toggle('is-open', open);
        sidebar.inert = mobile.matches && !open;
        toggle.setAttribute('aria-expanded', String(open));
        backdrop.hidden = !open;
        if (open) close.focus();
        if (restoreFocus) toggle.focus();
    }

    toggle.addEventListener('click', () => setMenuOpen(true));
    close.addEventListener('click', () => setMenuOpen(false, true));
    backdrop.addEventListener('click', () => setMenuOpen(false, true));
    mobile.addEventListener('change', () => setMenuOpen(false));
    setMenuOpen(false);

    document.addEventListener('keydown', event => {
        if (!sidebar.classList.contains('is-open')) return;
        if (event.key === 'Escape') setMenuOpen(false, true);
        if (event.key !== 'Tab') return;

        const controls = [...sidebar.querySelectorAll('a, button')];
        const first = controls[0];
        const last = controls[controls.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    const form = document.querySelector('#document-form');
    form.addEventListener('submit', event => event.preventDefault());

    for (const [startId, endId] of [['departure-date', 'return-date'], ['check-in', 'check-out'], ['invoice-date', 'due-date']]) {
        const start = document.getElementById(startId);
        const end = document.getElementById(endId);
        if (!start || !end) continue;
        start.addEventListener('input', () => {
            if (start.value) end.min = start.value;
            else end.removeAttribute('min');
        });
    }

    if (document.querySelector('#invoice-lines')) initializeInvoice();

    function preparePrint() {
        form.querySelectorAll('.print-value').forEach(copy => copy.remove());
        form.querySelectorAll('input:not([type="checkbox"]), select, textarea').forEach(control => {
            const copy = document.createElement('span');
            copy.className = 'print-value';
            copy.textContent = control.tagName === 'SELECT'
                ? (control.value ? control.selectedOptions[0].textContent : '\u00a0')
                : (control.value || '\u00a0');
            control.insertAdjacentElement('afterend', copy);
        });
        document.body.classList.add('print-prepared');
    }

    document.querySelector('[data-print-document]').addEventListener('click', () => {
        if (form.reportValidity()) window.print();
    });
    window.addEventListener('beforeprint', preparePrint);
    window.addEventListener('afterprint', () => document.body.classList.remove('print-prepared'));
}

function initializeInvoice() {
    const lines = document.querySelector('#invoice-lines');
    const discount = document.querySelector('#discount');
    const taxRate = document.querySelector('#tax-rate');
    const paid = document.querySelector('#amount-paid');
    const currency = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' });

    function updateTotals() {
        const rows = [...lines.querySelectorAll('.invoice-line')];
        const items = rows.map(row => ({ quantity: row.querySelector('[data-quantity]').value, unitPrice: row.querySelector('[data-price]').value }));
        const totals = calculateInvoice(items, discount.value, taxRate.value, paid.value);

        rows.forEach((row, index) => {
            row.querySelector('.line-total').value = currency.format(totals.lineTotals[index] / 100);
            row.querySelector('.remove-line').disabled = rows.length === 1;
        });

        const outputs = { subtotal: totals.subtotal, 'discount-total': totals.discount, 'tax-total': totals.tax, 'grand-total': totals.total, 'paid-total': totals.paid, 'balance-total': totals.balance };
        for (const [id, amount] of Object.entries(outputs)) document.getElementById(id).value = currency.format(amount / 100);

        discount.max = (totals.subtotal / 100).toFixed(2);
        paid.max = (totals.total / 100).toFixed(2);
    }

    document.querySelector('#document-form').addEventListener('input', updateTotals);
    document.querySelector('#add-invoice-line').addEventListener('click', () => {
        lines.append(document.querySelector('#invoice-line-template').content.cloneNode(true));
        updateTotals();
        lines.lastElementChild.querySelector('input').focus();
    });
    lines.addEventListener('click', event => {
        const button = event.target.closest('.remove-line');
        if (!button || lines.children.length <= 1) return;
        const row = button.closest('.invoice-line');
        const next = row.nextElementSibling || row.previousElementSibling;
        row.remove();
        updateTotals();
        next.querySelector('input').focus();
    });

    updateTotals();
}

if (typeof document !== 'undefined') initializeWorkspace();
