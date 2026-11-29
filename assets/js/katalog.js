/**
 * BaThrift - JavaScript Interaktivitas Katalog Belanja
 * XHTML-Safe, Native DOM Manipulation tanpa Inline Event Handlers
 */

document.addEventListener('DOMContentLoaded', function () {
    // Referensi Elemen DOM
    const actionToast = document.getElementById('action-toast');
    const toastMessage = document.getElementById('toast-message');
    const searchForm = document.getElementById('search-form');
    const searchInput = document.getElementById('main-search-input');
    const trendingTags = document.querySelectorAll('.tag-pill');
    const categoryChips = document.querySelectorAll('.category-chip');
    const sizeChips = document.querySelectorAll('.size-chip');
    const condChips = document.querySelectorAll('.cond-chip');
    const sortSelect = document.getElementById('sort-select');
    const btnResetFilters = document.getElementById('btn-reset-filters');
    const btnResetEmpty = document.getElementById('btn-reset-empty');
    const btnWishAlert = document.getElementById('btn-wish-alert');
    const btnToggleEmpty = document.getElementById('btn-toggle-empty');
    const productGrid = document.getElementById('product-grid');
    const emptyStateView = document.getElementById('empty-state-view');
    const resultsCountText = document.getElementById('results-count-text');

    // Dialog Modal Nego
    const negoModal = document.getElementById('nego-modal');
    const negoProductName = document.getElementById('nego-product-name');
    const negoProductPrice = document.getElementById('nego-product-price');
    const negoInputAmount = document.getElementById('nego-input-amount');
    const btnNegoClose = document.getElementById('btn-nego-close');
    const btnNegoCancel = document.getElementById('btn-nego-cancel');
    const btnNegoSubmit = document.getElementById('btn-nego-submit');

    // Keranjang Counter di Header
    const cartBtn = document.querySelector('.action-btn.cart-btn');

    let toastTimeout = null;

    /**
     * Tampilkan Toast Feedback Banner
     * @param {string} msg Pesan yang ingin ditampilkan
     */
    function showToast(msg) {
        if (!actionToast || !toastMessage) return;
        toastMessage.textContent = msg;
        actionToast.classList.add('toast-visible');

        if (toastTimeout) {
            clearTimeout(toastTimeout);
        }

        toastTimeout = setTimeout(function () {
            actionToast.classList.remove('toast-visible');
        }, 2600);
    }

    /**
     * Format angka ke Rupiah
     * @param {number} num
     * @returns {string}
     */
    function formatRupiah(num) {
        return 'Rp ' + Number(num).toLocaleString('id-ID');
    }

    // 1. Submit Form Pencarian Utama (GET ke server)
    if (searchForm) {
        searchForm.addEventListener('submit', function () {
            if (searchInput) {
                searchInput.value = searchInput.value.trim();
            }
        });
    }

    // 2. Klik Tag Tren Dicari
    trendingTags.forEach(function (tagBtn) {
        tagBtn.addEventListener('click', function () {
            const rawTag = this.getAttribute('data-tag') || this.textContent.trim();
            const cleanTag = rawTag.replace(/^#/, '');
            if (searchInput) {
                searchInput.value = cleanTag;
            }
            if (searchForm) {
                searchForm.submit();
            }
        });
    });

    // 3. Urutkan Dropdown (Sort Select) - submit form GET
    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            if (this.form) {
                this.form.submit();
            }
        });
    }

    // 7. Fungsi Reset Filter
    function resetAllFilters() {
        if (searchInput) {
            searchInput.value = '';
        }

        categoryChips.forEach(function (c, idx) {
            if (idx === 0) {
                c.classList.add('chip-active');
            } else {
                c.classList.remove('chip-active');
            }
        });

        sizeChips.forEach(function (s) {
            s.classList.remove('size-active');
        });

        condChips.forEach(function (c) {
            c.classList.remove('cond-active');
        });

        if (sortSelect) {
            sortSelect.selectedIndex = 0;
        }

        // Kembalikan grid produk normal
        if (emptyStateView && productGrid) {
            emptyStateView.classList.add('is-hidden');
            productGrid.style.display = '';
            if (resultsCountText) {
                resultsCountText.textContent = 'Menampilkan 8 dari 184 Harta Karun Terkurasi';
            }
        }

        showToast('FILTER TELAH DIRESET');
    }

    if (btnResetFilters) {
        btnResetFilters.addEventListener('click', resetAllFilters);
    }
    if (btnResetEmpty) {
        btnResetEmpty.addEventListener('click', resetAllFilters);
    }

    // 8. Wish-Alert Notifikasi di Empty State
    if (btnWishAlert) {
        btnWishAlert.addEventListener('click', function () {
            showToast('Wish-Alert Notifikasi Diaktifkan!');
        });
    }

    // 9. Tombol Tes Kondisi Kosong (Mock Empty State Toggle)
    if (btnToggleEmpty) {
        btnToggleEmpty.addEventListener('click', function () {
            if (!emptyStateView || !productGrid) return;
            const isHidden = emptyStateView.classList.contains('is-hidden');
            if (isHidden) {
                emptyStateView.classList.remove('is-hidden');
                productGrid.style.display = 'none';
                if (resultsCountText) {
                    resultsCountText.textContent = 'Menampilkan 0 Harta Karun (Hasil Nihil)';
                }
                showToast('Preview Kondisi Kosong Aktif');
            } else {
                emptyStateView.classList.add('is-hidden');
                productGrid.style.display = '';
                if (resultsCountText) {
                    resultsCountText.textContent = 'Menampilkan 8 dari 184 Harta Karun Terkurasi';
                }
                showToast('Katalog Normal Ditampilkan');
            }
        });
    }

    // 10. Tambah ke Keranjang (+ Keranjang)
    function updateHeaderCartBadge(count) {
        if (!cartBtn) return;
        let badge = cartBtn.querySelector('.cart-badge');
        if (count > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'cart-badge';
                cartBtn.appendChild(badge);
            }
            badge.textContent = String(count);
        } else if (badge) {
            badge.remove();
        }
    }

    document.addEventListener('submit', function (e) {
        const form = e.target.closest('.add-cart-form');
        if (!form) {
            return;
        }
        e.preventDefault();

        const addBtn = form.querySelector('.btn-add-cart');
        const itemInput = form.querySelector('input[name="item_id"]');
        const itemId = itemInput ? itemInput.value : '';
        const addUrl = form.getAttribute('action') || '';
        if (!itemId || !addUrl) {
            return;
        }

        if (addBtn) {
            addBtn.disabled = true;
        }
        fetch(addUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: 'item_id=' + encodeURIComponent(itemId)
        })
            .then(function (res) {
                return res.json();
            })
            .then(function (data) {
                if (data && typeof data.cart_count === 'number') {
                    updateHeaderCartBadge(data.cart_count);
                }
                showToast((data && data.message) ? data.message : 'Berhasil ditambahkan ke keranjang!');
            })
            .catch(function () {
                form.submit();
            })
            .finally(function () {
                if (addBtn) {
                    addBtn.disabled = false;
                }
            });
    });

    // 11. Modal Nego Tipis
    function openNegoModal(title, price) {
        if (!negoModal) return;
        if (negoProductName) negoProductName.textContent = title;
        if (negoProductPrice) negoProductPrice.textContent = formatRupiah(price);
        if (negoInputAmount) {
            // Berikan saran tawar 90% dari harga
            negoInputAmount.value = Math.floor(price * 0.9);
        }

        if (typeof negoModal.showModal === 'function') {
            negoModal.showModal();
        } else {
            negoModal.setAttribute('open', 'open');
        }
    }

    function closeNegoModal() {
        if (!negoModal) return;
        if (typeof negoModal.close === 'function') {
            negoModal.close();
        } else {
            negoModal.removeAttribute('open');
        }
    }

    document.addEventListener('click', function (e) {
        const negoBtn = e.target.closest('[data-action="nego"]');
        if (negoBtn) {
            const title = negoBtn.getAttribute('data-title') || 'Barang Preloved';
            const price = parseInt(negoBtn.getAttribute('data-price'), 10) || 0;
            openNegoModal(title, price);
        }
    });

    if (btnNegoClose) {
        btnNegoClose.addEventListener('click', closeNegoModal);
    }
    if (btnNegoCancel) {
        btnNegoCancel.addEventListener('click', closeNegoModal);
    }

    if (btnNegoSubmit) {
        btnNegoSubmit.addEventListener('click', function () {
            const amount = negoInputAmount ? parseInt(negoInputAmount.value, 10) : 0;
            if (!amount || amount <= 0) {
                showToast('Masukkan tawaran harga yang valid');
                return;
            }
            closeNegoModal();
            showToast('Tawaran ' + formatRupiah(amount) + ' Terkirim ke Penjual!');
        });
    }

    // 12. Navigasi Halaman (Pagination)
    const pageButtons = document.querySelectorAll('.page-btn');
    pageButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            pageButtons.forEach(function (b) {
                b.classList.remove('page-active');
            });
            this.classList.add('page-active');
            const pageNum = this.textContent.trim();
            showToast('Beralih ke Halaman ' + pageNum);
            window.scrollTo({ top: 380, behavior: 'smooth' });
        });
    });

    const nextBtn = document.querySelector('.page-btn-next');
    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            showToast('Beralih ke Halaman Selanjutnya');
            window.scrollTo({ top: 380, behavior: 'smooth' });
        });
    }
});
