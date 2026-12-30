<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/staff.php';

$id = get_int('id');
require_permission($id ? 'edit_staff' : 'add_staff');
$u = [];
if ($id) {
    try {
        $u = editable_staff($id);
    } catch (UserError $ex) {
        flash('danger', $ex->getMessage());
        redirect('staff.php');
    }
}

if (is_post()) {
    run_actions(['save' => function () use ($id, $u) {
        $data = user_details($id) + ['position' => in_text('position', 'User Type', 80, true)];
        if (is_admin()) {
            $data['status'] = in_choice('status', 'User Status', ['active', 'inactive']);
            if ($data['status'] === 'active') {
                $data['pending_approval'] = 0;
            }
        }
        if (!$id) {
            $data['password_hash'] = check_new_password((string) ($_POST['password'] ?? ''), (string) ($_POST['password_confirm'] ?? ''));
        }
        $picture = store_picture('picture', 'users');
        if ($picture || isset($_POST['remove_picture'])) {
            $data['picture'] = $picture;
        }
        try {
            $result = transaction(function () use ($id, $data) {
                if ($id) {
                    q('UPDATE users SET ' . implode('=?, ', array_keys($data)) . '=? WHERE id=?', [...array_values($data), $id]);
                    if (($data['status'] ?? '') === 'inactive') {
                        q('DELETE FROM remember_tokens WHERE user_id=?', [$id]);
                    }
                    $user = $id;
                } else {
                    $user = insert_user($data);
                }
                log_activity('Staff', $id ? 'Edited staff' : 'Added staff', $data['full_name']);
                if (can('manage_permissions')) {
                    save_permissions($user);
                }
                return ["{$data['full_name']} was " . ($id ? 'updated.' : 'added and can now sign in.'), can('view_staff') ? 'staff.php' : 'staff_form.php'];
            });
        } catch (Throwable $ex) {
            delete_picture($picture, 'users'); // Nothing was saved, so the new file has no owner.
            throw $ex;
        }
        if ($id && array_key_exists('picture', $data)) {
            delete_picture($u['picture'], 'users');
        }
        return $result;
    }]);
}

$v = fn(string $k, string $d = '') => old($k, $u[$k] ?? $d);
$selected = old_input()['permissions'] ?? ($id ? array_column(rows('SELECT permission_key FROM user_permissions WHERE user_id=?', [$id]), 'permission_key') : []);
layout_header($id ? 'Edit staff' : 'Add staff', 'staff', $id ? $u['full_name'] : 'Create a personal login and choose exactly what it can do', can('view_staff') ? '<a class="btn btn-light" href="staff.php"><i class="fa-solid fa-arrow-left"></i> All staff</a>' : '');
?>
<form class="card card-pad" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="save">
  <h2 class="form-section">Account</h2>
  <?= user_picture_field($u['picture'] ?? null) ?>
  <div class="row g-3">
    <?= field('auto_id', 'ID', 'readonly tabindex="-1"', 'text', (string) ($id ?: val('SELECT COALESCE(MAX(id),0)+1 FROM users')), 'col-md-6', 'Given automatically') ?>
    <?= user_fields($v) ?>
    <?= field('position', 'User Type', 'required maxlength="80" placeholder="For example, Pharmacist"', 'text', $v('position')) ?>
    <?= is_admin() ? select_field('status', 'User Status', ['active' => 'Active', 'inactive' => 'Not active'], $v('status', 'active')) : '' ?>
    <?php if (!$id): ?><?= field('password', 'Password', 'required minlength="6" maxlength="72" autocomplete="new-password"', 'password', '', 'col-md-6', 'At least 6 characters, with letters') ?><?= field('password_confirm', 'Confirm Password', 'required minlength="6" maxlength="72" autocomplete="new-password"', 'password') ?><?php endif ?>
  </div>
  <?php if (can('manage_permissions')): ?>
  <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mt-4 mb-3"><h2 class="form-section m-0">Assigned permissions</h2><div><?= role_template_select() ?></div></div>
  <?= permission_grid((array) $selected, grantable_permissions()) ?>
  <?php elseif (!$id): ?><p class="text-secondary mt-4 mb-0">This account starts with no permissions. An administrator can assign them.</p><?php endif ?>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary"><?= $id ? 'Save changes' : 'Add staff' ?></button><button type="reset" class="btn btn-light">Reset</button><a class="btn btn-light" href="<?= can('view_staff') ? 'staff.php' : home_url() ?>">Cancel</a></div>
</form>
<?php layout_footer();
