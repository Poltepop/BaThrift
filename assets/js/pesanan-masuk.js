document.addEventListener('DOMContentLoaded', function () {
    // 1. Copy Order Code + Toast
    var toast = document.getElementById('pm-copy-toast');
    var toastText = document.getElementById('pm-toast-text');
    document.querySelectorAll('.js-copy-code').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var code = btn.getAttribute('data-copy') || '';
            if (!code || !navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(code).then(function () {
                if (toast && toastText) {
                    toastText.textContent = 'Nomor order ' + code + ' disalin!';
                    toast.removeAttribute('hidden');
                    setTimeout(function () {
                        toast.setAttribute('hidden', 'hidden');
                    }, 2000);
                }
            });
        });
    });

    // 2. Modal Input / Edit Resi Pengiriman
    var shipModal = document.getElementById('pm-ship-modal');
    var shipTitle = document.getElementById('pm-ship-title');
    var shipOrderId = document.getElementById('pm-ship-order-id');
    var shipOrderCode = document.getElementById('pm-ship-order-code');
    var trackingInput = document.getElementById('pm-tracking-input');
    var closeBtn = document.getElementById('pm-ship-close-btn');
    var cancelBtn = document.getElementById('pm-ship-cancel-btn');

    function closeShipModal() {
        if (shipModal) {
            shipModal.setAttribute('hidden', 'hidden');
        }
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', closeShipModal);
    }
    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeShipModal);
    }

    document.querySelectorAll('.js-open-ship').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var mode = btn.getAttribute('data-mode') || 'ship';
            if (shipTitle) {
                shipTitle.textContent = mode === 'edit' ? 'UBAH NOMOR RESI' : 'PROSES & KIRIM PESANAN';
            }
            if (shipOrderId) {
                shipOrderId.value = btn.getAttribute('data-order-id') || '';
            }
            if (shipOrderCode) {
                shipOrderCode.textContent = btn.getAttribute('data-order-code') || '';
            }
            if (trackingInput) {
                trackingInput.value = btn.getAttribute('data-resi') || '';
            }
            if (shipModal) {
                shipModal.removeAttribute('hidden');
            }
        });
    });

    // 3. Konfirmasi Batalkan Pesanan
    document.querySelectorAll('.js-confirm-cancel').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var msg = form.getAttribute('data-confirm') || 'Batalkan pesanan ini?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });
});
