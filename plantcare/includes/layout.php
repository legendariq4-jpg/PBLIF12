<?php
declare(strict_types=1);

function nav_items(string $role): array
{
    if ($role === 'admin') {
        return [
            'main' => [
                'dashboard' => ['Dashboard', 'house', 'admin/dashboard.php'],
                'pengguna'  => ['Kelola pengguna', 'users', 'admin/pengguna.php'],
                'katalog'   => ['Katalog tanaman', 'leaf', 'admin/katalog.php'],
                'aturan'    => ['Aturan perawatan', 'calendar-days', 'admin/aturan.php'],
                'laporan'   => ['Laporan', 'chart-column', 'admin/laporan.php'],
            ],
            'mobile' => [
                'dashboard' => ['Dashboard', 'house', 'admin/dashboard.php'],
                'pengguna'  => ['Pengguna', 'users', 'admin/pengguna.php'],
                'katalog'   => ['Katalog', 'leaf', 'admin/katalog.php'],
                'laporan'   => ['Laporan', 'chart-column', 'admin/laporan.php'],
                'profil'    => ['Profil', 'user', 'pengaturan.php'],
            ],
        ];
    }
    return [
        'main' => [
            'beranda' => ['Beranda', 'house', 'user/beranda.php'],
            'tanaman' => ['Tanaman saya', 'leaf', 'user/tanaman.php'],
            'jadwal'  => ['Jadwal perawatan', 'calendar-days', 'user/jadwal.php'],
            'catatan' => ['Catatan pertumbuhan', 'file-text', 'user/catatan.php'],
            'riwayat' => ['Riwayat', 'history', 'user/riwayat.php'],
        ],
        'mobile' => [
            'beranda' => ['Beranda', 'house', 'user/beranda.php'],
            'tanaman' => ['Tanaman', 'leaf', 'user/tanaman.php'],
            'jadwal'  => ['Jadwal', 'calendar-days', 'user/jadwal.php'],
            'profil'  => ['Profil', 'user', 'pengaturan.php'],
        ],
    ];
}

/**
 * Buka kerangka halaman aplikasi (sidebar + topbar + <main>).
 * Opsi: title, nav, body_class, scripts[], hide_mobile_nav.
 */
function layout_start(array $o): void
{
    $user = current_user();
    $role = $user['role'] ?? 'user';
    $nav = $o['nav'] ?? '';
    $items = nav_items($role);
    $mobileKey = array_key_exists($nav, $items['mobile']) ? $nav : (in_array($nav, ['tanaman-detail', 'tanaman-form'], true) ? 'tanaman' : 'profil');
    if ($role === 'admin' && $nav === 'aturan') {
        $mobileKey = 'katalog';
    }
    $plantCount = $role === 'user' ? (int) value('SELECT COUNT(*) FROM plants WHERE user_id = ?', [$user['id']]) : 0;
    $GLOBALS['__layout'] = $o;

    render_head($o['title'] ?? APP_NAME, 'app ' . ($o['body_class'] ?? ''));
    ?>
    <a class="skip-link" href="#main">Lewati ke konten</a>
    <div class="shell">
        <aside class="sidebar" aria-label="Navigasi utama">
            <a class="brand" href="<?= e(url(home_path($user))) ?>">
                <span class="brand__mark"><?= icon('leaf') ?></span>
                <span class="brand__word">plantcare</span>
            </a>
            <span class="space-pill"><?= $role === 'admin' ? 'Ruang admin' : 'Ruang pengguna' ?></span>

            <p class="sidebar__label">Menu utama</p>
            <nav class="side-nav">
                <?php foreach ($items['main'] as $key => [$label, $ic, $href]): ?>
                    <a class="side-nav__item<?= $key === $nav || ($key === 'tanaman' && in_array($nav, ['tanaman-detail', 'tanaman-form'], true)) ? ' is-active' : '' ?>" href="<?= e(url($href)) ?>"<?= $key === $nav ? ' aria-current="page"' : '' ?>>
                        <?= icon($ic) ?><span><?= e($label) ?></span>
                        <?php if ($key === 'tanaman' && $plantCount): ?><span class="side-nav__count"><?= $plantCount ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <hr class="sidebar__rule">
            <nav class="side-nav">
                <a class="side-nav__item<?= $nav === 'pengaturan' ? ' is-active' : '' ?>" href="<?= e(url('pengaturan.php')) ?>"><?= icon('sun') ?><span>Pengaturan</span></a>
                <a class="side-nav__item<?= $nav === 'bantuan' ? ' is-active' : '' ?>" href="<?= e(url('bantuan.php')) ?>"><?= icon('circle-help') ?><span>Pusat bantuan</span></a>
            </nav>

            <div class="sidebar__spacer"></div>

            <div class="side-note">
                <?php if ($role === 'admin'): ?>
                    <?= icon('shield-check', 'side-note__icon') ?>
                    <p class="side-note__title">Kelola dengan bijak</p>
                    <p class="side-note__text">Akses admin untuk mengelola pengguna dan referensi perawatan tanaman.</p>
                <?php else: ?>
                    <?= icon('leaf', 'side-note__icon') ?>
                    <p class="side-note__title">Kebiasaan kecil,</p>
                    <p class="side-note__text">dampak yang hijau. Luangkan waktu sejenak untuk tanamanmu hari ini.</p>
                <?php endif; ?>
            </div>
            <hr class="sidebar__rule">
            <div class="side-user">
                <div>
                    <p class="side-user__name"><?= e($user['name']) ?></p>
                    <p class="side-user__role"><?= $role === 'admin' ? 'Administrator' : 'Akun pengguna' ?></p>
                </div>
                <form method="post" action="<?= e(url('logout.php')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="icon-btn icon-btn--plain" aria-label="Keluar" title="Keluar"><?= icon('log-out') ?></button>
                </form>
            </div>
            <p class="sidebar__copy"><?= APP_NAME ?> © <?= date('Y') ?></p>
        </aside>

        <div class="workspace">
            <header class="topbar">
                <div class="search" data-search>
                    <?= icon('search', 'search__icon') ?>
                    <input type="search" class="search__input" placeholder="<?= $role === 'admin' ? 'Cari pengguna atau tanaman…' : 'Cari tanaman atau catatan…' ?>" aria-label="Cari" autocomplete="off" data-search-input>
                    <kbd class="search__kbd" aria-hidden="true">/</kbd>
                    <div class="popover search__results" data-search-results hidden></div>
                </div>
                <p class="topbar__date"><?= e(date_long(today())) ?></p>
                <div class="topbar__notif"><?= notif_button() ?></div>
                <span class="topbar__rule" aria-hidden="true"></span>
                <div class="user-menu" data-dropdown>
                    <button type="button" class="user-menu__btn" data-dropdown-toggle aria-expanded="false" aria-haspopup="menu">
                        <span class="user-menu__text">
                            <span class="user-menu__name"><?= e($user['name']) ?></span>
                            <span class="user-menu__role"><?= $role === 'admin' ? 'Administrator' : 'Pengguna' ?></span>
                        </span>
                        <?= icon('chevron-down') ?>
                    </button>
                    <div class="popover menu" role="menu" data-dropdown-menu hidden>
                        <a class="menu__item" role="menuitem" href="<?= e(url('pengaturan.php')) ?>"><?= icon('user') ?>Profil &amp; pengaturan</a>
                        <a class="menu__item" role="menuitem" href="<?= e(url('bantuan.php')) ?>"><?= icon('circle-help') ?>Pusat bantuan</a>
                        <hr class="menu__rule">
                        <form method="post" action="<?= e(url('logout.php')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="menu__item menu__item--danger" role="menuitem"><?= icon('log-out') ?>Keluar</button>
                        </form>
                    </div>
                </div>
            </header>

            <main id="main" class="main" tabindex="-1">
    <?php
    $GLOBALS['__layout']['mobile_key'] = $mobileKey;
    $GLOBALS['__layout']['mobile_items'] = $items['mobile'];
}

