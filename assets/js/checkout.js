document.addEventListener('DOMContentLoaded', function () {
    // 1. Highlight kartu alamat saat radio dipilih
    var addressRadios = document.querySelectorAll('.co-address-radio');
    var addressCards = document.querySelectorAll('.co-address-card');

    addressRadios.forEach(function (radio) {
        radio.addEventListener('change', function () {
            addressCards.forEach(function (card) {
                card.classList.remove('co-address-selected');
            });
            var parentCard = radio.closest('.co-address-card');
            if (parentCard) {
                parentCard.classList.add('co-address-selected');
            }
        });
    });

    // 2. Salin nomor rekening admin
    var copyButtons = document.querySelectorAll('.co-btn-copy');
    copyButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var value = btn.getAttribute('data-copy') || '';
            if (!value || !navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(value).then(function () {
                var label = btn.querySelector('span:last-child');
                if (label) {
                    var originalText = label.textContent;
                    label.textContent = 'TERSALIN!';
                    setTimeout(function () {
                        label.textContent = originalText;
                    }, 1500);
                }
            });
        });
    });

    // 3. Cegah double submit saat klik Buat Pesanan
    var checkoutForm = document.getElementById('checkout-form');
    var submitBtn = document.getElementById('btn-submit-checkout');
    if (checkoutForm && submitBtn) {
        checkoutForm.addEventListener('submit', function () {
            submitBtn.setAttribute('disabled', 'disabled');
            var spanText = submitBtn.querySelector('span:first-child');
            if (spanText) {
                spanText.textContent = 'MEMPROSES PESANAN...';
            }
        });
    }
});
