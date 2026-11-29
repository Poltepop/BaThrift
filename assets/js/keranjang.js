/**
 * BaThrift - Interaktivitas Halaman Keranjang Belanja
 * XHTML-Safe, Native DOM Manipulation tanpa Inline Event Handlers
 */

document.addEventListener('DOMContentLoaded', function () {
    const selectAllGlobal = document.getElementById('select-all-global');
    const storeCheckboxes = document.querySelectorAll('.cart-store-checkbox');
    const itemCheckboxes = document.querySelectorAll('.cart-item-checkbox');
    const summarySubtotal = document.getElementById('summary-subtotal');
    const summaryGrandTotal = document.getElementById('summary-grand-total');
    const summaryItemCount = document.getElementById('summary-item-count');
    const clearCartForm = document.getElementById('clear-cart-form');

    function formatRupiah(amount) {
        const val = Math.max(0, Math.round(amount));
        return 'Rp ' + val.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function recalculateTotals() {
        let total = 0;
        let selectedCount = 0;

        document.querySelectorAll('.cart-seller-card').forEach(function (card) {
            const storeId = card.getAttribute('data-store-id') || '';
            const storeSubtotalEl = card.querySelector('.cart-store-subtotal-val');
            const storeCb = card.querySelector('.cart-store-checkbox');
            const rows = card.querySelectorAll('.cart-item-row');

            let storeSum = 0;
            let enabledCount = 0;
            let checkedEnabledCount = 0;

            rows.forEach(function (row) {
                const cb = row.querySelector('.cart-item-checkbox');
                const price = parseFloat(row.getAttribute('data-price') || '0') || 0;
                if (cb && !cb.disabled) {
                    enabledCount += 1;
                    if (cb.checked) {
                        checkedEnabledCount += 1;
                        storeSum += price;
                        total += price;
                        selectedCount += 1;
                    }
                }
            });

            if (storeSubtotalEl) {
                storeSubtotalEl.textContent = formatRupiah(storeSum);
            }
            if (storeCb && storeId !== '') {
                storeCb.checked = enabledCount > 0 && checkedEnabledCount === enabledCount;
            }
        });

        if (summarySubtotal) {
            summarySubtotal.textContent = formatRupiah(total);
        }
        if (summaryGrandTotal) {
            summaryGrandTotal.textContent = formatRupiah(total);
        }
        if (summaryItemCount) {
            summaryItemCount.textContent = selectedCount + ' Barang';
        }

        if (selectAllGlobal) {
            const enabledItems = Array.prototype.slice.call(itemCheckboxes).filter(function (cb) {
                return !cb.disabled;
            });
            const allChecked = enabledItems.length > 0 && enabledItems.every(function (cb) {
                return cb.checked;
            });
            selectAllGlobal.checked = allChecked;
        }
    }

    if (selectAllGlobal) {
        selectAllGlobal.addEventListener('change', function () {
            const checked = selectAllGlobal.checked;
            itemCheckboxes.forEach(function (cb) {
                if (!cb.disabled) {
                    cb.checked = checked;
                }
            });
            storeCheckboxes.forEach(function (cb) {
                if (!cb.disabled) {
                    cb.checked = checked;
                }
            });
            recalculateTotals();
        });
    }

    storeCheckboxes.forEach(function (storeCb) {
        storeCb.addEventListener('change', function () {
            const storeId = storeCb.getAttribute('data-store-id') || '';
            const checked = storeCb.checked;
            document.querySelectorAll('.cart-item-checkbox[data-store-id="' + storeId + '"]').forEach(function (cb) {
                if (!cb.disabled) {
                    cb.checked = checked;
                }
            });
            recalculateTotals();
        });
    });

    itemCheckboxes.forEach(function (itemCb) {
        itemCb.addEventListener('change', recalculateTotals);
    });

    if (clearCartForm) {
        clearCartForm.addEventListener('submit', function (e) {
            if (!window.confirm('Yakin ingin mengosongkan seluruh isi keranjang belanja?')) {
                e.preventDefault();
            }
        });
    }

    recalculateTotals();
});
