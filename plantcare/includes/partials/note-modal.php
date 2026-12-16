<?php
/**
 * Modal "Tulis catatan pertumbuhan".
 * Variabel: $notePlants (array id+name+location), $notePlantId (int|null, terpilih).
 */
$notePlantId = $notePlantId ?? null;
?>
<dialog class="modal" id="note-modal" aria-labelledby="note-modal-title">
    <form method="post" action="<?= e(url('api/notes.php')) ?>" enctype="multipart/form-data" data-ajax="reload" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <div class="modal__head">
            <div>
                <h2 class="modal__title" id="note-modal-title">Tulis catatan pertumbuhan</h2>
                <p class="modal__sub">Perubahan kecil hari ini, cerita besar di kemudian hari.</p>
            </div>
            <button type="button" class="icon-btn icon-btn--sm" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
        </div>
        <div class="modal__body">
            <div class="form">
                <div class="form-alert" data-form-alert hidden><?= icon('circle-alert') ?><span data-form-alert-text></span></div>
                <div class="form-grid">
                    <div class="field">
                        <label class="field__label" for="note-plant">Tanaman</label>
                        <select class="select" id="note-plant" name="plant_id" required>
                            <?php foreach ($notePlants as $np): ?>
                                <option value="<?= (int) $np['id'] ?>"<?= (int) $np['id'] === (int) $notePlantId ? ' selected' : '' ?>><?= e($np['name']) ?> · <?= e($np['location']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error('plant_id') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="note-date">Tanggal</label>
                        <input class="input" id="note-date" type="date" name="noted_at" value="<?= e(today()) ?>" max="<?= e(today()) ?>" required>
                        <?= field_error('noted_at') ?>
                    </div>
                    <div class="field span-2">
                        <label class="field__label" for="note-title">Judul singkat</label>
                        <input class="input" id="note-title" name="title" maxlength="120" placeholder="Contoh: Muncul satu daun baru" required>
                        <?= field_error('title') ?>
                    </div>
                    <div class="field span-2">
                        <label class="field__label" for="note-body">Catatan</label>
                        <textarea class="textarea" id="note-body" name="note" rows="4" placeholder="Bagaimana kondisi daun, batang, dan media tanam hari ini?" required></textarea>
                        <?= field_error('note') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="note-height">Tinggi <small>opsional</small></label>
                        <div class="input-suffix"><input class="input" id="note-height" type="number" name="height_cm" min="0" max="2000" step="0.5" inputmode="decimal" placeholder="0"><span class="input-suffix__text">cm</span></div>
                        <?= field_error('height_cm') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="note-leaves">Jumlah daun <small>opsional</small></label>
                        <input class="input" id="note-leaves" type="number" name="leaf_count" min="0" max="5000" inputmode="numeric" placeholder="0">
                        <?= field_error('leaf_count') ?>
                    </div>
                    <div class="field span-2">
                        <span class="field__label">Kondisi tanaman</span>
                        <div class="chips chips--radio" role="radiogroup" aria-label="Kondisi tanaman">
                            <?php foreach (HEALTH as $k => $h): ?>
                                <label class="chip"><input type="radio" name="plant_condition" value="<?= e($k) ?>"<?= $k === 'sehat' ? ' checked' : '' ?>><?= e($h['label']) ?></label>
                            <?php endforeach; ?>
                        </div>
                        <p class="field__hint">Kondisi ini juga memperbarui status kesehatan di kartu tanaman.</p>
                    </div>
                    <div class="field span-2">
                        <span class="field__label">Foto <small>opsional · JPG/PNG/WEBP, maks. 3 MB</small></span>
                        <label class="upload">
                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="#note-photo-preview">
                            <span class="upload__preview" id="note-photo-preview" data-preview-target data-empty="<?= e(icon('camera')) ?>"><?= icon('camera') ?></span>
                            <span><span class="upload__title" style="display:block">Pilih foto perkembangan</span><span class="upload__hint">Foto dari sudut yang sama memudahkan perbandingan.</span></span>
                        </label>
                        <?= field_error('photo') ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal__foot">
            <button type="button" class="btn btn--ghost" data-modal-close>Batal</button>
            <button type="submit" class="btn btn--primary"><?= icon('check') ?>Simpan catatan</button>
        </div>
    </form>
</dialog>
