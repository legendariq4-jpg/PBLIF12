<dialog class="modal" id="rule-modal" aria-labelledby="rule-modal-title">
    <form method="post" action="<?= e(url('api/admin/rules.php')) ?>" data-ajax="reload" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="">
        <div class="modal__head">
            <div>
                <h2 class="modal__title" id="rule-modal-title"><span data-mode="create">Tambah aturan perawatan</span><span data-mode="edit" hidden>Ubah aturan perawatan</span></h2>
                <p class="modal__sub">Menjadi jadwal awal saat pengguna menambahkan jenis tanaman ini.</p>
            </div>
            <button type="button" class="icon-btn icon-btn--sm" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
        </div>
        <div class="modal__body">
            <div class="form">
                <div class="form-alert" data-form-alert hidden><?= icon('circle-alert') ?><span data-form-alert-text></span></div>
                <div class="form-grid">
                    <div class="field">
                        <label class="field__label" for="r-cat">Jenis tanaman</label>
                        <select class="select" id="r-cat" name="catalog_id" required>
                            <?php foreach ($ruleCatalog as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
                        </select>
                        <?= field_error('catalog_id') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="r-type">Perawatan</label>
                        <select class="select" id="r-type" name="care_type" required><?= care_type_options('siram') ?></select>
                        <?= field_error('care_type') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="r-int">Setiap</label>
                        <div class="input-suffix"><input class="input" id="r-int" type="number" name="interval_days" min="1" max="365" value="3" required><span class="input-suffix__text">hari</span></div>
                        <?= field_error('interval_days') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="r-time">Jam bawaan</label>
                        <input class="input" id="r-time" type="time" name="default_time" value="08:00" required>
                        <?= field_error('default_time') ?>
                    </div>
                    <div class="field span-2">
                        <label class="field__label" for="r-tip">Tips <small>opsional</small></label>
                        <input class="input" id="r-tip" name="tip" maxlength="255" placeholder="Siram perlahan hingga air keluar dari lubang pot.">
                    </div>
                    <div class="field span-2">
                        <label class="switch"><input type="checkbox" name="is_active" value="1" checked>Aturan aktif dipakai untuk tanaman baru</label>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal__foot">
            <button type="button" class="btn btn--danger-ghost" data-mode="edit" hidden
                data-confirm="Aturan ini tidak lagi dipakai untuk tanaman baru. Jadwal pengguna yang sudah ada tidak berubah."
                data-confirm-title="Hapus aturan?" data-action-url="api/admin/rules.php" data-payload-id='{"action":"delete"}'><?= icon('trash-2') ?>Hapus</button>
            <span class="spacer"></span>
            <button type="button" class="btn btn--ghost" data-modal-close>Batal</button>
            <button type="submit" class="btn btn--primary"><?= icon('check') ?>Simpan</button>
        </div>
    </form>
</dialog>
