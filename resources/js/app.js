import 'basecoat-css/all';

// Whole-row navigation for `tr[data-href]`; keyboard users have the "Lihat" link inside the row.
document.addEventListener('click', (event) => {
    const row = event.target.closest('tr[data-href]');
    if (!row || event.target.closest('a, button, input, label, [data-no-row-click]') || window.getSelection().toString()) return;

    if (event.ctrlKey || event.metaKey) window.open(row.dataset.href, '_blank');
    else window.location.assign(row.dataset.href);
});
