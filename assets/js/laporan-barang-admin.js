document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('lba-tindak-modal');
    var repIdLabel = document.getElementById('lba-modal-rep-id');
    var repIdInput = document.getElementById('lba-report-id-input');
    var itemNameEl = document.getElementById('lba-modal-item-name');
    var reasonEl = document.getElementById('lba-modal-reason');
    var noteInput = document.getElementById('lba-admin-note-input');
    var closeBtn = document.getElementById('lba-modal-close-btn');
    var cancelBtn = document.getElementById('lba-modal-cancel-btn');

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

    document.querySelectorAll('.js-open-tindak').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-report-id') || '';
            if (repIdLabel) {
                repIdLabel.textContent = '#REP-' + id;
            }
            if (repIdInput) {
                repIdInput.value = id;
            }
            if (itemNameEl) {
                itemNameEl.textContent = btn.getAttribute('data-item-name') || '';
            }
            if (reasonEl) {
                reasonEl.textContent = btn.getAttribute('data-reason') || '';
            }
            if (noteInput) {
                noteInput.value = '';
            }
            if (modal) {
                modal.removeAttribute('hidden');
            }
        });
    });
});
