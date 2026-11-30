document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('kp-suspend-modal');
    var userIdInput = document.getElementById('kp-suspend-user-id');
    var userNameEl = document.getElementById('kp-suspend-user-name');
    var userEmailEl = document.getElementById('kp-suspend-user-email');
    var reasonInput = document.getElementById('kp-suspend-reason');
    var closeBtn = document.getElementById('kp-modal-close-btn');
    var cancelBtn = document.getElementById('kp-modal-cancel-btn');

    function closeModal() {
        if (modal) {
            modal.setAttribute('hidden', 'hidden');
        }
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', closeModal);
    }
    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeModal);
    }

    document.querySelectorAll('.js-open-suspend').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (userIdInput) {
                userIdInput.value = btn.getAttribute('data-user-id') || '';
            }
            if (userNameEl) {
                userNameEl.textContent = btn.getAttribute('data-user-name') || '';
            }
            if (userEmailEl) {
                userEmailEl.textContent = btn.getAttribute('data-user-email') || '';
            }
            if (reasonInput) {
                reasonInput.value = '';
            }
            if (modal) {
                modal.removeAttribute('hidden');
            }
        });
    });

    document.querySelectorAll('.js-confirm-activate').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var msg = form.getAttribute('data-confirm') || 'Aktifkan kembali akun ini?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });
});
