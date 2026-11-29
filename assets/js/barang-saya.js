/**
 * BaThrift - Interaktivitas Halaman Barang Saya (Inventaris Penjual)
 * XHTML-Safe, Native DOM Manipulation tanpa Inline Event Handlers
 */

document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('inventory-search');
    const categoryFilter = document.getElementById('category-filter');
    const statusChips = document.querySelectorAll('.inv-chip[data-status]');
    const tableBody = document.getElementById('inventory-table-body');
    const selectAllCheckbox = document.getElementById('select-all-items');
    const paginationInfo = document.getElementById('inv-pagination-info');
    const paginationBtns = document.getElementById('inv-pagination-btns');
    const emptyFilterRow = document.getElementById('inv-empty-filter-row');

    const deleteModal = document.getElementById('delete-modal');
    const deleteItemIdInput = document.getElementById('delete-item-id');
    const deleteItemTitleEl = document.getElementById('delete-item-title');
    const deleteItemSkuEl = document.getElementById('delete-item-sku');
    const deleteCloseBtns = document.querySelectorAll('.inv-modal-dismiss');

    const ITEMS_PER_PAGE = 7;
    let activeStatus = 'all';
    let currentPage = 1;

    function getItemRows() {
        if (!tableBody) {
            return [];
        }
        return Array.prototype.slice.call(tableBody.querySelectorAll('tr.inv-item-row'));
    }

    function getFilteredRows() {
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const selectedCategory = categoryFilter ? categoryFilter.value : 'all';

        return getItemRows().filter(function (row) {
            const rowStatus = row.getAttribute('data-status') || '';
            const rowCat = row.getAttribute('data-category-id') || '';
            const rowSearch = (row.getAttribute('data-search') || '').toLowerCase();

            const matchStatus = activeStatus === 'all' || rowStatus === activeStatus;
            const matchCategory = selectedCategory === 'all' || rowCat === selectedCategory;
            const matchSearch = query === '' || rowSearch.indexOf(query) !== -1;

            return matchStatus && matchCategory && matchSearch;
        });
    }

    function renderPagination(totalFiltered, totalPages) {
        if (!paginationInfo || !paginationBtns) {
            return;
        }

        if (totalFiltered === 0) {
            paginationInfo.textContent = 'Menampilkan 0 dari 0 kurasi pakaian';
        } else {
            const startNum = (currentPage - 1) * ITEMS_PER_PAGE + 1;
            const endNum = Math.min(currentPage * ITEMS_PER_PAGE, totalFiltered);
            paginationInfo.textContent = 'Menampilkan ' + startNum + '-' + endNum + ' dari ' + totalFiltered + ' total kurasi pakaian';
        }

        while (paginationBtns.firstChild) {
            paginationBtns.removeChild(paginationBtns.firstChild);
        }

        if (totalPages <= 1) {
            return;
        }

        const prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = 'inv-page-btn';
        prevBtn.textContent = '\u00AB Sebelumnya';
        if (currentPage <= 1) {
            prevBtn.disabled = true;
        }
        prevBtn.addEventListener('click', function () {
            if (currentPage > 1) {
                currentPage -= 1;
                applyFilters();
            }
        });
        paginationBtns.appendChild(prevBtn);

        for (let page = 1; page <= totalPages; page += 1) {
            const pageBtn = document.createElement('button');
            pageBtn.type = 'button';
            pageBtn.className = page === currentPage ? 'inv-page-btn is-active' : 'inv-page-btn';
            pageBtn.textContent = String(page);
            pageBtn.addEventListener('click', (function (targetPage) {
                return function () {
                    currentPage = targetPage;
                    applyFilters();
                };
            })(page));
            paginationBtns.appendChild(pageBtn);
        }

        const nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = 'inv-page-btn';
        nextBtn.textContent = 'Selanjutnya \u00BB';
        if (currentPage >= totalPages) {
            nextBtn.disabled = true;
        }
        nextBtn.addEventListener('click', function () {
            if (currentPage < totalPages) {
                currentPage += 1;
                applyFilters();
            }
        });
        paginationBtns.appendChild(nextBtn);
    }

    function applyFilters() {
        const allRows = getItemRows();
        const filtered = getFilteredRows();
        const totalFiltered = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalFiltered / ITEMS_PER_PAGE));

        if (currentPage > totalPages) {
            currentPage = totalPages;
        }

        const startIdx = (currentPage - 1) * ITEMS_PER_PAGE;
        const endIdx = startIdx + ITEMS_PER_PAGE;
        const visibleSet = new Set(filtered.slice(startIdx, endIdx));

        allRows.forEach(function (row) {
            if (visibleSet.has(row)) {
                row.classList.remove('is-hidden');
            } else {
                row.classList.add('is-hidden');
            }
        });

        if (emptyFilterRow) {
            if (allRows.length > 0 && totalFiltered === 0) {
                emptyFilterRow.classList.remove('is-hidden');
            } else {
                emptyFilterRow.classList.add('is-hidden');
            }
        }

        renderPagination(totalFiltered, totalPages);
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            currentPage = 1;
            applyFilters();
        });
    }

    if (categoryFilter) {
        categoryFilter.addEventListener('change', function () {
            currentPage = 1;
            applyFilters();
        });
    }

    statusChips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            statusChips.forEach(function (c) {
                c.classList.remove('is-active');
            });
            chip.classList.add('is-active');
            activeStatus = chip.getAttribute('data-status') || 'all';
            currentPage = 1;
            applyFilters();
        });
    });

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function () {
            const checked = selectAllCheckbox.checked;
            getItemRows().forEach(function (row) {
                if (row.classList.contains('is-hidden')) {
                    return;
                }
                const cb = row.querySelector('.inv-row-check');
                if (cb && !cb.disabled) {
                    cb.checked = checked;
                }
            });
        });
    }

    function openDeleteModal(itemId, itemName, itemSku) {
        if (!deleteModal) {
            return;
        }
        if (deleteItemIdInput) {
            deleteItemIdInput.value = itemId;
        }
        if (deleteItemTitleEl) {
            deleteItemTitleEl.textContent = '"' + itemName + '"';
        }
        if (deleteItemSkuEl) {
            deleteItemSkuEl.textContent = itemSku;
        }
        deleteModal.classList.remove('is-hidden');
    }

    function closeDeleteModal() {
        if (deleteModal) {
            deleteModal.classList.add('is-hidden');
        }
    }

    document.querySelectorAll('.btn-open-delete-modal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const itemId = btn.getAttribute('data-item-id') || '';
            const itemName = btn.getAttribute('data-item-name') || '';
            const itemSku = btn.getAttribute('data-item-sku') || '';
            openDeleteModal(itemId, itemName, itemSku);
        });
    });

    deleteCloseBtns.forEach(function (btn) {
        btn.addEventListener('click', closeDeleteModal);
    });

    if (deleteModal) {
        deleteModal.addEventListener('click', function (e) {
            if (e.target === deleteModal) {
                closeDeleteModal();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && deleteModal && !deleteModal.classList.contains('is-hidden')) {
            closeDeleteModal();
        }
    });

    applyFilters();
});
