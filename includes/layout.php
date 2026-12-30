<?php
declare(strict_types=1);

function asset(string $path): string
{
    return $path . '?v=' . filemtime(__DIR__ . '/../' . $path);
}

/** $themed is false for documents that are always printed on white paper. */
function html_head(string $title, bool $themed = true): void
{
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= e(setting('pharmacy_name')) ?></title>
<link rel="icon" href="assets/img/logo.png">
<?php if ($themed): ?><script src="<?= e(asset('assets/js/theme.js')) ?>"></script>
<?php endif ?>
<link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="assets/vendor/fontawesome/css/fontawesome.min.css">
<link rel="stylesheet" href="assets/vendor/fontawesome/css/solid.min.css">
<link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<?php
}

/** Opens the page. $actions is trusted HTML shown at the right of the title. */
function layout_header(string $title, string $active, string $subtitle = '', string $actions = ''): void
{
    $user = current_user();
    sync_notifications();
    $unread = unread_count();
    $staffWaiting = is_admin() ? array_sum(staff_requests()) : 0;
    html_head($title);
    ?>
<body data-session-left="<?= session_seconds_left() ?>">
<a class="visually-hidden-focusable skip-link" href="#main">Skip to content</a>
<aside class="sidebar" id="sidebar">
  <a class="sidebar-brand" href="<?= e(home_url()) ?>"><img src="assets/img/logo-transparent.png" width="1053" height="353" alt="Shifaa Pharmacy. A Promise for Quality"></a>
  <nav aria-label="Main">
    <?php foreach (NAV as $key => [$label, $url, $icon, $perms]):
        if ($perms && !can(...$perms)) { continue; } ?>
    <a href="<?= e($url) ?>" title="<?= e($label) ?>"<?= $key === $active ? ' class="active" aria-current="page"' : '' ?>>
      <i class="fa-solid <?= e($icon) ?>"></i><span><?= e($label) ?></span>
      <?php if ($key === 'notifications' && $unread): ?><b class="count"><?= $unread > 99 ? '99+' : $unread ?></b><?php endif ?>
      <?php if ($key === 'staff' && $staffWaiting): ?><b class="count"><?= $staffWaiting ?></b><?php endif ?>
    </a>
    <?php endforeach ?>
    <form method="post" action="logout.php"><?= csrf_field() ?><button title="Logout"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></button></form>
  </nav>
</aside>
<div class="sidebar-backdrop" data-sidebar-toggle></div>
<div class="shell">
  <header class="topbar">
    <button class="icon-btn" data-sidebar-toggle aria-label="Toggle menu"><i class="fa-solid fa-bars"></i></button>
    <div class="topbar-date"><?= e(date('l, d F Y')) ?></div>
    <div class="ms-auto d-flex align-items-center gap-2"><?php if (can('access_pos')): ?><a class="btn btn-primary topbar-pos" href="pos.php" title="Sales &amp; POS"<?= $active === 'pos' ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-cash-register"></i><span>Sales &amp; POS</span></a><?php endif ?>
    <?= theme_button() ?></div>
    <div class="dropdown">
      <button class="icon-btn" data-bs-toggle="dropdown" aria-label="Notifications, <?= $unread ?> unread"><i class="fa-solid fa-bell"></i><?php if ($unread): ?><b class="count"><?= $unread > 99 ? '99+' : $unread ?></b><?php endif ?></button>
      <div class="dropdown-menu dropdown-menu-end notif-menu">
        <?php $recent = visible_notifications(true, 6); ?>
        <?php foreach ($recent as $n): [$icon, $tone] = NOTIFICATION_STYLE[$n['type']]; ?>
        <a class="dropdown-item" href="notifications.php?open=<?= (int) $n['id'] ?>"><i class="fa-solid <?= $icon ?> tone-<?= $tone ?>"></i><span><strong><?= e($n['title']) ?></strong><small><?= e($n['message']) ?></small></span></a>
        <?php endforeach ?>
        <?php if (!$recent): ?><p class="text-secondary text-center small my-3">No unread notifications</p><?php endif ?>
        <a class="dropdown-item notif-all" href="notifications.php">View all notifications</a>
      </div>
    </div>
    <div class="dropdown">
      <button class="user-btn" data-bs-toggle="dropdown"><?= user_avatar($user) ?><span class="user-name"><strong><?= e($user['full_name']) ?></strong><small><?= e($user['position'] ?: 'Staff') ?></small></span><i class="fa-solid fa-chevron-down"></i></button>
      <div class="dropdown-menu dropdown-menu-end">
        <a class="dropdown-item" href="profile.php"><i class="fa-solid fa-user"></i> My profile</a>
        <form method="post" action="logout.php"><?= csrf_field() ?><button class="dropdown-item"><i class="fa-solid fa-right-from-bracket"></i> Logout</button></form>
      </div>
    </div>
  </header>
  <main id="main" class="content">
    <?php if (!empty($_SESSION['weak_password'])): ?>
    <div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation"></i> Your password is easy to guess. <a href="profile.php" class="alert-link">Change it now</a> before entering real data.</div>
    <?php endif ?>
    <?php show_flash() ?>
    <div class="page-head"><div><h1><?= e($title) ?></h1><?php if ($subtitle !== ''): ?><p><?= e($subtitle) ?></p><?php endif ?></div><div class="page-actions"><?= $actions ?></div></div>
<?php
}

