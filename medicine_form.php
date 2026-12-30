<?php
require __DIR__ . '/includes/bootstrap.php';

$id = get_int('id');
require_permission($id ? 'edit_medicines' : 'add_medicines');
$m = $id ? row('SELECT * FROM medicines WHERE id=? AND deleted_at IS NULL', [$id]) : [];
if ($m === null) {
    flash('danger', 'That medicine no longer exists.');
    redirect('medicines.php');
}

if (is_post()) {
    run_actions(['save' => function () use ($id) {
        $category = in_id('category_id');
        $cat = $category ? row('SELECT * FROM categories WHERE id=?', [$category]) : null;
        if (!$cat) {
            throw new UserError('Choose a category.');
        }
        $data = [
            'name' => in_text('name', 'Medicine Name', 150, true),
            'category_id' => $category,
            'purchase_price' => from_cents(to_cents($_POST['purchase_price'] ?? '', 'Purchase Price')),
            'selling_price' => from_cents(to_cents($_POST['selling_price'] ?? '', 'Selling Price')),
            'min_stock' => in_int('min_stock', 'Minimum Stock Level'),
            'description' => in_text('description', 'Description', 2000),
        ];
        if ((float) $data['selling_price'] <= 0) {
            throw new UserError('Selling Price must be more than zero.');
        }
        $expiry = in_date('expiry_date', 'Expiration Date');
        if (!$id && $expiry && $expiry < date('Y-m-d')) {
            throw new UserError('That Expiration Date has already passed. Check the date on the pack.');
        }
        // Left out of the request when the field is locked.
        $quantity = isset($_POST['quantity']) || !$id ? in_int('quantity', 'Stock Quantity') : null;
        $old = $id ? val('SELECT image FROM medicines WHERE id=?', [$id]) : null;
        $picture = store_picture('picture');
        if ($picture || isset($_POST['remove_picture'])) {
            $data['image'] = $picture;
        }
        try {
            $result = transaction(function () use ($id, $data, $expiry, $quantity) {
                $list = can('view_medicines');
                if ($id) {
                    q('UPDATE medicines SET ' . implode('=?, ', array_keys($data)) . '=? WHERE id=?', [...array_values($data), $id]);
                    set_medicine_expiry($id, $expiry);
                    if ($quantity !== null && $quantity !== ($seen = in_int('quantity_seen', 'Stock Quantity'))) {
                        if (!can_set_quantity(medicine_expiry($id)['batches'])) {
                            throw new UserError('You cannot change the quantity of this medicine here.');
                        }
                        set_medicine_quantity($id, $quantity, $seen);
                    }
                    log_activity('Medicines', 'Edited medicine', "{$data['name']} (" . val('SELECT code FROM medicines WHERE id=?', [$id]) . ')');
                    return ["{$data['name']} was updated.", $list ? "medicine_view.php?id=$id" : home_url()];
                }
                $data['code'] = 'tmp-' . bin2hex(random_bytes(8)); // Replaced below, once the ID is known.
                $data['created_by'] = current_user()['id'];
                q('INSERT INTO medicines (' . implode(',', array_keys($data)) . ') VALUES (' . rtrim(str_repeat('?,', count($data)), ',') . ')', array_values($data));
                $new = (int) db()->lastInsertId();
                $data['code'] = sprintf('MED-%05d', $new);
                q('UPDATE medicines SET code=? WHERE id=?', [$data['code'], $new]);
                set_medicine_expiry($new, $expiry);
                set_medicine_quantity($new, $quantity, 0);
                log_activity('Medicines', 'Added medicine', "{$data['name']} ({$data['code']})");
                return ["{$data['name']} was added" . ($quantity ? " with $quantity in stock." : '. It can be sold once its stock is entered.'), $list ? 'medicines.php' : 'medicine_form.php'];
            });
        } catch (Throwable $ex) {
            delete_picture($picture); // Nothing was saved, so the new file has no owner.
            throw $ex;
        }
        if (array_key_exists('image', $data)) {
            delete_picture($old ?: null);
        }
        return $result;
    }]);
}

$expiry = $id ? medicine_expiry($id) : ['batches' => 0, 'date' => null];
$many = $expiry['batches'] > 1;
$stock = $id ? (int) val('SELECT COALESCE(SUM(quantity),0) FROM medicine_batches WHERE medicine_id=?', [$id]) : 0;
$locked = $id && !can_set_quantity($expiry['batches']);
$v = fn(string $k, string $default = '') => old($k, $m[$k] ?? $default);
layout_header($id ? 'Edit medicine' : 'Add medicine', 'medicines', $id ? 'Update its details, expiration date and stock' : 'Record the medicine and how many you have',
    can('view_medicines') ? '<a class="btn btn-light" href="medicines.php"><i class="fa-solid fa-arrow-left"></i> All medicines</a>' : '');
?>
<form class="card card-pad" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="save">
  <h2 class="form-section">Medicine</h2>
  <div class="picture-field">
    <div id="picturePreview"><?= medicine_picture($m['image'] ?? null, $id ? val('SELECT name FROM categories WHERE id=?', [$m['category_id']]) ?: null : null, 'large') ?></div>
    <div><label class="form-label" for="picture">Picture</label><input class="form-control" type="file" id="picture" name="picture" accept="image/jpeg,image/png,image/webp" data-picture="#picturePreview">
      <div class="form-text">A photo of the pack, shown at the till. JPG, PNG or WebP.</div>
      <?php if (!empty($m['image'])): ?><label class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_picture" value="1"><span>Remove this picture</span></label><?php endif ?></div>
  </div>
  <div class="row g-3">
    <?= field('name', 'Medicine Name', 'required maxlength="150" autofocus', 'text', $v('name')) ?>
    <?= select_field('category_id', 'Category', category_options(), $v('category_id'), 'Choose a category', 'required', 'col-md-3') ?>
    <?= field('expiry_date', 'Expiration Date', $many ? 'disabled' : '', 'date', old('expiry_date', $expiry['date']), 'col-md-3', $many ? "{$expiry['batches']} batches in stock, showing the earliest. Change them in Stock Management." : 'Optional only for medical equipment') ?>
    <?= field('description', 'Description', 'maxlength="2000"', 'textarea', $v('description'), 'col-12') ?>
  </div>
  <h2 class="form-section">Pricing and stock level</h2>
  <div class="row g-3">
    <?= field('purchase_price', 'Purchase Price (' . setting('currency') . ')', 'required min="0" step="0.01"', 'number', $v('purchase_price'), 'col-md-6 col-lg-3') ?>
    <?= field('selling_price', 'Selling Price (' . setting('currency') . ')', 'required min="0.01" step="0.01"', 'number', $v('selling_price'), 'col-md-6 col-lg-3') ?>
    <?php if (!$locked && $id): ?><input type="hidden" name="quantity_seen" value="<?= $stock ?>"><?php endif ?>
    <?= field('quantity', 'Stock Quantity', $locked ? 'disabled' : 'required min="0" step="1"', 'number', old('quantity', $id ? $stock : ''), 'col-md-6 col-lg-3', $many ? "Total of {$expiry['batches']} batches. Change it in Stock Management." : 'How many you have now') ?>
    <?= field('min_stock', 'Minimum Stock Level', 'required min="0" step="1"', 'number', $v('min_stock', '10'), 'col-md-6 col-lg-3', 'You are alerted at or below this quantity') ?>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary"><?= $id ? 'Save changes' : 'Add medicine' ?></button><a class="btn btn-light" href="<?= can('view_medicines') ? 'medicines.php' : home_url() ?>">Cancel</a></div>
</form>
<?php layout_footer();