function layout_end(): void
{
    $o = $GLOBALS['__layout'] ?? [];
    ?>
            </main>
        </div>
    </div>

    <?php if (empty($o['hide_mobile_nav'])): ?>
    <nav class="tabbar" aria-label="Navigasi bawah">
        <?php foreach ($o['mobile_items'] as $key => [$label, $ic, $href]): ?>
            <a class="tabbar__item<?= $key === $o['mobile_key'] ? ' is-active' : '' ?>" href="<?= e(url($href)) ?>"<?= $key === $o['mobile_key'] ? ' aria-current="page"' : '' ?>>
                <span class="tabbar__icon"><?= icon($ic) ?></span><span><?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <div class="notif-panel popover" data-notif-panel role="dialog" aria-label="Notifikasi" hidden>
        <div class="notif-panel__head">
            <p class="notif-panel__title">Notifikasi</p>
            <button type="button" class="link-btn" data-notif-readall>Tandai semua dibaca</button>
        </div>
        <div class="notif-panel__list" data-notif-list><p class="notif-panel__empty">Memuat…</p></div>
    </div>

    <?php render_confirm_dialog(); ?>
    <?php render_foot($o['scripts'] ?? []); ?>
    <?php
}

/** <head> + pembuka <body>, dipakai juga oleh halaman login/daftar. */
function render_head(string $title, string $bodyClass = ''): void
{
    $flashes = take_flashes();
    ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#F6F7F1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="description" content="PlantCare — catat tanaman, atur jadwal perawatan, dan pantau pertumbuhannya.">
    <title><?= e($title) ?> · <?= APP_NAME ?></title>
    <link rel="icon" href="<?= e(asset('img/ui/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preload" href="<?= e(url('assets/fonts/inter-latin-var.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="<?= e(trim($bodyClass)) ?>" data-base="<?= e(base_path()) ?>"<?= $flashes ? ' data-flash="' . e(json_encode($flashes, JSON_UNESCAPED_UNICODE)) . '"' : '' ?>>
    <?php
}

function render_foot(array $scripts = []): void
{
    ?>
    <div class="toasts" data-toasts aria-live="polite" aria-atomic="false"></div>
    <script src="<?= e(asset('vendor/lucide.min.js')) ?>"></script>
    <script src="<?= e(asset('js/app.js')) ?>"></script>
    <?php foreach ($scripts as $s): ?>
    <script src="<?= e(asset($s)) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
    <?php
}

function render_confirm_dialog(): void
{
    ?>
    <dialog class="modal modal--sm" id="confirm-dialog" aria-labelledby="confirm-title">
        <div class="modal__body">
            <span class="modal__alert"><?= icon('triangle-alert') ?></span>
            <h2 class="modal__title" id="confirm-title" data-confirm-title>Yakin?</h2>
            <p class="modal__text" data-confirm-text></p>
        </div>
        <div class="modal__foot">
            <button type="button" class="btn btn--ghost" data-modal-close>Batal</button>
            <button type="button" class="btn btn--danger" data-confirm-ok>Hapus</button>
        </div>
    </dialog>
    <?php
}