/** What waits for the administrator in Staff Management: new sign-ups and forgotten passwords. */
function staff_requests(): array
{
    return array_map('intval', row('SELECT COALESCE(SUM(pending_approval),0) AS approvals, COUNT(password_reset_requested_at) AS resets FROM users WHERE deleted_at IS NULL AND is_admin=0'));
}

function show_flash(): void
{
    foreach ($_SESSION['flash'] ?? [] as [$type, $message]) {
        $icon = $type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation';
        echo '<div class="alert alert-' . e($type) . '" role="alert"><i class="fa-solid ' . $icon . '"></i> ' . e($message) . '</div>';
    }
    unset($_SESSION['flash']);
}

function layout_footer(array $scripts = []): void
{
    ?>
  </main>
</div>
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
  <div class="modal-body text-center p-4"><i class="fa-solid fa-triangle-exclamation confirm-icon"></i><h2 class="h5" id="confirmTitle">Are you sure?</h2><p class="text-secondary mb-4" id="confirmText"></p>
  <div class="d-flex gap-2"><button class="btn btn-light flex-fill" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger flex-fill" id="confirmOk">Confirm</button></div></div>
</div></div></div>
<div class="modal fade" id="sessionModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="sessionTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
  <div class="modal-body text-center p-4"><i class="fa-solid fa-clock confirm-icon"></i><h2 class="h5" id="sessionTitle">Your session is about to expire</h2><p class="text-secondary mb-4">You will be logged out in <strong id="sessionCount"></strong> seconds.</p>
  <button class="btn btn-primary w-100" id="sessionStay">Stay logged in</button></div>
</div></div></div>
<?php
    if (isset(old_input()['_modal'])) {
        echo json_block('old-input', old_input());
    }
    ?>
<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
<?php foreach ($scripts as $s): ?><script src="<?= e(asset($s)) ?>"></script>
<?php endforeach ?>
</body>
</html>
<?php
}

/* ---------- Components ---------- */

function theme_button(string $class = ''): string
{
    return '<button type="button" class="icon-btn ' . $class . '" data-theme-toggle aria-label="Switch between light and dark mode" title="Light or dark mode"><i class="fa-solid fa-moon theme-moon"></i><i class="fa-solid fa-sun theme-sun"></i></button>';
}

function badge(string $text, string $tone, string $icon = ''): string
{
    return '<span class="tag tag-' . $tone . '">' . ($icon ? '<i class="fa-solid ' . $icon . '"></i> ' : '') . e($text) . '</span>';
}

function lab_badge(string $status): string
{
    [$tone, $icon] = ['Positive' => ['green', 'fa-circle-plus'], 'Negative' => ['blue', 'fa-circle-minus'], 'Pending' => ['orange', 'fa-clock'], 'Completed' => ['gray', 'fa-circle-check']][$status];
    return badge(mb_strtoupper($status), $tone, $icon);
}

function stock_badge(array $m): string
{
    if ($m['sellable_qty'] <= 0) {
        return badge($m['expired_qty'] > 0 ? 'Expired only' : 'Out of stock', 'red', 'fa-circle-xmark');
    }
    return $m['sellable_qty'] <= $m['min_stock'] ? badge('Low stock', 'orange', 'fa-triangle-exclamation') : badge('In stock', 'green', 'fa-circle-check');
}

function expiry_badge(?string $date): string
{
    if (!$date) {
        return '<span class="text-secondary">No expiry</span>';
    }
    $days = (int) floor((strtotime($date) - strtotime(date('Y-m-d'))) / 86400);
    if ($days < 0) {
        return badge(fdate($date) . ' · expired', 'red');
    }
    return $days <= (int) setting('near_expiry_days') ? badge(fdate($date) . ' · ' . $days . ' days', 'orange') : e(fdate($date));
}

