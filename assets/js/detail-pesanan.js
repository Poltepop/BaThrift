document.addEventListener('DOMContentLoaded', function () {
    // 1. Copy Text + Toast
    var toast = document.getElementById('dp-copy-toast');
    var toastText = document.getElementById('dp-toast-text');
    document.querySelectorAll('.js-copy-text').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var val = btn.getAttribute('data-copy') || '';
            var msg = btn.getAttribute('data-toast') || 'Berhasil disalin!';
            if (!val || !navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(val).then(function () {
                if (toast && toastText) {
                    toastText.textContent = msg;
                    toast.removeAttribute('hidden');
                    setTimeout(function () {
                        toast.setAttribute('hidden', 'hidden');
                    }, 2200);
                }
            });
        });
    });

    // 2. Modal Upload Bukti Pembayaran
    var uploadModal = document.getElementById('dp-upload-modal');
    var openUploadBtn = document.getElementById('dp-open-upload-btn');
    var closeUploadBtn = document.getElementById('dp-up-close-btn');
    var cancelUploadBtn = document.getElementById('dp-up-cancel-btn');

    function closeUploadModal() {
        if (uploadModal) {
            uploadModal.setAttribute('hidden', 'hidden');
        }
    }

    if (openUploadBtn && uploadModal) {
        openUploadBtn.addEventListener('click', function () {
            uploadModal.removeAttribute('hidden');
        });
    }
    if (closeUploadBtn) {
        closeUploadBtn.addEventListener('click', closeUploadModal);
    }
    if (cancelUploadBtn) {
        cancelUploadBtn.addEventListener('click', closeUploadModal);
    }

    // 3. Modal Preview Bukti Transfer
    var proofModal = document.getElementById('dp-proof-modal');
    var proofImg = document.getElementById('dp-proof-preview-img');
    var closeProofBtn = document.getElementById('dp-proof-close-btn');

    function closeProofModal() {
        if (proofModal) {
            proofModal.setAttribute('hidden', 'hidden');
        }
    }

    if (closeProofBtn) {
        closeProofBtn.addEventListener('click', closeProofModal);
    }

    document.querySelectorAll('.js-preview-proof').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-proof-url') || '';
            if (url && proofImg && proofModal) {
                proofImg.setAttribute('src', url);
                proofModal.removeAttribute('hidden');
            }
        });
    });

    // 4. Konfirmasi Aksi Penting (Selesaikan / Batalkan Pesanan)
    document.querySelectorAll('.js-confirm-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var msg = form.getAttribute('data-confirm') || 'Yakin ingin melanjutkan aksi ini?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });
});
