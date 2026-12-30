<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

if ($open = get_int('open')) {
    $n = row('SELECT n.* FROM notifications n WHERE n.id=? AND ' . audience_sql(), [$open]);
    if ($n) {
        q('INSERT IGNORE INTO notification_reads (notification_id, user_id) VALUES (?,?)', [$n['id'], $user['id']]);
        // Not everyone who sees an alert may open the page behind it.
        $page = strtok($n['link'], '?');
        $target = match (true) {
            $page === 'stock.php' && !can('view_stock') => 'medicines.php' . strstr($n['link'], '?'),
            $page === 'lab_results.php' && !can(...NAV['lab_results'][3]) => 'laboratory.php' . strstr($n['link'], '?'),
            default => $n['link'],
        };
        redirect($target);
    }
    redirect('notifications.php');
}
if (is_post()) {
    run_actions(['read' => function () use ($user) {
        q('INSERT IGNORE INTO notification_reads (notification_id, user_id) SELECT n.id, ? FROM notifications n WHERE n.id=? AND ' . audience_sql(), [$user['id'], in_id('id')]);
        return 'Notification marked as read.';
    }, 'read_all' => function () use ($user) {
        q('INSERT IGNORE INTO notification_reads (notification_id, user_id) SELECT n.id, ? FROM notifications n WHERE ' . audience_sql(), [$user['id']]);
        return 'All notifications are marked as read.';
    }]);
}
$types = array_intersect_key(NOTIFICATION_LABELS, array_flip(visible_types()));
$showRead = get_str('show') === 'read';
$type = !$showRead && isset($types[get_str('type')]) ? get_str('type') : '';
$unread = unread_count();
layout_header('Notifications', 'notifications', 'Read notifications leave this list and move to the Read tab', $unread ? '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="read_all"><button class="btn btn-light"><i class="fa-solid fa-check-double"></i> Mark all as read</button></form>' : '');
$where = [[audience_sql()], [($showRead ? '' : 'NOT ') . 'EXISTS (SELECT 1 FROM notification_reads r WHERE r.notification_id=n.id AND r.user_id=?)', $user['id']]];
if ($type) {
    $where[] = ['n.type=?', $type];
}
$p = paged('n.*', 'notifications n', $where, 'n.created_at DESC, n.id DESC', 30);
$tabs = ['notifications.php' => 'Unread'];
foreach ($types as $k => $label) {
    $tabs["notifications.php?type=$k"] = $label;
}
$tabs['notifications.php?show=read'] = 'Read';
$current = 'notifications.php' . ($showRead ? '?show=read' : ($type ? "?type=$type" : ''));
?>
<nav class="tabs" aria-label="Notifications"><?php foreach ($tabs as $url => $label): ?><a href="<?= $url ?>"<?= $url === $current ? ' class="active" aria-current="page"' : '' ?>><?= $label ?></a><?php endforeach ?></nav>
<div class="card"><div class="table-responsive"><table class="table"><tbody>
  <?php foreach ($p['rows'] as $n): [$icon, $tone] = NOTIFICATION_STYLE[$n['type']]; ?>
  <tr><td style="width:44px"><i class="fa-solid <?= $icon ?> tone-<?= $tone ?>"></i></td><td><a href="notifications.php?open=<?= (int) $n['id'] ?>" class="<?= $showRead ? 'text-secondary' : 'fw-semibold' ?>"><?= e($n['title']) ?></a><small><?= e($n['message']) ?></small></td><td class="num text-secondary"><?= e(fdatetime($n['created_at'])) ?></td>
    <?php if (!$showRead): ?><td class="num"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><button class="btn btn-light btn-sm" aria-label="Mark as read: <?= e($n['title'] . ', ' . $n['message']) ?>"><i class="fa-solid fa-check"></i> Read</button></form></td><?php endif ?></tr>
  <?php endforeach ?>
  <?= $p['rows'] ? '' : empty_row(4, $showRead ? 'No read notifications.' : 'Nothing needs your attention.') ?></tbody></table></div><?php pager($p) ?></div>
<?php layout_footer();
