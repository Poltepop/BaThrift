/**
 * BaThrift - Interaktivitas Form Kurasi & Posting Barang
 * XHTML-Safe, Native DOM Manipulation tanpa Inline Event Handlers
 */

document.addEventListener('DOMContentLoaded', function () {
    function formatRupiah(amount) {
        const val = Math.max(0, Math.round(amount));
        return 'Rp ' + val.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    // 1. Toggle Kartu Kondisi & Box Detail Minus
    const conditionRadios = document.querySelectorAll('.condition-radio');
    const defectBox = document.getElementById('defect-detail-box');

    function syncConditionCards() {
        let selectedValue = '';
        conditionRadios.forEach(function (radio) {
            const card = radio.closest('.condition-card');
            if (!card) {
                return;
            }
            if (radio.checked) {
                card.classList.add('is-selected');
                selectedValue = radio.value;
            } else {
                card.classList.remove('is-selected');
            }
        });

        if (defectBox) {
            if (selectedValue === 'has_defects') {
                defectBox.classList.remove('is-hidden');
            } else {
                defectBox.classList.add('is-hidden');
            }
        }
    }

    conditionRadios.forEach(function (radio) {
        radio.addEventListener('change', syncConditionCards);
    });
    syncConditionCards();

    // 2. Hitung Estimasi Rekber (1%) & Min. Tawaran Nego (15%)
    const priceInput = document.getElementById('input-harga-jual');
    const feeEl = document.getElementById('escrow-fee-val');
    const netEl = document.getElementById('escrow-net-val');
    const negoOfferEl = document.getElementById('nego-min-offer');
    const negoToggle = document.getElementById('nego_toggle');

    function updatePriceEstimates() {
        if (!priceInput) {
            return;
        }
        const raw = parseFloat(priceInput.value) || 0;
        const fee = Math.round(raw * 0.01);
        const net = Math.max(0, raw - fee);
        const minOffer = Math.round(raw * 0.85);

        if (feeEl) {
            feeEl.textContent = '- ' + formatRupiah(fee);
        }
        if (netEl) {
            netEl.textContent = formatRupiah(net);
        }
        if (negoOfferEl) {
            if (negoToggle && !negoToggle.checked) {
                negoOfferEl.textContent = 'Nego Nonaktif';
            } else {
                negoOfferEl.textContent = 'Min. Tawaran: ' + formatRupiah(minOffer);
            }
        }
    }

    if (priceInput) {
        priceInput.addEventListener('input', updatePriceEstimates);
    }
    if (negoToggle) {
        negoToggle.addEventListener('change', updatePriceEstimates);
    }
    updatePriceEstimates();

    // 3. Counter Karakter Nama Barang, Catatan Minus, & Deskripsi
    const nameInput = document.getElementById('input-nama-barang');
    if (nameInput) {
        const nameGroup = nameInput.closest('.form-group');
        const nameHint = nameGroup ? nameGroup.querySelector('.label-hint') : null;
        const updateNameCount = function () {
            if (nameHint) {
                nameHint.textContent = nameInput.value.length + ' / 100 KARAKTER';
            }
        };
        nameInput.addEventListener('input', updateNameCount);
        updateNameCount();
    }

    const defectTextarea = document.getElementById('textarea-catatan-minus');
    const defectCounter = document.getElementById('defect-char-counter');
    if (defectTextarea && defectCounter) {
        const updateDefectCount = function () {
            defectCounter.textContent = defectTextarea.value.length + ' / 300 KARAKTER';
        };
        defectTextarea.addEventListener('input', updateDefectCount);
        updateDefectCount();
    }

    const descTextarea = document.getElementById('textarea-deskripsi');
    const descCounter = document.getElementById('desc-char-counter');
    if (descTextarea && descCounter) {
        const updateDescCount = function () {
            const len = descTextarea.value.length;
            descCounter.textContent = len + ' / MINIMAL 60 KARAKTER';
            if (len > 0 && len < 60) {
                descCounter.classList.add('is-error');
            } else {
                descCounter.classList.remove('is-error');
            }
        };
        descTextarea.addEventListener('input', updateDescCount);
        updateDescCount();
    }

    // 4. Upload & Preview Foto Produk (Max 8 Slot)
    const dropzone = document.getElementById('photo-dropzone');
    const fileInput = document.getElementById('product-photos-input');
    const addSlotBtn = document.getElementById('btn-add-photo-slot');
    const photoGrid = document.getElementById('photo-preview-grid');
    const slotCounter = document.getElementById('photo-slot-counter');
    const selectedFiles = [];

    function syncFileInput() {
        if (!fileInput || typeof DataTransfer === 'undefined') {
            return;
        }
        const dt = new DataTransfer();
        selectedFiles.forEach(function (file) {
            dt.items.add(file);
        });
        fileInput.files = dt.files;
    }

    function updateSlotTags() {
        if (!photoGrid) {
            return;
        }
        const cards = photoGrid.querySelectorAll('.photo-slot-card');
        cards.forEach(function (card, idx) {
            const tag = card.querySelector('.photo-slot-tag');
            if (!tag) {
                return;
            }
            tag.classList.remove('photo-tag-yellow', 'photo-tag-blue', 'photo-tag-pink');
            if (idx === 0) {
                tag.classList.add('photo-tag-yellow');
                tag.textContent = 'FOTO UTAMA';
            } else if (idx === 1) {
                tag.classList.add('photo-tag-blue');
                tag.textContent = 'TAG MEREK';
            } else {
                tag.classList.add('photo-tag-pink');
                tag.textContent = 'DETAIL ITEM';
            }
        });
    }

    function updateSlotCounter() {
        if (!photoGrid || !slotCounter) {
            return;
        }
        const total = photoGrid.querySelectorAll('.photo-slot-card').length;
        slotCounter.textContent = 'Slot ' + Math.min(total + 1, 8) + ' dari 8';
        if (addSlotBtn) {
            if (total >= 8) {
                addSlotBtn.classList.add('is-hidden');
            } else {
                addSlotBtn.classList.remove('is-hidden');
            }
        }
        updateSlotTags();
    }

    function createPhotoCard(file, index) {
        const card = document.createElement('div');
        card.className = 'photo-slot-card';

        const media = document.createElement('div');
        media.className = 'photo-slot-media';

        const img = document.createElement('img');
        img.alt = file.name;
        const objectUrl = URL.createObjectURL(file);
        img.src = objectUrl;

        const tag = document.createElement('span');
        tag.className = 'photo-slot-tag ' + (index === 0 ? 'photo-tag-yellow' : (index === 1 ? 'photo-tag-blue' : 'photo-tag-pink'));
        tag.textContent = index === 0 ? 'FOTO UTAMA' : (index === 1 ? 'TAG MEREK' : 'DETAIL ITEM');

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'photo-remove-btn';
        removeBtn.title = 'Hapus Foto';

        const icon = document.createElement('span');
        icon.className = 'material-symbols-outlined';
        icon.textContent = 'close';
        removeBtn.appendChild(icon);

        removeBtn.addEventListener('click', function () {
            const idx = selectedFiles.indexOf(file);
            if (idx !== -1) {
                selectedFiles.splice(idx, 1);
            }
            URL.revokeObjectURL(objectUrl);
            card.remove();
            syncFileInput();
            updateSlotCounter();
        });

        media.appendChild(img);
        media.appendChild(tag);
        media.appendChild(removeBtn);

        const meta = document.createElement('div');
        meta.className = 'photo-slot-meta';

        const nameSpan = document.createElement('span');
        nameSpan.className = 'photo-file-name';
        nameSpan.textContent = file.name;

        const sizeSpan = document.createElement('span');
        sizeSpan.className = 'photo-file-size';
        sizeSpan.textContent = (file.size / (1024 * 1024)).toFixed(1) + ' MB';

        meta.appendChild(nameSpan);
        meta.appendChild(sizeSpan);

        card.appendChild(media);
        card.appendChild(meta);
        return card;
    }

    function handleFiles(files) {
        if (!photoGrid || !addSlotBtn) {
            return;
        }
        const currentCount = photoGrid.querySelectorAll('.photo-slot-card').length;
        const remaining = 8 - currentCount;
        const list = Array.prototype.slice.call(files, 0, Math.max(0, remaining));

        list.forEach(function (file, i) {
            if (!file.type || file.type.indexOf('image/') !== 0) {
                return;
            }
            selectedFiles.push(file);
            const card = createPhotoCard(file, currentCount + i);
            photoGrid.insertBefore(card, addSlotBtn);
        });
        syncFileInput();
        updateSlotCounter();
    }

    if (dropzone && fileInput) {
        dropzone.addEventListener('click', function () {
            fileInput.click();
        });
        dropzone.addEventListener('dragover', function (e) {
            e.preventDefault();
            dropzone.classList.add('is-dragover');
        });
        dropzone.addEventListener('dragleave', function () {
            dropzone.classList.remove('is-dragover');
        });
        dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            dropzone.classList.remove('is-dragover');
            if (e.dataTransfer && e.dataTransfer.files) {
                handleFiles(e.dataTransfer.files);
            }
        });
        fileInput.addEventListener('change', function () {
            if (fileInput.files) {
                handleFiles(Array.prototype.slice.call(fileInput.files));
            }
        });
    }

    if (addSlotBtn && fileInput) {
        addSlotBtn.addEventListener('click', function () {
            fileInput.click();
        });
    }

    document.querySelectorAll('.photo-remove-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const card = btn.closest('.photo-slot-card');
            if (card) {
                card.remove();
                updateSlotCounter();
            }
        });
    });

    // 5. Konfirmasi Hapus Barang (Mode Edit)
    const deleteBtn = document.getElementById('btn-delete-item');
    if (deleteBtn) {
        deleteBtn.addEventListener('click', function (e) {
            if (!window.confirm('Yakin ingin menghapus barang ini dari etalase toko?')) {
                e.preventDefault();
            }
        });
    }
});
