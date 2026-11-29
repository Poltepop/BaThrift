document.addEventListener('DOMContentLoaded', function () {
    // 1. Copy Order Code
    var copyBtns = document.querySelectorAll('.po-copy-btn');
    copyBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var code = btn.getAttribute('data-copy') || '';
            if (!code || !navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(code);
        });
    });

    // 2. Date Preset Buttons
    var fromInput = document.getElementById('filter-from');
    var toInput = document.getElementById('filter-to');
    var filterForm = document.getElementById('po-filter-form');

    function formatYmd(dateObj) {
        var y = dateObj.getFullYear();
        var m = String(dateObj.getMonth() + 1).padStart(2, '0');
        var d = String(dateObj.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + d;
    }

    var presetBtns = document.querySelectorAll('.po-preset-btn');
    presetBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var preset = btn.getAttribute('data-preset');
            var now = new Date();
            var start = new Date();

            if (preset === 'today') {
                start = now;
            } else if (preset === '7days') {
                start.setDate(now.getDate() - 6);
            } else if (preset === 'month') {
                start = new Date(now.getFullYear(), now.getMonth(), 1);
            }

            if (fromInput && toInput) {
                fromInput.value = formatYmd(start);
                toInput.value = formatYmd(now);
            }
            if (filterForm) {
                filterForm.submit();
            }
        });
    });

    // 3. Modals
    function openModal(id) {
        var el = document.getElementById(id);
        if (el) {
            el.removeAttribute('hidden');
        }
    }

    function closeModal(id) {
        var el = document.getElementById(id);
        if (el) {
            el.setAttribute('hidden', 'hidden');
        }
    }

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            closeModal(btn.getAttribute('data-close-modal'));
        });
    });

    // Modal Proof
    document.querySelectorAll('.js-open-proof').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('proof-order-code').textContent = btn.getAttribute('data-order-code') || '';
            document.getElementById('proof-bank').textContent = btn.getAttribute('data-bank') || '-';
            document.getElementById('proof-holder').textContent = btn.getAttribute('data-holder') || '-';
            document.getElementById('proof-amount').textContent = btn.getAttribute('data-amount') || '-';

            var photo = btn.getAttribute('data-photo') || '';
            var imgEl = document.getElementById('proof-img');
            if (imgEl) {
                imgEl.src = photo ? '/assets/img/payments/' + photo : '';
            }
            openModal('modal-proof');
        });
    });

    // Modal Reject Payment
    document.querySelectorAll('.js-open-reject').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('reject-order-code').textContent = btn.getAttribute('data-order-code') || '';
            document.getElementById('reject-order-id').value = btn.getAttribute('data-order-id') || '';
            document.getElementById('reject-payment-id').value = btn.getAttribute('data-payment-id') || '';
            openModal('modal-reject');
        });
    });

    // Modal Force Cancel
    document.querySelectorAll('.js-open-cancel').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('cancel-order-code').textContent = btn.getAttribute('data-order-code') || '';
            document.getElementById('cancel-order-id').value = btn.getAttribute('data-order-id') || '';
            openModal('modal-cancel');
        });
    });
});