function options(array $items, mixed $selected, string $placeholder = ''): string
{
    $html = $placeholder !== '' ? '<option value="">' . e($placeholder) . '</option>' : '';
    foreach ($items as $value => $label) {
        $html .= '<option value="' . e($value) . '"' . ((string) $value === (string) $selected ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $html;
}

/** Labelled input. $attrs is trusted HTML such as 'required maxlength="80"'. */
function field(string $name, string $label, string $attrs = '', string $type = 'text', string $value = '', string $col = 'col-md-6', string $hint = ''): string
{
    static $n = 0;
    $id = 'f_' . $name . '_' . ++$n;
    $star = preg_match('/\brequired\b/', $attrs) ? ' <span class="req" aria-hidden="true">*</span>' : '';
    $input = $type === 'textarea'
        ? "<textarea class=\"form-control\" id=\"$id\" name=\"$name\" rows=\"3\" $attrs>" . e($value) . '</textarea>'
        : "<input class=\"form-control\" id=\"$id\" type=\"$type\" name=\"$name\" value=\"" . e($value) . "\" $attrs>";
    return "<div class=\"$col\"><label class=\"form-label\" for=\"$id\">" . e($label) . "$star</label>$input" . ($hint ? '<div class="form-text">' . e($hint) . '</div>' : '') . '</div>';
}

function select_field(string $name, string $label, array $items, mixed $selected = '', string $placeholder = '', string $attrs = '', string $col = 'col-md-6'): string
{
    static $n = 0;
    $id = 's_' . $name . '_' . ++$n;
    $star = preg_match('/\brequired\b/', $attrs) ? ' <span class="req" aria-hidden="true">*</span>' : '';
    return "<div class=\"$col\"><label class=\"form-label\" for=\"$id\">" . e($label) . "$star</label><select class=\"form-select\" id=\"$id\" name=\"$name\" $attrs>" . options($items, $selected, $placeholder) . '</select></div>';
}

/** Modal holding a form. $body is trusted HTML. */
function form_modal(string $id, string $title, string $action, string $body, string $submit = 'Save', string $size = ''): void
{
    ?>
<div class="modal fade" id="<?= $id ?>" tabindex="-1" aria-labelledby="<?= $id ?>Title" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable <?= $size ?>">
  <form class="modal-content" method="post"><?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= e($action) ?>"><input type="hidden" name="_modal" value="<?= $id ?>"><input type="hidden" name="id" value="">
    <div class="modal-header"><h2 class="modal-title h5" id="<?= $id ?>Title"><?= e($title) ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body"><div class="row g-3"><?= $body ?></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><?= e($submit) ?></button></div>
  </form>
</div></div>
<?php
}

/** Button that opens a modal, filling its form from $data and optionally retitling it. */
function modal_button(string $modal, string $label, string $icon, array $data = [], string $class = 'btn btn-primary', string $title = '', bool $iconOnly = false): string
{
    return '<button type="button" class="' . $class . '" data-modal="#' . $modal . '" data-fill="' . json_attr((object) $data) . '"'
        . ($title ? ' data-title="' . e($title) . '"' : '') . ' title="' . e($label) . '"' . ($iconOnly ? ' aria-label="' . e($label) . '"' : '') . '>'
        . '<i class="fa-solid ' . $icon . '"></i>' . ($iconOnly ? '' : ' ' . e($label)) . '</button>';
}

/** One-button form for a row action, with a confirmation dialog. */
function action_button(string $action, int $id, string $label, string $icon, string $confirm, string $class = 'btn-row danger', bool $iconOnly = true): string
{
    return '<form method="post" class="d-inline" data-confirm="' . e($confirm) . '">' . csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="id" value="' . $id . '">'
        . '<button class="' . $class . '" title="' . e($label) . '" aria-label="' . e($label) . '"><i class="fa-solid ' . $icon . '"></i>' . ($iconOnly ? '' : ' ' . e($label)) . '</button></form>';
}

function pager(array $p): void
{
    if (!$p['total']) {
        return;
    }
    $first = ($p['page'] - 1) * $p['per'] + 1;
    echo '<div class="pager"><span>' . number_format($first) . '–' . number_format(min($p['total'], $first + $p['per'] - 1)) . ' of ' . number_format($p['total']) . '</span>';
    if ($p['pages'] > 1) {
        $link = fn(int $n, string $label, bool $on) => $on
            ? '<a class="btn btn-light btn-sm" href="' . e(url_with(['page' => $n])) . '">' . $label . '</a>'
            : '<span class="btn btn-light btn-sm disabled">' . $label . '</span>';
        echo '<div>' . $link($p['page'] - 1, 'Previous', $p['page'] > 1) . '<span class="mx-2">Page ' . $p['page'] . ' of ' . $p['pages'] . '</span>' . $link($p['page'] + 1, 'Next', $p['page'] < $p['pages']) . '</div>';
    }
    echo '</div>';
}

function empty_row(int $cols, string $message): string
{
    return '<tr><td colspan="' . $cols . '" class="empty-cell">' . e($message) . '</td></tr>';
}

/** Permission checkboxes grouped by module. Boxes outside $grantable are shown but locked. */
function permission_grid(array $selected, array $grantable): string
{
    $html = '<div class="perm-grid">';
    foreach (PERMISSIONS as $module => $perms) {
        $html .= '<fieldset><legend>' . e($module) . '<button type="button" class="btn-link-sm" data-toggle-group>All</button></legend>';
        foreach ($perms as $key => $label) {
            $html .= '<label class="form-check"><input class="form-check-input" type="checkbox" name="permissions[]" value="' . $key . '"'
                . (in_array($key, $selected, true) ? ' checked' : '') . (in_array($key, $grantable, true) ? '' : ' disabled') . '><span>' . e($label) . '</span></label>';
        }
        $html .= '</fieldset>';
    }
    return $html . '</div>';
}
