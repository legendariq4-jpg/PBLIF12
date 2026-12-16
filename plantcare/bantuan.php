<?php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$admin = is_admin($user);

$guides = [
    ['droplet', 'water', 'Menyiram dengan benar', 'Tusukkan jari 2–3 cm ke media tanam. Bila kering, siram perlahan sampai air keluar dari lubang pot, lalu buang sisa air di tatakan.'],
    ['sun', 'leaf', 'Membaca kebutuhan cahaya', '“Tidak langsung” berarti terang tanpa sinar matahari mengenai daun. Daun pucat atau gosong adalah tanda cahaya terlalu kuat.'],
    ['heart-pulse', 'earth', 'Tanda butuh perhatian', 'Daun menguning dari bawah sering karena kelebihan air; ujung cokelat karena udara kering. Catat perubahan agar polanya terlihat.'],
];

$faqUser = [
    ['Bagaimana jadwal berulang bekerja?', 'Setiap jadwal punya ritme (misal 3 hari sekali) dan tanggal mulai. PlantCare otomatis membuat tugas untuk tanggal-tanggal yang jatuh tempo, sehingga kamu cukup mencentang saat sudah selesai.'],
    ['Apa yang terjadi jika saya lupa mencentang?', 'Tugas yang lewat akan tampil di bagian “Terlewat minggu ini” pada halaman Jadwal. Kamu masih bisa mencentangnya dan riwayat tetap tercatat.'],
    ['Bisakah saya mengubah ritme penyiraman?', 'Bisa. Buka detail tanaman, ketuk ikon pensil pada jadwal, lalu ubah intervalnya. Tugas mulai hari ini akan disusun ulang mengikuti ritme baru.'],
    ['Mengapa kondisi tanaman berubah sendiri?', 'Kondisi di kartu tanaman mengikuti catatan pertumbuhan terakhir. Saat menulis catatan, pilih “Sehat”, “Perlu perhatian”, atau “Sakit”.'],
    ['Apakah foto yang saya unggah aman?', 'Foto disimpan di server PlantCare dan hanya tampil di akunmu. Gunakan format JPG, PNG, atau WEBP dengan ukuran maksimal 3 MB.'],
];
$faqAdmin = [
    ['Apa beda katalog dan tanaman pengguna?', 'Katalog adalah referensi jenis tanaman (nama, cahaya, tips). Saat pengguna memilih jenis dari katalog, aturan perawatannya dipakai sebagai jadwal awal.'],
    ['Apakah mengubah aturan memengaruhi jadwal pengguna lama?', 'Tidak. Aturan hanya dipakai saat tanaman baru ditambahkan, agar ritme yang sudah disesuaikan pengguna tidak tertimpa.'],
    ['Bagaimana kepatuhan perawatan dihitung?', 'Jumlah tugas berstatus selesai dibagi seluruh tugas terjadwal pada rentang tanggal yang sama, dari pengguna berstatus aktif.'],
    ['Bagaimana menyimpan laporan sebagai PDF?', 'Buka Laporan, atur rentang tanggal, lalu tekan “Cetak / PDF” dan pilih “Simpan sebagai PDF” di jendela cetak browser.'],
    ['Apa yang terjadi saat pengguna dinonaktifkan?', 'Pengguna tidak dapat masuk dan tugas barunya berhenti dibuat. Data tanaman tetap tersimpan dan aktif kembali saat statusnya diaktifkan.'],
];
$faq = $admin ? array_merge($faqAdmin, array_slice($faqUser, 0, 2)) : $faqUser;

layout_start(['title' => 'Pusat bantuan', 'nav' => 'bantuan']);
echo page_head('Pusat bantuan', 'Panduan singkat agar setiap tanaman mendapat perawatan yang tepat.', ['eyebrow' => 'Kami di sini']);
?>
<section class="help-hero">
    <div>
        <p class="eyebrow">Mulai dari sini</p>
        <h2><?= $admin ? 'Kelola ekosistem PlantCare dengan tenang.' : 'Rawat tanaman tanpa menebak-nebak.' ?></h2>
        <p><?= $admin ? 'Katalog dan aturan perawatan yang rapi membantu setiap pengguna mendapat jadwal awal yang tepat.' : 'Tambahkan tanaman dari katalog, centang tugas setiap hari, dan tulis catatan saat ada perubahan. Sisanya kami ingatkan.' ?></p>
    </div>
    <a class="btn btn--soft" href="<?= e(url($admin ? 'admin/katalog.php' : 'user/tanaman-form.php')) ?>"><?= icon($admin ? 'leaf' : 'plus') ?><?= $admin ? 'Buka katalog' : 'Tambah tanaman' ?></a>
</section>

<div class="guides">
    <?php foreach ($guides as [$ic, $tone, $title, $text]): ?>
        <article class="guide">
            <span class="tile tile--<?= e($tone) ?> tile--lg"><?= icon($ic) ?></span>
            <h3 class="guide__title"><?= e($title) ?></h3>
            <p class="guide__text"><?= e($text) ?></p>
        </article>
    <?php endforeach; ?>
</div>

<div class="help-grid">
    <section aria-labelledby="h-faq">
        <h2 class="section-title" id="h-faq" style="margin-bottom:14px">Pertanyaan yang sering diajukan</h2>
        <div class="faq">
            <?php foreach ($faq as $i => [$q, $a]): ?>
                <details<?= $i === 0 ? ' open' : '' ?>>
                    <summary><?= e($q) ?><?= icon('plus') ?></summary>
                    <p><?= e($a) ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </section>
    <aside class="card contact-card">
        <span class="tile tile--brand tile--lg"><?= icon('message-circle') ?></span>
        <h2 class="card__title">Masih butuh bantuan?</h2>
        <p class="card__sub" style="line-height:1.6;margin-top:8px">Tim PlantCare membalas pada hari kerja, pukul 09.00–17.00 WIB.</p>
        <a class="btn btn--primary btn--block" style="margin-top:18px" href="mailto:halo@plantcare.app?subject=Bantuan%20PlantCare"><?= icon('mail') ?>halo@plantcare.app</a>
        <div class="tip" style="margin-top:16px"><?= icon('info') ?><div><p class="tip__title">Sertakan detail</p><p class="tip__text">Tuliskan nama tanaman dan tangkapan layar agar kami bisa membantu lebih cepat.</p></div></div>
    </aside>
</div>
<?php layout_end();
