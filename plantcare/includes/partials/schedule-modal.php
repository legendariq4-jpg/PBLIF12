<?php
/**
 * Modal tambah/ubah jadwal rutin.
 * Variabel: $schedPlants (array id+name+location), $schedPlantId (int|null).
 */
$schedPlantId = $schedPlantId ?? null;
?>
<dialog class="modal" id="schedule-modal" aria-labelledby="schedule-modal-title">
    <form method="post" action="<?= e(url('api/schedules.php')) ?>" data-ajax="reload" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="">
        <div class="modal__head">
            <div>
                <h2 class="modal__title" id="schedule-modal-title">
                    <span data-mode="create">Tambah jadwal rutin</span><span data-mode="edit" hidden>Ubah jadwal rutin</span>
                </h2>
                <p class="modal__sub">Tugas akan muncul otomatis sesuai ritme yang kamu pilih.</p>
            </div>
            <button type="button" class="icon-btn icon-btn--sm" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
        </div>
        <div class="modal__body">
            <div class="form">
                <div class="form-alert" data-form-alert hidden><?= icon('circle-alert') ?><span data-form-alert-text></span></div>
                <div class="form-grid">
                    <div class="field">
                        <label class="field__label" for="sched-plant">Tanaman</label>
                        <select class="select" id="sched-plant" name="plant_id" required>
                            <?php foreach ($schedPlants as $sp): ?>
                                <option value="<?= (int) $sp['id'] ?>"<?= (int) $sp['id'] === (int) $schedPlantId ? ' selected' : '' ?>><?= e($sp['name']) ?> · <?= e($sp['location']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error('plant_id') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="sched-type">Jenis perawatan</label>
                        <select class="select" id="sched-type" name="care_type" required><?= care_type_options('siram') ?></select>
                        <?= field_error('care_type') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="sched-interval">Ulangi setiap</label>
                        <div class="input-suffix"><input class="input" id="sched-interval" type="number" name="interval_days" min="1" max="365" value="3" required><span class="input-suffix__text">hari</span></div>
                        <?= field_error('interval_days') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="sched-time">Pukul</label>
                        <input class="input" id="sched-time" type="time" name="care_time" value="08:00" required>
                        <?= field_error('care_time') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="sched-start">Mulai tanggal</label>
                        <input class="input" id="sched-start" type="date" name="start_date" value="<?= e(today()) ?>" required>
                        <?= field_error('start_date') ?>
                    </div>
                    <div class="field" style="justify-content:flex-end">
                        <label class="switch" style="height:44px"><input type="checkbox" name="is_active" value="1" checked>Jadwal aktif</label>
                    </div>
                </div>
                <p class="field__hint" style="margin-top:4px">Satu tanaman punya satu jadwal per jenis perawatan. Menyimpan jenis yang sama akan memperbarui jadwal lama.</p>
            </div>
        </div>
        <div class="modal__foot">
            <button type="button" class="btn btn--ghost" data-modal-close>Batal</button>
            <button type="submit" class="btn btn--primary"><?= icon('check') ?>Simpan jadwal</button>
        </div>
    </form>
</dialog>
