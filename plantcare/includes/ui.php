<?php
declare(strict_types=1);

/* Komponen tampilan kecil yang dipakai ulang di banyak halaman. */

function icon(string $name, string $class = ''): string
{
    return '<i data-lucide="' . e($name) . '" class="icon' . ($class ? ' ' . e($class) : '') . '" aria-hidden="true"></i>';
}

/** tone: neutral | ok | warm | warn | danger | brand | outline */
function badge(string $label, string $tone = 'neutral', ?string $iconName = null, bool $dot = false): string
{
    $inner = ($dot ? '<span class="badge__dot"></span>' : '') . ($iconName ? icon($iconName) : '') . '<span>' . e($label) . '</span>';
    return '<span class="badge badge--' . e($tone) . '">' . $inner . '</span>';
}

function health_badge(string $status, bool $onPhoto = false): string
{
    $h = health($status);
    return '<span class="badge badge--' . $h['tone'] . ($onPhoto ? ' badge--photo' : '') . '"><span class="badge__dot"></span><span>' . e($h['label']) . '</span></span>';
}

function icon_tile(string $careType, bool $done = false, string $size = ''): string
{
    $c = care($careType);
    $cls = 'tile tile--' . $c['tone'] . ($done ? ' is-done' : '') . ($size ? ' tile--' . $size : '');
    return '<span class="' . $cls . '">' . icon($done ? 'check' : $c['icon']) . '</span>';
}

function avatar(string $name, string $size = ''): string
{
    return '<span class="avatar' . ($size ? ' avatar--' . e($size) : '') . '" aria-hidden="true">' . e(initials($name)) . '</span>';
}

/**
 * Kepala halaman: eyebrow kecil, judul, subjudul, dan aksi di kanan.
 * Di mobile, tombol lonceng tampil bila tidak ada aksi lain.
 */
function page_head(string $title, string $subtitle = '', array $opt = []): string
{
    $eyebrow = $opt['eyebrow'] ?? '';
    $actions = $opt['actions'] ?? '';
    $mobileAction = $opt['mobile_action'] ?? null;
    $html = '<header class="page-head">';
    $html .= '<div class="page-head__text">';
    if ($eyebrow !== '') {
        $html .= '<p class="eyebrow">' . e($eyebrow) . '</p>';
    }
    $html .= '<h1 class="page-title">' . e($title) . '</h1>';
    if ($subtitle !== '') {
        $html .= '<p class="page-sub">' . e($subtitle) . '</p>';
    }
    $html .= '</div>';
    if ($actions !== '') {
        $html .= '<div class="page-head__actions">' . $actions . '</div>';
    }
    $html .= '<div class="page-head__mobile only-mobile">' . ($mobileAction ?? notif_button('icon-btn--soft')) . '</div>';
    return $html . '</header>';
}

function notif_button(string $extra = ''): string
{
    $user = current_user();
    $unread = $user ? unread_count((int) $user['id']) : 0;
    return '<button type="button" class="icon-btn ' . e($extra) . '" data-notif-toggle aria-label="Notifikasi' . ($unread ? ' (' . $unread . ' belum dibaca)' : '') . '" aria-haspopup="dialog">'
        . icon('bell') . '<span class="icon-btn__dot" data-notif-dot' . ($unread ? '' : ' hidden') . '></span></button>';
}

function plant_card(array $p, string $variant = ''): string
{
    $href = url('user/tanaman-detail.php?id=' . (int) $p['id']);
    $status = $p['status'] ?? ['label' => '', 'tone' => 'neutral'];
    ob_start(); ?>
    <article class="plant-card <?= $variant ? 'plant-card--' . e($variant) : '' ?>">
        <a class="plant-card__link" href="<?= e($href) ?>" aria-label="Lihat detail <?= e($p['name']) ?>"></a>
        <div class="plant-card__media">
            <img src="<?= e(plant_photo($p)) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
            <?php if ($p['health_status'] !== 'sehat'): ?><?= health_badge($p['health_status'], true) ?><?php endif; ?>
        </div>
        <div class="plant-card__body">
            <h3 class="plant-card__name"><?= e($p['name']) ?></h3>
            <p class="plant-card__latin"><?= e($p['latin_name'] ?: 'Tanpa nama latin') ?></p>
            <p class="plant-card__loc"><?= icon('map-pin') ?><span><?= e($p['location']) ?></span></p>
            <div class="plant-card__foot">
                <?= badge($status['label'], $status['tone']) ?>
                <span class="plant-card__arrow"><?= icon('arrow-right') ?></span>
            </div>
        </div>
    </article>
    <?php return (string) ob_get_clean();
}

function task_status_text(array $t): array
{
    if ($t['status'] === 'done') {
        return ['text' => 'Selesai pukul ' . time_dot($t['completed_at']), 'tone' => 'ok'];
    }
    if ($t['due_date'] < today()) {
        return ['text' => 'Terlewat · ' . day_relative($t['due_date']), 'tone' => 'danger'];
    }
    if ($t['due_date'] > today()) {
        return ['text' => 'Terjadwal', 'tone' => 'muted'];
    }
    return ['text' => 'Belum selesai', 'tone' => 'warm'];
}

function task_check(array $t): string
{
    $done = $t['status'] === 'done';
    $future = $t['due_date'] > today();
    $label = ($done ? 'Batalkan selesai: ' : 'Tandai selesai: ') . task_title($t);
    return '<button type="button" class="check" data-task-toggle="' . (int) $t['id'] . '" aria-pressed="' . ($done ? 'true' : 'false') . '"'
        . ' aria-label="' . e($label) . '"' . ($future ? ' disabled title="Belum waktunya"' : '') . '>' . icon('check') . '</button>';
}

