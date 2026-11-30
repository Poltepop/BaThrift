document.addEventListener('DOMContentLoaded', function () {
    // 1. Modal Preview Detail Barang
    var prevModal = document.getElementById('mb-preview-modal');
    var prevId = document.getElementById('mb-prev-id');
    var prevImg = document.getElementById('mb-prev-img');
    var prevName = document.getElementById('mb-prev-name');
    var prevStore = document.getElementById('mb-prev-store');
    var prevStoreStatus = document.getElementById('mb-prev-store-status');
    var prevCreated = document.getElementById('mb-prev-created');
    var prevStatus = document.getElementById('mb-prev-status');
    var prevReports = document.getElementById('mb-prev-reports');
    var prevCategory = document.getElementById('mb-prev-category');
    var prevPrice = document.getElementById('mb-prev-price');
    var prevSize = document.getElementById('mb-prev-size');
    var prevCondition = document.getElementById('mb-prev-condition');
    var prevDesc = document.getElementById('mb-prev-desc');
    var prevDefectWrap = document.getElementById('mb-prev-defect-wrap');
    var prevDefect = document.getElementById('mb-prev-defect');
    var prevCloseBtn = document.getElementById('mb-prev-close-btn');
    var prevOkBtn = document.getElementById('mb-prev-ok-btn');

    function closePreview() {
        if (prevModal) {
            prevModal.setAttribute('hidden', 'hidden');
        }
    }

    if (prevCloseBtn) {
        prevCloseBtn.addEventListener('click', closePreview);
    }
    if (prevOkBtn) {
        prevOkBtn.addEventListener('click', closePreview);
    }

    document.querySelectorAll('.js-open-preview').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (prevId) {
                prevId.textContent = btn.getAttribute('data-id') || '';
            }
            if (prevImg) {
                prevImg.setAttribute('src', btn.getAttribute('data-photo') || '');
            }
            if (prevName) {
                prevName.textContent = btn.getAttribute('data-name') || '';
            }
            if (prevStore) {
                prevStore.textContent = btn.getAttribute('data-store') || '';
            }
            if (prevStoreStatus) {
                prevStoreStatus.textContent = btn.getAttribute('data-store-status') || '';
            }
            if (prevCreated) {
                prevCreated.textContent = btn.getAttribute('data-created') || '';
            }
            if (prevStatus) {
                prevStatus.textContent = btn.getAttribute('data-status') || '';
            }
            if (prevCategory) {
                prevCategory.textContent = btn.getAttribute('data-category') || '';
            }
            if (prevPrice) {
                prevPrice.textContent = btn.getAttribute('data-price') || '';
            }
            if (prevSize) {
                prevSize.textContent = btn.getAttribute('data-size') || '';
            }
            if (prevCondition) {
                prevCondition.textContent = btn.getAttribute('data-condition') || '';
            }
            var repCount = parseInt(btn.getAttribute('data-reports') || '0', 10);
            if (prevReports) {
                if (repCount > 0) {
                    prevReports.textContent = repCount + ' LAPORAN PENDING';
                    prevReports.removeAttribute('hidden');
                } else {
                    prevReports.setAttribute('hidden', 'hidden');
                }
            }
            if (prevDesc) {
                prevDesc.textContent = btn.getAttribute('data-desc') || '';
            }
            var defect = btn.getAttribute('data-defect') || '';
            if (prevDefectWrap && prevDefect) {
                if (defect !== '') {
                    prevDefect.textContent = defect;
                    prevDefectWrap.removeAttribute('hidden');
                } else {
                    prevDefectWrap.setAttribute('hidden', 'hidden');
                }
            }
            if (prevModal) {
                prevModal.removeAttribute('hidden');
            }
        });
    });

    // 2. Modal Takedown Barang
    var tdModal = document.getElementById('mb-takedown-modal');
    var tdIdInput = document.getElementById('mb-td-item-id');
    var tdNameEl = document.getElementById('mb-td-item-name');
    var tdReasonInput = document.getElementById('mb-td-reason');
    var tdCloseBtn = document.getElementById('mb-td-close-btn');
    var tdCancelBtn = document.getElementById('mb-td-cancel-btn');

    function closeTakedown() {
        if (tdModal) {
            tdModal.setAttribute('hidden', 'hidden');
        }
    }

    if (tdCloseBtn) {
        tdCloseBtn.addEventListener('click', closeTakedown);
    }
    if (tdCancelBtn) {
        tdCancelBtn.addEventListener('click', closeTakedown);
    }

    document.querySelectorAll('.js-open-takedown').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (tdIdInput) {
                tdIdInput.value = btn.getAttribute('data-item-id') || '';
            }
            if (tdNameEl) {
                tdNameEl.textContent = btn.getAttribute('data-item-name') || '';
            }
            if (tdReasonInput) {
                tdReasonInput.value = '';
            }
            if (tdModal) {
                tdModal.removeAttribute('hidden');
            }
        });
    });

    // 3. Konfirmasi Pulihkan Barang
    document.querySelectorAll('.js-confirm-restore').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var msg = form.getAttribute('data-confirm') || 'Pulihkan barang ini ke katalog?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });
});
