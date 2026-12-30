<?php
require __DIR__ . '/includes/bootstrap.php';
require_permission('view_medicines', 'manage_categories');

if (is_post()) {
    demand('manage_categories');
    run_actions([
        'save' => function () {
            $id = in_id('id');
            $data = [in_text('name', 'Category Name', 80, true), in_text('description', 'Description', 255), isset($_POST['requires_expiry']) ? 1 : 0];
            if ($id) {
                q('UPDATE categories SET name=?, description=?, requires_expiry=? WHERE id=?', [...$data, $id]);
            } else {
                q('INSERT INTO categories (name, description, requires_expiry) VALUES (?,?,?)', $data);
            }
            log_activity('Medicines', $id ? 'Edited category' : 'Added category', $data[0]);
            return "{$data[0]} was saved.";
        },
        'delete' => function () {
            $c = row('SELECT * FROM categories WHERE id=?', [in_id('id')]) ?? throw new UserError('That category no longer exists.');
            $used = (int) val('SELECT COUNT(*) FROM medicines WHERE category_id=? AND deleted_at IS NULL', [$c['id']]);
            if ($used) {
                throw new UserError("{$c['name']} has $used medicine(s). Move them to another category first.");
            }
            q('DELETE FROM categories WHERE id=?', [$c['id']]);
            log_activity('Medicines', 'Deleted category', $c['name']);
            return "{$c['name']} was deleted.";
        },
    ]);
}

$manage = can('manage_categories');
$list = rows('SELECT c.*, (SELECT COUNT(*) FROM medicines m WHERE m.category_id=c.id AND m.deleted_at IS NULL) AS medicines FROM categories c ORDER BY c.name');
layout_header('Medicine Categories', 'categories', 'Groups used to organise and filter medicines',
    $manage ? modal_button('categoryModal', 'Add category', 'fa-plus', ['requires_expiry' => 1]) : '');
?>
<div class="card"><div class="table-responsive"><table class="table">
  <thead><tr><th>Category</th><th>Description</th><th>Expiration date</th><th class="num">Medicines</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $c): ?>
  <tr><td><strong><?= e($c['name']) ?></strong></td><td><?= e($c['description'] ?: '—') ?></td><td><?= $c['requires_expiry'] ? 'Required' : 'Optional' ?></td>
    <td class="num"><?php if (can('view_medicines')): ?><a href="medicines.php?category=<?= (int) $c['id'] ?>"><?= (int) $c['medicines'] ?></a><?php else: echo (int) $c['medicines']; endif ?></td>
    <td class="row-actions"><?php if ($manage) {
        echo modal_button('categoryModal', 'Edit', 'fa-pen', $c, 'btn-row', 'Edit category', true), action_button('delete', (int) $c['id'], 'Delete', 'fa-trash', "Delete the category {$c['name']}?");
    } ?></td></tr>
  <?php endforeach ?>
  <?= $list ? '' : empty_row(5, 'No categories yet.') ?></tbody></table></div></div>
<?php
if ($manage) {
    form_modal('categoryModal', 'Add category', 'save',
        field('name', 'Category Name', 'required maxlength="80"', 'text', '', 'col-12') . field('description', 'Description', 'maxlength="255"', 'text', '', 'col-12')
        . '<div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="requires_expiry" value="1"><span>Every batch needs an expiration date</span></label></div>');
}
layout_footer();
