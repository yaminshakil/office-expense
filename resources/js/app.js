import './bootstrap';

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

/**
 * Give every table cell its column name (data-label) so the phone layout
 * in app.css can show "Date ..... 17 Dec 2026" on each card row, and copy
 * the header's col-xl / col-2xl class so the whole column hides together.
 */
function labelTableCells(root = document) {
    root.querySelectorAll('table.table:not(.no-stack)').forEach((table) => {
        const headers = [];
        const hideClasses = [];
        table.querySelectorAll('thead tr:first-child th').forEach((th) => {
            const span = th.colSpan || 1;
            const hide = ['col-xl', 'col-2xl'].find((c) => th.classList.contains(c));
            for (let i = 0; i < span; i++) {
                headers.push(th.textContent.trim());
                hideClasses.push(hide);
            }
        });
        if (! headers.length) return;

        table.querySelectorAll('tbody tr').forEach((tr) => {
            let col = 0;
            [...tr.children].forEach((td) => {
                const span = td.colSpan || 1;
                if (span === 1 && headers[col] && ! td.hasAttribute('data-label')) {
                    td.setAttribute('data-label', headers[col]);
                }
                if (span === 1 && hideClasses[col]) td.classList.add(hideClasses[col]);
                col += span;
            });
        });
    });
}

window.labelTableCells = labelTableCells;
document.addEventListener('DOMContentLoaded', () => labelTableCells());

Alpine.start();
