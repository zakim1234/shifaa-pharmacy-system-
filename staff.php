<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/staff.php';
require_permission('view_staff', 'add_staff');
if (!can('view_staff')) {
    redirect('staff_form.php');
}

if (is_post()) {
    demand('@admin'); // Status, password resets and deletion belong to the administrator alone.
    run_actions([
        'status' => function () {
            $u = editable_staff(in_id('id'));
            $new = $u['status'] === 'active' ? 'inactive' : 'active';
            q('UPDATE users SET status=?, pending_approval=0 WHERE id=?', [$new, $u['id']]);
            if ($new === 'inactive') {
                q('DELETE FROM remember_tokens WHERE user_id=?', [$u['id']]);
            }
            log_activity('Staff', $new === 'active' ? 'Activated staff' : 'Deactivated staff', $u['full_name']);
            return "{$u['full_name']} is now $new.";
        },
        'reset' => function () {
            $u = editable_staff(in_id('id'));
            set_password((int) $u['id'], check_new_password((string) ($_POST['password'] ?? ''), (string) ($_POST['password_confirm'] ?? '')));
            log_activity('Staff', 'Reset staff password', $u['full_name']);
            return "The password for {$u['full_name']} was reset. Any open session was signed out.";
        },
        'delete' => function () {
            $u = editable_staff(in_id('id'));
            // Kept as a closed account because sales and lab records name this person.
            q("UPDATE users SET deleted_at=NOW(), status='inactive', pending_approval=0, password_reset_requested_at=NULL, picture=NULL, email=CONCAT(LEFT(email,170),'#',id), username=CONCAT(LEFT(username,65),'#',id) WHERE id=?", [$u['id']]);
            q('DELETE FROM user_permissions WHERE user_id=?', [$u['id']]);
            q('DELETE FROM remember_tokens WHERE user_id=?', [$u['id']]);
            delete_picture($u['picture'], 'users');
            log_activity('Staff', 'Deleted staff', $u['full_name']);
            return "{$u['full_name']} was deleted. Their past sales and records are kept.";
        },
    ]);
}

$where = [['u.deleted_at IS NULL']];
if (($s = get_str('q')) !== '') {
    $where[] = ['u.full_name LIKE ? OR u.email LIKE ? OR u.username LIKE ? OR u.phone LIKE ?', like($s), like($s), like($s), like($s)];
}
if (in_array(get_str('status'), ['active', 'inactive'], true)) {
    $where[] = ['u.status=?', get_str('status')];
} elseif (get_str('status') === 'requests') {
    $where[] = ['u.pending_approval=1 OR u.password_reset_requested_at IS NOT NULL'];
}
$p = paged('u.*, (SELECT COUNT(*) FROM user_permissions x WHERE x.user_id=u.id) AS perms', 'users u', $where, 'u.is_admin DESC, u.full_name');
layout_header('Staff Management', 'staff', 'Individual accounts for everyone who uses the system', '<a class="btn btn-light" href="staff_activity.php"><i class="fa-solid fa-clock-rotate-left"></i> Activities</a>' . (can('add_staff') ? '<a class="btn btn-primary" href="staff_form.php"><i class="fa-solid fa-user-plus"></i> Add staff</a>' : ''));
?>
<div class="card">
  <form class="filters" data-auto-submit><input class="form-control" type="search" name="q" value="<?= e($s) ?>" placeholder="Search name, email or phone" aria-label="Search staff"><select class="form-select" name="status" aria-label="Status"><?= options(['active' => 'Active', 'inactive' => 'Not active', 'requests' => 'Needs attention'], get_str('status'), 'Any status') ?></select><button class="btn btn-light">Search</button></form>
  <div class="table-responsive"><table class="table"><thead><tr><th>Staff member</th><th>Contact</th><th>Position</th><th>Permissions</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead><tbody>
  <?php foreach ($p['rows'] as $u): $uid = (int) $u['id']; $other = !$u['is_admin'] && $uid !== (int) current_user()['id']; ?>
  <tr><td><div class="med-cell"><?= user_avatar($u) ?><div><strong><?= e($u['full_name']) ?></strong><small><?= e($u['username']) ?></small></div></div></td><td><?= e($u['email']) ?><small><?= e($u['phone']) ?></small></td><td><?= e($u['position'] ?: '—') ?></td>
    <td><?php if ($u['is_admin']): ?>Full access<?php elseif ($other && can('manage_permissions')): ?><a href="roles.php?user=<?= $uid ?>"><?= (int) $u['perms'] ?> of <?= count(permission_keys()) ?></a><?php else: echo (int) $u['perms'], ' of ', count(permission_keys()); endif ?></td>
    <td><?= $u['status'] === 'active' ? badge('Active', 'green') : ($u['pending_approval'] ? badge('Awaiting approval', 'orange', 'fa-clock') : badge('Not active', 'gray')) ?><?= $u['password_reset_requested_at'] ? ' ' . badge('Password reset requested', 'orange', 'fa-key') : '' ?></td><td><?= e($u['last_login_at'] ? fdatetime($u['last_login_at']) : 'Never') ?></td>
    <td class="row-actions"><a class="btn-row" href="staff_activity.php?user=<?= $uid ?>" title="Activities" aria-label="Activities of <?= e($u['full_name']) ?>"><i class="fa-solid fa-clock-rotate-left"></i></a><?php
      if ($other && can('edit_staff')) { echo '<a class="btn-row" href="staff_form.php?id=' . $uid . '" title="Edit" aria-label="Edit ' . e($u['full_name']) . '"><i class="fa-solid fa-pen"></i></a>'; }
      if ($other && is_admin()) {
          echo modal_button('resetModal', 'Reset password', 'fa-key', ['id' => $uid, 'who' => $u['full_name']], 'btn-row', '', true);
          echo $u['status'] === 'active' ? action_button('status', $uid, 'Deactivate', 'fa-user-slash', "Deactivate {$u['full_name']}? They will be signed out at once.", 'btn-row') : action_button('status', $uid, 'Activate', 'fa-user-check', "Activate {$u['full_name']}" . ($u['position'] !== '' ? " as {$u['position']}" : '') . '?', 'btn-row');
          echo action_button('delete', $uid, 'Delete', 'fa-trash', "Delete the account of {$u['full_name']}? Their past sales and records are kept.");
      } ?></td></tr>
  <?php endforeach ?>
  <?= $p['rows'] ? '' : empty_row(7, 'No staff match these filters.') ?></tbody></table></div>
  <?php pager($p) ?>
</div>
<?php
if (is_admin()) {
    form_modal('resetModal', 'Reset password', 'reset', '<input type="hidden" name="who"><div class="col-12">Set a new password for <strong data-text="who"></strong>.</div>'
        . field('password', 'New Password', 'required minlength="6" maxlength="72" autocomplete="new-password"', 'password', '', 'col-12') . field('password_confirm', 'Confirm Password', 'required minlength="6" maxlength="72" autocomplete="new-password"', 'password', '', 'col-12'), 'Reset password');
}
layout_footer();
