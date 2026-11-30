document.addEventListener('DOMContentLoaded', function () {
    var toast = document.getElementById('dpb-copy-toast');
    var toastText = document.getElementById('dpb-toast-text');

    document.querySelectorAll('.js-copy-contact').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var val = btn.getAttribute('data-copy') || '';
            if (!val || !navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(val).then(function () {
                if (toast && toastText) {
                    toastText.textContent = 'Nomor HP ' + val + ' disalin!';
                    toast.removeAttribute('hidden');
                    setTimeout(function () {
                        toast.setAttribute('hidden', 'hidden');
                    }, 2000);
                }
            });
        });
    });
});
