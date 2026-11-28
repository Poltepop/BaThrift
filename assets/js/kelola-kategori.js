/**
 * BaThrift - Kelola Kategori Admin Interactive Script
 * Pure Vanilla JS (XHTML5 Safe, tanpa inline event handlers)
 */
(function () {
    'use strict';

    var searchInput = document.getElementById('category-search-input');
    var filterPills = document.querySelectorAll('.cat-filter-pill');
    var tableBody = document.getElementById('category-table-body');
    var allRows = tableBody ? Array.prototype.slice.call(tableBody.querySelectorAll('.cat-row')) : [];
    var filterEmptyEl = document.getElementById('cat-filter-empty');

    var perPageSelect = document.getElementById('cat-per-page');
    var paginationInfo = document.getElementById('cat-pagination-info');
    var currentPageBadge = document.getElementById('cat-current-page');
    var prevBtn = document.getElementById('btn-cat-prev');
    var nextBtn = document.getElementById('btn-cat-next');

    var activeStatusFilter = 'all';
    var searchKeyword = '';
    var currentPage = 1;
    var perPage = perPageSelect ? parseInt(perPageSelect.value, 10) : 10;

    function slugify(text) {
        return text
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/[\s_-]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    function applyFilterAndPagination() {
        var matchedRows = allRows.filter(function (row) {
            var rowStatus = row.getAttribute('data-status') || '';
            var rowSearch = row.getAttribute('data-search') || '';
            var matchesStatus = (activeStatusFilter === 'all') || (rowStatus === activeStatusFilter);
            var matchesSearch = (searchKeyword === '') || (rowSearch.indexOf(searchKeyword) !== -1);
            return matchesStatus && matchesSearch;
        });

        var totalMatched = matchedRows.length;
        var totalPages = Math.max(1, Math.ceil(totalMatched / perPage));
        if (currentPage > totalPages) {
            currentPage = totalPages;
        }

        var startIndex = (currentPage - 1) * perPage;
        var endIndex = startIndex + perPage;

        allRows.forEach(function (row) {
            row.classList.add('is-hidden');
        });

        matchedRows.forEach(function (row, index) {
            if (index >= startIndex && index < endIndex) {
                row.classList.remove('is-hidden');
            }
        });

        if (filterEmptyEl) {
            if (allRows.length > 0 && totalMatched === 0) {
                filterEmptyEl.classList.remove('is-hidden');
            } else {
                filterEmptyEl.classList.add('is-hidden');
            }
        }

        if (paginationInfo) {
            if (totalMatched === 0) {
                paginationInfo.textContent = 'MENAMPILKAN 0 KATEGORI';
            } else {
                var displayStart = startIndex + 1;
                var displayEnd = Math.min(endIndex, totalMatched);
                paginationInfo.textContent = 'MENAMPILKAN ' + displayStart + ' - ' + displayEnd + ' DARI ' + totalMatched + ' KATEGORI';
            }
        }

        if (currentPageBadge) {
            currentPageBadge.textContent = String(currentPage);
        }
        if (prevBtn) {
            prevBtn.disabled = currentPage <= 1;
        }
        if (nextBtn) {
            nextBtn.disabled = currentPage >= totalPages;
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            searchKeyword = searchInput.value.toLowerCase().trim();
            currentPage = 1;
            applyFilterAndPagination();
        });
    }

    filterPills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            filterPills.forEach(function (p) {
                p.classList.remove('is-active');
            });
            pill.classList.add('is-active');
            activeStatusFilter = pill.getAttribute('data-filter') || 'all';
            currentPage = 1;
            applyFilterAndPagination();
        });
    });

    if (perPageSelect) {
        perPageSelect.addEventListener('change', function () {
            perPage = parseInt(perPageSelect.value, 10) || 10;
            currentPage = 1;
            applyFilterAndPagination();
        });
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            if (currentPage > 1) {
                currentPage -= 1;
                applyFilterAndPagination();
            }
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            currentPage += 1;
            applyFilterAndPagination();
        });
    }

    /* Modal Helpers */
    var modalCategory = document.getElementById('modal-category');
    var modalDelete = document.getElementById('modal-delete');
    var categoryForm = document.getElementById('category-form');
    var modalTitle = document.getElementById('modal-category-title');
    var saveBtnLabel = document.getElementById('btn-save-label');
    var editCatIdInput = document.getElementById('edit-cat-id');
    var nameInput = document.getElementById('input-cat-name');
    var slugPreviewInput = document.getElementById('input-cat-slug-preview');
    var descInput = document.getElementById('input-cat-desc');

    function toggleModal(modalEl, show) {
        if (!modalEl) {
            return;
        }
        if (show) {
            modalEl.classList.remove('is-hidden');
        } else {
            modalEl.classList.add('is-hidden');
        }
    }

    function setStatusRadio(statusValue) {
        var radios = document.querySelectorAll('input[name="cat_status"]');
        radios.forEach(function (radio) {
            radio.checked = (radio.value === statusValue);
        });
    }

    function openAddModal() {
        if (!categoryForm) {
            return;
        }
        categoryForm.setAttribute('action', categoryForm.getAttribute('data-store-url') || '');
        if (modalTitle) {
            modalTitle.textContent = 'TAMBAH KATEGORI BARU';
        }
        if (saveBtnLabel) {
            saveBtnLabel.textContent = 'SIMPAN KATEGORI';
        }
        if (editCatIdInput) {
            editCatIdInput.value = '';
        }
        if (nameInput) {
            nameInput.value = '';
        }
        if (slugPreviewInput) {
            slugPreviewInput.value = '';
        }
        if (descInput) {
            descInput.value = '';
        }
        setStatusRadio('active');
        toggleModal(modalCategory, true);
        if (nameInput) {
            nameInput.focus();
        }
    }

    function openEditModal(id, name, desc, status) {
        if (!categoryForm) {
            return;
        }
        categoryForm.setAttribute('action', categoryForm.getAttribute('data-update-url') || '');
        if (modalTitle) {
            modalTitle.textContent = 'UBAH KATEGORI: ' + name;
        }
        if (saveBtnLabel) {
            saveBtnLabel.textContent = 'PERBARUI KATEGORI';
        }
        if (editCatIdInput) {
            editCatIdInput.value = id;
        }
        if (nameInput) {
            nameInput.value = name;
        }
        if (slugPreviewInput) {
            slugPreviewInput.value = slugify(name);
        }
        if (descInput) {
            descInput.value = desc;
        }
        setStatusRadio(status === 'inactive' ? 'inactive' : 'active');
        toggleModal(modalCategory, true);
        if (nameInput) {
            nameInput.focus();
        }
    }

    if (nameInput && slugPreviewInput) {
        slugPreviewInput.value = slugify(nameInput.value || '');
        nameInput.addEventListener('input', function () {
            slugPreviewInput.value = slugify(nameInput.value);
        });
    }

    var btnCreate = document.getElementById('btn-open-create');
    if (btnCreate) {
        btnCreate.addEventListener('click', openAddModal);
    }

    var editButtons = document.querySelectorAll('.js-btn-edit');
    editButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            openEditModal(
                btn.getAttribute('data-id') || '',
                btn.getAttribute('data-name') || '',
                btn.getAttribute('data-desc') || '',
                btn.getAttribute('data-status') || 'active'
            );
        });
    });

    /* Toggle Status Submit */
    var toggleForm = document.getElementById('form-toggle-status');
    var toggleCatIdInput = document.getElementById('toggle-cat-id');
    var toggleButtons = document.querySelectorAll('.js-btn-toggle');
    toggleButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var catId = btn.getAttribute('data-id') || '';
            if (toggleForm && toggleCatIdInput && catId !== '') {
                toggleCatIdInput.value = catId;
                toggleForm.submit();
            }
        });
    });

    /* Delete Modal */
    var deleteCatIdInput = document.getElementById('delete-cat-id');
    var deleteCatNameDisplay = document.getElementById('delete-cat-name-display');
    var deleteReasonInput = document.getElementById('delete-reason-input');
    var deleteButtons = document.querySelectorAll('.js-btn-delete');

    deleteButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var catId = btn.getAttribute('data-id') || '';
            var catName = btn.getAttribute('data-name') || 'Kategori';
            if (deleteCatIdInput) {
                deleteCatIdInput.value = catId;
            }
            if (deleteCatNameDisplay) {
                deleteCatNameDisplay.textContent = '"' + catName + '" (0 barang)';
            }
            if (deleteReasonInput) {
                deleteReasonInput.value = '';
            }
            toggleModal(modalDelete, true);
            if (deleteReasonInput) {
                deleteReasonInput.focus();
            }
        });
    });

    /* Close Modal Buttons & Backdrop & Escape */
    var closeButtons = document.querySelectorAll('.js-close-modal');
    closeButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = btn.getAttribute('data-modal');
            toggleModal(document.getElementById(targetId), false);
        });
    });

    [modalCategory, modalDelete].forEach(function (modalEl) {
        if (!modalEl) {
            return;
        }
        modalEl.addEventListener('click', function (event) {
            if (event.target === modalEl) {
                toggleModal(modalEl, false);
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            toggleModal(modalCategory, false);
            toggleModal(modalDelete, false);
        }
    });

    applyFilterAndPagination();
})();
