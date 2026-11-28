<?php
// app/View/components/admin-metric-card.php
// Reusable Neo-Brutalist Metric Card Component untuk halaman Admin BaThrift (XHTML5 Valid)

if (!function_exists('renderAdminMetricCard')) {
    /**
     * Render satu kartu metrik ringkasan admin.
     *
     * @param array $params
     *  - label: string (judul kecil uppercase)
     *  - value: string|int (angka utama)
     *  - unit: string (satuan di samping angka, misal 'KATEGORI')
     *  - note: string (keterangan bawah)
     *  - note_icon: string (opsional, nama Material Symbols)
     *  - note_tone: string ('neutral'|'success'|'danger')
     *  - icon: string (nama Material Symbols untuk kotak ikon kanan)
     *  - icon_tone: string ('yellow'|'pink'|'neutral'|'blue')
     *  - icon_tilt: string ('cw'|'ccw')
     */
    function renderAdminMetricCard(array $params): void {
        $label     = htmlspecialchars((string) ($params['label'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $value     = htmlspecialchars((string) ($params['value'] ?? '0'), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $unit      = htmlspecialchars((string) ($params['unit'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $note      = htmlspecialchars((string) ($params['note'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $noteIcon  = htmlspecialchars((string) ($params['note_icon'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $noteTone  = (string) ($params['note_tone'] ?? 'neutral');
        $icon      = htmlspecialchars((string) ($params['icon'] ?? 'analytics'), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $iconTone  = (string) ($params['icon_tone'] ?? 'yellow');
        $iconTilt  = (string) ($params['icon_tilt'] ?? 'cw');

        $noteClass = 'cat-metric-note';
        if ($noteTone === 'success') {
            $noteClass .= ' is-success';
        } elseif ($noteTone === 'danger') {
            $noteClass .= ' is-danger';
        }

        $iconBoxClass = 'cat-metric-icon-box';
        if ($iconTone === 'pink') {
            $iconBoxClass .= ' tone-pink';
        } elseif ($iconTone === 'blue') {
            $iconBoxClass .= ' tone-blue';
        } elseif ($iconTone === 'neutral') {
            $iconBoxClass .= ' tone-neutral';
        } else {
            $iconBoxClass .= ' tone-yellow';
        }
        $iconBoxClass .= ($iconTilt === 'ccw') ? ' tilt-ccw' : ' tilt-cw';
        ?>
        <article class="cat-metric-card">
            <div class="cat-metric-body">
                <span class="cat-metric-label"><?= $label ?></span>
                <div class="cat-metric-value-row">
                    <span class="cat-metric-value"><?= $value ?></span>
                    <?php if ($unit !== ''): ?>
                        <span class="cat-metric-unit"><?= $unit ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($note !== ''): ?>
                    <span class="<?= $noteClass ?>">
                        <?php if ($noteIcon !== ''): ?>
                            <span class="material-symbols-outlined cat-metric-note-icon"><?= $noteIcon ?></span>
                        <?php endif; ?>
                        <span><?= $note ?></span>
                    </span>
                <?php endif; ?>
            </div>
            <div class="<?= $iconBoxClass ?>">
                <span class="material-symbols-outlined cat-metric-icon"><?= $icon ?></span>
            </div>
        </article>
        <?php
    }
}
