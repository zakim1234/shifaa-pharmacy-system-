<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/staff.php';
require_permission('manage_permissions');

if (is_post()) {
    run_actions([
        'permissions' => function () {
            $u = editable_staff(in_id('id'));
            transaction(fn() => save_permissions((int) $u['id']));
            return "Permissions for {$u['full_name']} were saved and apply immediately.";
        },
        'role' => function () {
            demand('@admin');
            $id = in_id('id');
            $name = in_text('name', 'Role Name', 80, true);
            $description = in_text('description', 'Description', 255);
            $perms = array_intersect(permission_keys(), is_array($_POST['permissions'] ?? null) ? $_POST['permissions'] : []);
            return transaction(function () use ($id, $name, $description, $perms) {
                if ($id) {
                    q('UPDATE roles SET name=?, description=? WHERE id=?', [$name, $description, $id]);
                    q('DELETE FROM role_permissions WHERE role_id=?', [$id]);
                } else {
                    q('INSERT INTO roles (name, description) VALUES (?,?)', [$name, $description]);
                    $id = (int) db()->lastInsertId();
                }
                foreach ($perms as $perm) {
                    q('INSERT INTO role_permissions (role_id, permission_key) VALUES (?,?)', [$id, $perm]);
                }
                log_activity('Staff', 'Saved role', $name);
                return ["The role $name was saved.", 'roles.php?tab=roles'];
            });
        },
        'delete_role' => function () {
            demand('@admin');
            $r = row('SELECT * FROM roles WHERE id=?', [in_id('id')]) ?? throw new UserError('That role no longer exists.');
            q('DELETE FROM roles WHERE id=?', [$r['id']]);
            log_activity('Staff', 'Deleted role', $r['name']);
            return "The role {$r['name']} was deleted. Staff keep the permissions they already have.";
        },
    ]);
}

$tab = is_admin() && get_str('tab') === 'roles' ? 'roles' : 'staff';
layout_header('Roles & Permissions', 'roles', 'Control exactly what each person can see and do', $tab === 'roles' ? '<a class="btn btn-primary" href="roles.php?tab=roles&amp;role=new"><i class="fa-solid fa-plus"></i> Add role</a>' : '');
if (is_admin()): ?>
<nav class="tabs" aria-label="Permission views"><a href="roles.php"<?= $tab === 'staff' ? ' class="active" aria-current="page"' : '' ?>>Staff permissions</a><a href="roles.php?tab=roles"<?= $tab === 'roles' ? ' class="active" aria-current="page"' : '' ?>>Role templates</a></nav>
<?php endif;

if ($tab === 'staff'):
    $staff = rows('SELECT u.*, (SELECT COUNT(*) FROM user_permissions p WHERE p.user_id=u.id) AS perms FROM users u WHERE u.deleted_at IS NULL AND u.is_admin=0 AND u.id<>? ORDER BY u.full_name', [current_user()['id']]);
    $pick = array_values(array_filter($staff, fn($u) => (int) $u['id'] === get_int('user')))[0] ?? $staff[0] ?? null;
    if (!$pick): ?>
<div class="card empty-state"><i class="fa-solid fa-user-shield"></i><h2>No staff accounts yet</h2><p>Add a staff member first, then choose their permissions here.</p><?php if (can('add_staff')): ?><a class="btn btn-primary" href="staff_form.php">Add staff</a><?php endif ?></div>
<?php else: ?>
<div class="roles-layout">
  <nav class="card staff-pick" aria-label="Staff"><?php foreach ($staff as $u): ?><a href="roles.php?user=<?= (int) $u['id'] ?>"<?= $u['id'] === $pick['id'] ? ' class="active" aria-current="true"' : '' ?>><span class="avatar"><?= e(mb_strtoupper(mb_substr($u['full_name'], 0, 1))) ?></span><span><strong><?= e($u['full_name']) ?></strong><small><?= e($u['position']) ?>, <?= (int) $u['perms'] ?> permissions</small></span></a><?php endforeach ?></nav>
  <form class="card" method="post" action="roles.php?user=<?= (int) $pick['id'] ?>"><?= csrf_field() ?><input type="hidden" name="action" value="permissions"><input type="hidden" name="id" value="<?= (int) $pick['id'] ?>">
    <div class="card-head"><h2><?= e($pick['full_name']) ?></h2><div><?= role_template_select() ?></div></div>
    <div class="card-pad"><?= permission_grid(array_column(rows('SELECT permission_key FROM user_permissions WHERE user_id=?', [$pick['id']]), 'permission_key'), grantable_permissions()) ?>
      <button class="btn btn-primary mt-4">Save permissions</button></div>
  </form>
</div>
<?php endif;
else:
    $roles = roles_with_permissions();
    $edit = get_str('role') === 'new' ? ['id' => '', 'name' => '', 'description' => '', 'permissions' => []] : (array_values(array_filter($roles, fn($r) => (int) $r['id'] === get_int('role')))[0] ?? null);
    if ($edit): ?>
<form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= e($edit['id']) ?>">
  <div class="card-head"><h2><?= $edit['id'] ? 'Edit role' : 'Add role' ?></h2></div><div class="card-pad"><div class="row g-3 mb-4"><?= field('name', 'Role Name', 'required maxlength="80"', 'text', old('name', $edit['name'])) ?><?= field('description', 'Description', 'maxlength="255"', 'text', old('description', $edit['description'])) ?></div>
  <?= permission_grid((array) (old_input()['permissions'] ?? $edit['permissions']), permission_keys()) ?><div class="mt-4 d-flex gap-2"><button class="btn btn-primary">Save role</button><a class="btn btn-light" href="roles.php?tab=roles">Cancel</a></div></div></form>
<?php endif ?>
<div class="card"><div class="card-head"><span class="text-secondary">A role is a starting point that fills the checkboxes for you. Editing one does not change staff who already have permissions.</span></div><div class="table-responsive"><table class="table"><thead><tr><th>Role</th><th>Permissions</th><th></th></tr></thead><tbody>
  <?php foreach ($roles as $r): ?><tr><td class="text-nowrap"><strong><?= e($r['name']) ?></strong></td><td><?= e($r['description']) ?><small><?= e(implode(', ', array_map('permission_label', $r['permissions']))) ?></small></td><td class="row-actions"><a class="btn-row" href="roles.php?tab=roles&amp;role=<?= (int) $r['id'] ?>" title="Edit" aria-label="Edit <?= e($r['name']) ?>"><i class="fa-solid fa-pen"></i></a><?= action_button('delete_role', (int) $r['id'], 'Delete', 'fa-trash', "Delete the role {$r['name']}? Staff keep their current permissions.") ?></td></tr><?php endforeach ?>
  <?= $roles ? '' : empty_row(3, 'No roles yet.') ?></tbody></table></div></div>
<?php endif;
layout_footer();
