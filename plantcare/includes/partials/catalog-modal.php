<dialog class="modal modal--lg" id="catalog-modal" aria-labelledby="catalog-modal-title">
    <form method="post" action="<?= e(url('api/admin/catalog.php')) ?>" enctype="multipart/form-data" data-ajax="reload" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="">
        <div class="modal__head">
            <div>
                <h2 class="modal__title" id="catalog-modal-title"><span data-mode="create">Tambah jenis tanaman</span><span data-mode="edit" hidden>Ubah jenis tanaman</span></h2>
                <p class="modal__sub">Referensi ini dipakai pengguna saat menambahkan tanaman.</p>
            </div>
            <button type="button" class="icon-btn icon-btn--sm" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
        </div>
        <div class="modal__body">
            <div class="form">
                <div class="form-alert" data-form-alert hidden><?= icon('circle-alert') ?><span data-form-alert-text></span></div>
                <div class="form-grid">
                    <div class="field">
                        <label class="field__label" for="c-name">Nama umum</label>
                        <input class="input" id="c-name" name="name" maxlength="100" required placeholder="Monstera">
                        <?= field_error('name') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="c-latin">Nama latin</label>
                        <input class="input" id="c-latin" name="latin_name" maxlength="150" required placeholder="Monstera deliciosa">
                        <?= field_error('latin_name') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="c-cat">Kategori</label>
                        <input class="input" id="c-cat" name="category" list="cat-list" maxlength="60" required>
                        <datalist id="cat-list"><?php foreach (CATALOG_CATEGORIES as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
                        <?= field_error('category') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="c-diff">Tingkat perawatan</label>
                        <select class="select" id="c-diff" name="difficulty"><?= options(DIFFICULTY, 'mudah') ?></select>
                    </div>
                    <div class="field">
                        <label class="field__label" for="c-light">Cahaya</label>
                        <select class="select" id="c-light" name="light"><?= options(LIGHT_LEVELS, 'Tidak langsung', false) ?></select>
                    </div>
                    <div class="field">
                        <label class="field__label" for="c-hum">Kelembapan</label>
                        <select class="select" id="c-hum" name="humidity"><?= options(HUMIDITY_LEVELS, 'Sedang', false) ?></select>
                    </div>
                    <div class="field span-2">
                        <label class="field__label" for="c-desc">Deskripsi</label>
                        <textarea class="textarea" id="c-desc" name="description" rows="3" maxlength="600"></textarea>
                    </div>
                    <div class="field span-2">
                        <label class="field__label" for="c-tip">Tips singkat <small>tampil di detail tanaman pengguna</small></label>
                        <input class="input" id="c-tip" name="care_tip" maxlength="255">
                    </div>
                    <div class="field span-2">
                        <span class="field__label">Foto referensi <small>JPG/PNG/WEBP, maks. 3 MB</small></span>
                        <label class="upload">
                            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview="#catalog-photo-preview">
                            <span class="upload__preview" id="catalog-photo-preview" data-preview-target data-empty="<?= e(icon('image-plus')) ?>"><?= icon('image-plus') ?></span>
                            <span><span class="upload__title" style="display:block">Pilih foto tanaman</span><span class="upload__hint">Rasio 4:3 dengan latar polos tampak paling rapi.</span></span>
                        </label>
                        <?= field_error('image') ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal__foot">
            <button type="button" class="btn btn--danger-ghost" data-mode="edit" hidden
                data-confirm="Jenis ini beserta aturannya akan dihapus. Tanaman pengguna tetap ada, tetapi tidak lagi terhubung ke katalog."
                data-confirm-title="Hapus dari katalog?" data-action-url="api/admin/catalog.php" data-payload-id='{"action":"delete"}'><?= icon('trash-2') ?>Hapus</button>
            <span class="spacer"></span>
            <button type="button" class="btn btn--ghost" data-modal-close>Batal</button>
            <button type="submit" class="btn btn--primary"><?= icon('check') ?>Simpan</button>
        </div>
    </form>
</dialog>
