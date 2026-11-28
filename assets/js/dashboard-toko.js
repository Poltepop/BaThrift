/**
 * BaThrift - JavaScript Interaktivitas Dashboard Toko
 * XHTML-Safe, Native DOM Manipulation tanpa Inline Event Handlers
 */

document.addEventListener('DOMContentLoaded', function () {
    const filterContainer = document.getElementById('seller-filter-pills');
    const searchInput = document.getElementById('seller-order-search');
    const orderRows = document.querySelectorAll('.seller-order-row');
    let activeFilter = 'all';

    function applyOrderFilters() {
        const keyword = searchInput ? searchInput.value.trim().toLowerCase() : '';

        orderRows.forEach(function (row) {
            const group = row.getAttribute('data-filter-group') || 'all';
            const haystack = row.getAttribute('data-search') || '';
            const matchesFilter = activeFilter === 'all' || group === activeFilter;
            const matchesSearch = !keyword || haystack.indexOf(keyword) !== -1;

            if (matchesFilter && matchesSearch) {
                row.classList.remove('is-hidden');
            } else {
                row.classList.add('is-hidden');
            }
        });
    }

    if (filterContainer) {
        const pills = filterContainer.querySelectorAll('.filter-pill');
        pills.forEach(function (pill) {
            pill.addEventListener('click', function () {
                activeFilter = pill.getAttribute('data-filter') || 'all';
                pills.forEach(function (p) {
                    p.classList.remove('filter-pill-active');
                });
                pill.classList.add('filter-pill-active');
                applyOrderFilters();
            });
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyOrderFilters);
    }

    // Salin kode pesanan
    document.querySelectorAll('.btn-copy-order').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            const code = btn.getAttribute('data-copy') || '';
            const icon = btn.querySelector('.material-symbols-outlined');
            if (code && navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code);
            }
            if (icon) {
                icon.textContent = 'done';
                setTimeout(function () {
                    icon.textContent = 'content_copy';
                }, 1500);
            }
        });
    });
});
