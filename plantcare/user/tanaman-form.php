<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = require_login('user');
$uid = (int) $user['id'];
$editId = int_param('id');
$plant = $editId ? owned_plant($editId, $uid) : null;
if ($editId && !$plant) {
    flash('error', 'Tanaman tidak ditemukan.');
    redirect('user/tanaman.php');
}
$isEdit = $plant !== null;

$catalog = rows('SELECT * FROM plant_catalog ORDER BY name');
$rules = rows('SELECT * FROM care_rules WHERE is_active = 1');
$catalogJson = [];
foreach ($catalog as $c) {
    $catalogJson[(int) $c['id']] = [
        'name' => $c['name'], 'latin' => $c['latin_name'], 'light' => $c['light'],
        'image' => media_url($c['image']), 'tip' => $c['care_tip'], 'rules' => (object) [],
    ];
}
foreach ($rules as $r) {
    $catalogJson[(int) $r['catalog_id']]['rules']->{$r['care_type']} = ['interval' => (int) $r['interval_days'], 'time' => substr($r['default_time'], 0, 5)];
}

$editableTypes = ['siram', 'pupuk', 'semprot', 'pangkas'];
$schedules = $isEdit ? (schedules_for_plants([(int) $plant['id']])[(int) $plant['id']] ?? []) : [];
$defaults = ['siram' => [3, '08:00', true], 'pupuk' => [14, '16:00', true], 'semprot' => [2, '10:00', false], 'pangkas' => [60, '15:00', false]];

$v = [
    'catalog_id' => $plant['catalog_id'] ?? '',
    'name' => $plant['name'] ?? '',
    'latin_name' => $plant['latin_name'] ?? '',
    'location' => $plant['location'] ?? '',
    'light' => $plant['light'] ?? 'Tidak langsung',
    'acquired_at' => $plant['acquired_at'] ?? today(),
    'health_status' => $plant['health_status'] ?? 'sehat',
    'notes' => $plant['notes'] ?? '',
];
$preview = $plant ? plant_photo($plant) : media_url(null);

layout_start([
    'title' => $isEdit ? 'Ubah ' . $plant['name'] : 'Tambah tanaman',
    'nav' => 'tanaman-form',
    'scripts' => ['js/plant-form.js'],
]);
?>
<nav class="crumbs" aria-label="Lokasi halaman">
    <a href="<?= e(url('user/tanaman.php')) ?>">Tanaman saya</a><?= icon('chevron-right') ?>
    <?php if ($isEdit): ?><a href="<?= e(url('user/tanaman-detail.php?id=' . (int) $plant['id'])) ?>"><?= e($plant['name']) ?></a><?= icon('chevron-right') ?><span>Ubah</span>
    <?php else: ?><span>Tambah tanaman</span><?php endif; ?>
</nav>
<?= page_head(
    $isEdit ? 'Ubah ' . $plant['name'] : 'Tambah tanaman',
    $isEdit ? 'Perbarui data dan ritme perawatan. Tugas mendatang disesuaikan otomatis.' : 'Pilih dari katalog agar jadwal siram dan pupuk langsung terisi sesuai kebutuhannya.',
    ['eyebrow' => $isEdit ? 'Data tanaman' : 'Anggota baru kebunmu', 'mobile_action' => '']
) ?>

