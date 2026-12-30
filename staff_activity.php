<?php
require __DIR__ . '/includes/bootstrap.php';
require_permission('view_staff');

$where = [];
$user = get_int('user');
if ($user) { $where[] = ['a.user_id=?', $user]; }
if (get_str('module') !== '') { $where[] = ['a.module=?', get_str('module')]; }
if (is_date(get_str('from'))) { $where[] = ['a.created_at >= ?', get_str('from')]; }
if (is_date(get_str('to'))) { $where[] = ['a.created_at < ? + INTERVAL 1 DAY', get_str('to')]; }
$p = paged('a.*, u.full_name', 'activity_logs a LEFT JOIN users u ON u.id=a.user_id', $where, 'a.id DESC', 30);
$modules = array_column(rows('SELECT DISTINCT module FROM activity_logs ORDER BY module'), 'module', 'module');
$people = array_column(rows('SELECT id, full_name FROM users ORDER BY full_name'), 'full_name', 'id');
layout_header('Staff Activities', 'staff', 'Who did what, and when', '<a class="btn btn-light" href="staff.php"><i class="fa-solid fa-arrow-left"></i> All staff</a>');
?>
<div class="card">
  <form class="filters" data-auto-submit><select class="form-select" name="user" aria-label="Staff member"><?= options($people, $user, 'All staff') ?></select><select class="form-select" name="module" aria-label="Module"><?= options($modules, get_str('module'), 'All modules') ?></select>
    <label>From <input class="form-control" type="date" name="from" value="<?= e(get_str('from')) ?>"></label><label>To <input class="form-control" type="date" name="to" value="<?= e(get_str('to')) ?>"></label></form>
  <div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Staff member</th><th>Module</th><th>Action</th><th>Details</th><th>IP address</th></tr></thead><tbody>
  <?php foreach ($p['rows'] as $r): ?><tr><td class="text-nowrap"><?= e(fdatetime($r['created_at'])) ?></td><td><?= e($r['full_name'] ?? 'System') ?></td><td><?= e($r['module']) ?></td><td><?= e($r['action']) ?></td><td><?= e($r['description'] ?: '—') ?></td><td><?= e($r['ip']) ?></td></tr><?php endforeach ?>
  <?= $p['rows'] ? '' : empty_row(6, 'No activity to show.') ?></tbody></table></div>
  <?php pager($p) ?>
</div>
<?php layout_footer();