/**
 * Satu baris tugas.
 * variant "list": daftar ringkas (kartu "Perawatan hari ini" di desktop)
 * variant "card": kartu besar di halaman Jadwal
 * variant "link": baris dengan panah (mobile "Butuh perhatian")
 */
function task_item(array $t, string $variant = 'list'): string
{
    $done = $t['status'] === 'done';
    $title = task_title($t);
    $status = task_status_text($t);
    $cls = 'task task--' . $variant . ($done ? ' is-done' : '') . ($status['tone'] === 'danger' ? ' is-overdue' : '');
    $data = ' data-task-row="' . (int) $t['id'] . '"';

    if ($variant === 'link') {
        return '<a class="' . $cls . '" href="' . e(url('user/jadwal.php')) . '"' . $data . '>'
            . icon_tile($t['care_type'], false, 'lg')
            . '<span class="task__body"><span class="task__title">' . e($title) . '</span>'
            . '<span class="task__meta">' . e(time_dot($t['due_time'])) . '<span class="sep"></span>' . e($t['location']) . '</span></span>'
            . '<span class="task__arrow">' . icon('arrow-right') . '</span></a>';
    }

    if ($variant === 'card') {
        return '<article class="' . $cls . '"' . $data . '>'
            . '<div class="task__main">' . icon_tile($t['care_type'], $done, 'lg')
            . '<div class="task__body"><h3 class="task__title">' . e($title) . '</h3>'
            . '<p class="task__meta">' . e($t['location']) . ' · ' . e(interval_label((int) $t['interval_days'])) . '</p></div>'
            . task_check($t) . '</div>'
            . '<div class="task__foot"><span class="task__time">' . icon('clock') . e(time_dot($t['due_time'])) . '</span>'
            . '<span class="task__status tone-' . $status['tone'] . '" data-task-status>' . e($status['text']) . '</span></div>'
            . '</article>';
    }

    $meta = $done
        ? time_dot($t['due_time']) . '<span class="sep"></span><span data-task-status>' . e($status['text']) . '</span>'
        : time_dot($t['due_time']) . '<span class="sep"></span><span data-task-status>' . e($t['location']) . '</span>';
    return '<div class="' . $cls . '"' . $data . ' data-location="' . e($t['location']) . '">'
        . icon_tile($t['care_type'], $done)
        . '<div class="task__body"><p class="task__title">' . e($title) . '</p><p class="task__meta">' . $meta . '</p></div>'
        . task_check($t) . '</div>';
}

function empty_state(string $iconName, string $title, string $text, string $action = ''): string
{
    return '<div class="empty"><span class="empty__icon">' . icon($iconName) . '</span>'
        . '<p class="empty__title">' . e($title) . '</p><p class="empty__text">' . e($text) . '</p>'
        . ($action ? '<div class="empty__action">' . $action . '</div>' : '') . '</div>';
}

function options(array $items, ?string $selected, bool $assoc = true): string
{
    $html = '';
    foreach ($items as $k => $v) {
        $val = $assoc ? (string) $k : (string) $v;
        $html .= '<option value="' . e($val) . '"' . ($val === (string) $selected ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    return $html;
}

function care_type_options(?string $selected = null): string
{
    return options(array_map(static fn($c) => $c['label'], CARE_TYPES), $selected);
}

/** Navigasi halaman bergaya desain admin: < 1 2 … > */
function pagination(int $page, int $pages): string
{
    if ($pages <= 1) {
        return '';
    }
    $link = static fn(int $p, string $label, string $cls = '', string $aria = '') =>
        '<a class="pager__item ' . $cls . '" href="' . e(query_with(['page' => $p])) . '"' . ($aria ? ' aria-label="' . e($aria) . '"' : '') . '>' . $label . '</a>';
    $html = '<nav class="pager" aria-label="Halaman">';
    $html .= $page > 1 ? $link($page - 1, icon('chevron-left'), 'pager__arrow', 'Sebelumnya') : '<span class="pager__item pager__arrow is-disabled">' . icon('chevron-left') . '</span>';
    $shown = [];
    foreach ([1, $page - 1, $page, $page + 1, $pages] as $p) {
        if ($p >= 1 && $p <= $pages) {
            $shown[$p] = true;
        }
    }
    ksort($shown);
    $prev = 0;
    foreach (array_keys($shown) as $p) {
        if ($prev && $p - $prev > 1) {
            $html .= '<span class="pager__item pager__gap">…</span>';
        }
        $html .= $p === $page ? '<span class="pager__item is-active" aria-current="page">' . $p . '</span>' : $link($p, (string) $p);
        $prev = $p;
    }
    $html .= $page < $pages ? $link($page + 1, icon('chevron-right'), 'pager__arrow', 'Berikutnya') : '<span class="pager__item pager__arrow is-disabled">' . icon('chevron-right') . '</span>';
    return $html . '</nav>';
}

/** Hitung offset paginasi. */
function paginate(int $total, int $perPage): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, int_param('page', 1)), $pages);
    $offset = ($page - 1) * $perPage;
    return [
        'page' => $page, 'pages' => $pages, 'offset' => $offset, 'limit' => $perPage,
        'from' => $total ? $offset + 1 : 0, 'to' => min($total, $offset + $perPage), 'total' => $total,
    ];
}

function field_error(string $name): string
{
    return '<p class="field__error" data-error-for="' . e($name) . '" hidden></p>';
}
