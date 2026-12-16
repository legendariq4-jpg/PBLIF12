<?php
declare(strict_types=1);

/** Kerangka halaman masuk/daftar: panel foto di kiri, formulir di kanan. */
function auth_start(string $title): void
{
    render_head($title, 'auth-page');
    ?>
    <div class="auth">
        <aside class="auth__art" aria-hidden="true">
            <img src="<?= e(url('assets/img/ui/auth-hero.jpg')) ?>" alt="">
            <span class="brand">
                <span class="brand__mark"><?= icon('leaf') ?></span>
                <span class="brand__word">plantcare</span>
            </span>
            <div class="auth__quote">
                <p class="eyebrow">Kebun kecilmu, cerita besarmu</p>
                <h2>Sedikit perhatian, tumbuh lebih bahagia.</h2>
                <p>Catat setiap tanaman, atur jadwal siram dan pupuk, lalu saksikan koleksimu tumbuh dari hari ke hari.</p>
                <div class="auth__points">
                    <span><?= icon('calendar-days') ?>Jadwal berulang otomatis</span>
                    <span><?= icon('file-text') ?>Catatan pertumbuhan</span>
                    <span><?= icon('bell') ?>Pengingat harian</span>
                </div>
            </div>
        </aside>
        <main class="auth__panel" id="main">
            <div class="auth__form">
                <a class="brand auth__mobile-brand" href="<?= e(url('login.php')) ?>">
                    <span class="brand__mark"><?= icon('leaf') ?></span>
                    <span class="brand__word">plantcare</span>
                </a>
    <?php
}

function auth_end(): void
{
    ?>
            </div>
        </main>
    </div>
    <?php
    render_foot();
}