<form class="form-layout" method="post" action="<?= e(url('api/plants.php')) ?>" enctype="multipart/form-data" data-ajax novalidate data-plant-form data-mode="<?= $isEdit ? 'edit' : 'create' ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= $isEdit ? (int) $plant['id'] : '' ?>">
    <script type="application/json" data-catalog><?= json_encode($catalogJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>

    <div>
        <div class="form-alert" data-form-alert hidden style="margin-bottom:16px"><?= icon('circle-alert') ?><span data-form-alert-text></span></div>

        <section class="card form-section" aria-labelledby="h-kind">
            <div class="card__head"><div><h2 class="card__title" id="h-kind">Jenis tanaman</h2><p class="card__sub">Referensi dari katalog PlantCare, dikelola oleh admin.</p></div></div>
            <div class="catalog-pick" role="radiogroup" aria-labelledby="h-kind">
                <?php foreach ($catalog as $c): ?>
                    <label class="catalog-opt">
                        <input type="radio" name="catalog_id" value="<?= (int) $c['id'] ?>"<?= (string) $v['catalog_id'] === (string) $c['id'] ? ' checked' : '' ?>>
                        <span class="catalog-opt__inner">
                            <img src="<?= e(media_url($c['image'])) ?>" alt="" loading="lazy">
                            <span class="catalog-opt__name"><?= e($c['name']) ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
                <label class="catalog-opt">
                    <input type="radio" name="catalog_id" value=""<?= (string) $v['catalog_id'] === '' ? ' checked' : '' ?>>
                    <span class="catalog-opt__inner">
                        <span class="catalog-opt__ph"><?= icon('sprout') ?></span>
                        <span class="catalog-opt__name">Lainnya</span>
                    </span>
                </label>
            </div>
        </section>

        <section class="card form-section" aria-labelledby="h-id">
            <div class="card__head"><h2 class="card__title" id="h-id">Identitas &amp; tempat</h2></div>
            <div class="form-grid">
                <div class="field">
                    <label class="field__label" for="f-name">Nama panggilan</label>
                    <input class="input" id="f-name" name="name" maxlength="100" value="<?= e($v['name']) ?>" placeholder="Contoh: Monstera" required data-pv="name">
                    <?= field_error('name') ?>
                </div>
                <div class="field">
                    <label class="field__label" for="f-latin">Nama latin <small>opsional</small></label>
                    <input class="input" id="f-latin" name="latin_name" maxlength="150" value="<?= e($v['latin_name']) ?>" placeholder="Monstera deliciosa" data-pv="latin">
                </div>
                <div class="field">
                    <label class="field__label" for="f-loc">Lokasi</label>
                    <input class="input" id="f-loc" name="location" maxlength="100" list="loc-list" value="<?= e($v['location']) ?>" placeholder="Teras depan" required data-pv="loc">
                    <datalist id="loc-list"><?php foreach (LOCATIONS as $l): ?><option value="<?= e($l) ?>"><?php endforeach; ?></datalist>
                    <?= field_error('location') ?>
                </div>
                <div class="field">
                    <label class="field__label" for="f-light">Kebutuhan cahaya</label>
                    <select class="select" id="f-light" name="light"><?= options(LIGHT_LEVELS, $v['light'], false) ?></select>
                </div>
                <div class="field">
                    <label class="field__label" for="f-date">Mulai dirawat</label>
                    <input class="input" id="f-date" type="date" name="acquired_at" value="<?= e($v['acquired_at']) ?>" max="<?= e(today()) ?>" required>
                    <?= field_error('acquired_at') ?>
                </div>
                <div class="field">
                    <label class="field__label" for="f-health">Kondisi saat ini</label>
                    <select class="select" id="f-health" name="health_status"><?= options(array_map(static fn($h) => $h['label'], HEALTH), $v['health_status']) ?></select>
                </div>
                <div class="field span-2">
                    <span class="field__label">Foto tanaman <small>opsional · JPG/PNG/WEBP, maks. 3 MB</small></span>
                    <label class="upload">
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="#plant-photo-preview">
                        <span class="upload__preview" id="plant-photo-preview"><img src="<?= e($preview) ?>" alt=""></span>
                        <span><span class="upload__title" style="display:block"><?= $isEdit && $plant['photo'] ? 'Ganti foto' : 'Unggah foto sendiri' ?></span><span class="upload__hint">Tanpa foto, kami memakai gambar dari katalog.</span></span>
                    </label>
                    <?= field_error('photo') ?>
                </div>
                <div class="field span-2">
                    <label class="field__label" for="f-notes">Catatan pribadi <small>opsional</small></label>
                    <textarea class="textarea" id="f-notes" name="notes" rows="3" placeholder="Asal tanaman, media tanam, atau hal yang perlu diingat."><?= e($v['notes']) ?></textarea>
                </div>
            </div>
        </section>

        <section class="card form-section" id="jadwal" aria-labelledby="h-sched">
            <div class="card__head"><div><h2 class="card__title" id="h-sched">Jadwal perawatan</h2><p class="card__sub" data-sched-hint><?= $isEdit ? 'Mengubah ritme akan menyusun ulang tugas mulai hari ini.' : 'Terisi otomatis dari katalog. Sesuaikan bila perlu.' ?></p></div></div>
            <div class="sched-editor">
                <?php foreach ($editableTypes as $type):
                    $s = $schedules[$type] ?? null;
                    [$dInt, $dTime, $dOn] = $defaults[$type];
                    $on = $isEdit ? ($s !== null && (int) $s['is_active'] === 1) : $dOn;
                    $interval = $s ? (int) $s['interval_days'] : $dInt;
                    $time = $s ? substr($s['care_time'], 0, 5) : $dTime;
                ?>
                    <div class="sched-edit<?= $on ? '' : ' is-off' ?>" data-sched-row="<?= e($type) ?>">
                        <label class="switch"><span class="sr-only">Aktifkan <?= e(care($type)['label']) ?></span><input type="checkbox" name="sched[<?= e($type) ?>][on]" value="1"<?= $on ? ' checked' : '' ?> data-sched-on></label>
                        <span class="sched-edit__name"><?= icon_tile($type) ?><?= e(care($type)['label']) ?></span>
                        <label class="input-suffix"><span class="sr-only">Interval <?= e(care($type)['label']) ?></span><input class="input" type="number" min="1" max="365" name="sched[<?= e($type) ?>][interval]" value="<?= $interval ?>" data-sched-interval><span class="input-suffix__text">hari</span></label>
                        <label><span class="sr-only">Jam <?= e(care($type)['label']) ?></span><input class="input" type="time" name="sched[<?= e($type) ?>][time]" value="<?= e($time) ?>" data-sched-time></label>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="field" style="margin-top:16px;max-width:260px">
                <label class="field__label" for="f-start">Tugas pertama mulai</label>
                <input class="input" id="f-start" type="date" name="sched_start" value="<?= e(today()) ?>" min="<?= e(add_days(today(), -30)) ?>">
                <p class="field__hint">Berlaku untuk jadwal baru atau yang ritmenya diubah.</p>
            </div>
            <?= field_error('sched') ?>
        </section>
    </div>

    <aside class="preview-card">
        <p class="eyebrow" style="margin-bottom:12px">Pratinjau kartu</p>
        <article class="plant-card">
            <div class="plant-card__media"><img src="<?= e($preview) ?>" alt="" data-pv-img></div>
            <div class="plant-card__body">
                <h3 class="plant-card__name" data-pv-name><?= e($v['name'] ?: 'Nama tanaman') ?></h3>
                <p class="plant-card__latin" data-pv-latin><?= e($v['latin_name'] ?: 'Nama latin') ?></p>
                <p class="plant-card__loc"><?= icon('map-pin') ?><span data-pv-loc><?= e($v['location'] ?: 'Lokasi') ?></span></p>
                <div class="plant-card__foot"><?= badge($isEdit ? 'Tersimpan' : 'Baru', 'ok') ?><span class="plant-card__arrow"><?= icon('arrow-right') ?></span></div>
            </div>
        </article>
        <div class="tip" style="margin-top:16px" data-pv-tip-box<?= $plant && $plant['care_tip'] ? '' : ' hidden' ?>><?= icon('leaf') ?><div><p class="tip__title">Tips singkat</p><p class="tip__text" data-pv-tip><?= e($plant['care_tip'] ?? '') ?></p></div></div>
        <div class="stack-12" style="margin-top:20px">
            <button type="submit" class="btn btn--primary btn--lg btn--block"><?= icon('check') ?><?= $isEdit ? 'Simpan perubahan' : 'Simpan tanaman' ?></button>
            <a class="btn btn--ghost btn--block" href="<?= e(url($isEdit ? 'user/tanaman-detail.php?id=' . (int) $plant['id'] : 'user/tanaman.php')) ?>">Batal</a>
        </div>
    </aside>

    <div class="form-actions only-mobile" style="margin-top:8px">
        <button type="submit" class="btn btn--primary btn--lg btn--block"><?= icon('check') ?><?= $isEdit ? 'Simpan perubahan' : 'Simpan tanaman' ?></button>
    </div>
</form>
<?php layout_end();
