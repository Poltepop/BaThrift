document.addEventListener('DOMContentLoaded', function () {
    // 1. Copy Order Code + Toast
    var toast = document.getElementById('rp-copy-toast');
    document.querySelectorAll('.rp-copy-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var code = btn.getAttribute('data-copy') || '';
            if (!code || !navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(code).then(function () {
                if (toast) {
                    toast.removeAttribute('hidden');
                    setTimeout(function () {
                        toast.setAttribute('hidden', 'hidden');
                    }, 2000);
                }
            });
        });
    });

    // 2. Modal Upload Bukti Pembayaran
    var uploadModal = document.getElementById('rp-upload-modal');
    var closeBtn = document.getElementById('up-close-btn');
    var cancelBtn = document.getElementById('up-cancel-btn');

    function closeUploadModal() {
        if (uploadModal) {
            uploadModal.setAttribute('hidden', 'hidden');
        }
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', closeUploadModal);
    }
    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeUploadModal);
    }

    document.querySelectorAll('.js-open-upload').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('up-order-id').value = btn.getAttribute('data-order-id') || '';
            document.getElementById('up-order-code').textContent = btn.getAttribute('data-order-code') || '';
            document.getElementById('up-total-fmt').textContent = btn.getAttribute('data-total-fmt') || '';
            document.getElementById('up-amount').value = btn.getAttribute('data-total-raw') || '';

            if (uploadModal) {
                uploadModal.removeAttribute('hidden');
            }
        });
    });
});
