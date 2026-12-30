<?php
require __DIR__ . '/includes/bootstrap.php';
require_permission('view_suppliers', 'manage_suppliers');

if (is_post()) {
    demand('manage_suppliers');
    run_actions([
        'save' => function () {
            $id = in_id('id');
            $data = [in_text('name', 'Supplier Name', 120, true), in_text('company', 'Company Name', 120), in_phone('phone', 'Phone Number'), in_email('email', 'Email'), in_text('address', 'Address', 255)];
            if ($id) {
                q('UPDATE suppliers SET name=?, company=?, phone=?, email=?, address=? WHERE id=? AND deleted_at IS NULL', [...$data, $id]);
            } else {
                q('INSERT INTO suppliers (name, company, phone, email, address) VALUES (?,?,?,?,?)', $data);
            }
            log_activity('Suppliers', $id ? 'Edited supplier' : 'Added supplier', $data[0]);
            return "{$data[0]} was saved.";
        },
        'delete' => function () {
            $s = row('SELECT * FROM suppliers WHERE id=? AND deleted_at IS NULL', [in_id('id')]) ?? throw new UserError('That supplier no longer exists.');
            // Hidden rather than erased, so purchase history keeps the supplier's name.
            q('UPDATE suppliers SET deleted_at=NOW() WHERE id=?', [$s['id']]);
            q('UPDATE medicines SET supplier_id=NULL WHERE supplier_id=?', [$s['id']]);
            log_activity('Suppliers', 'Deleted supplier', $s['name']);
            return "{$s['name']} was deleted.";
        },
    ]);
}

$manage = can('manage_suppliers');
$where = [['s.deleted_at IS NULL']];
if (($s = get_str('q')) !== '') {
    $where[] = ['s.name LIKE ? OR s.company LIKE ? OR s.phone LIKE ? OR s.email LIKE ?', like($s), like($s), like($s), like($s)];
}
$p = paged("s.*, (SELECT COUNT(*) FROM medicines m WHERE m.deleted_at IS NULL AND (m.supplier_id=s.id OR EXISTS (SELECT 1 FROM stock_movements v WHERE v.medicine_id=m.id AND v.supplier_id=s.id))) AS medicines,
    (SELECT COALESCE(SUM(v.quantity_change*v.unit_cost),0) FROM stock_movements v WHERE v.supplier_id=s.id AND v.type='in') AS purchased", 'suppliers s', $where, 's.name');
layout_header('Suppliers', 'suppliers', 'Who you buy from, what they supply and what you have bought', $manage ? modal_button('supplierModal', 'Add supplier', 'fa-plus') : '');
?>
<div class="card">
  <form class="filters"><input class="form-control" type="search" name="q" value="<?= e($s) ?>" placeholder="Search name, company or phone" aria-label="Search suppliers"><button class="btn btn-light">Search</button></form>
  <div class="table-responsive"><table class="table"><thead><tr><th>Supplier</th><th>Contact</th><th>Address</th><th class="num">Medicines</th><th class="num">Total purchased</th><th></th></tr></thead><tbody>
  <?php foreach ($p['rows'] as $r): ?>
  <tr><td><a href="supplier_view.php?id=<?= (int) $r['id'] ?>"><strong><?= e($r['name']) ?></strong></a><small><?= e($r['company']) ?></small></td><td><?= e($r['phone'] ?: '—') ?><small><?= e($r['email']) ?></small></td><td><?= e($r['address'] ?: '—') ?></td>
    <td class="num"><?= (int) $r['medicines'] ?></td><td class="num"><?= e(money($r['purchased'])) ?></td>
    <td class="row-actions"><a class="btn-row" href="supplier_view.php?id=<?= (int) $r['id'] ?>" title="View" aria-label="View <?= e($r['name']) ?>"><i class="fa-solid fa-eye"></i></a><?php if ($manage) {
        echo modal_button('supplierModal', 'Edit', 'fa-pen', array_intersect_key($r, array_flip(['id', 'name', 'company', 'phone', 'email', 'address'])), 'btn-row', 'Edit supplier', true), action_button('delete', (int) $r['id'], 'Delete', 'fa-trash', "Delete the supplier {$r['name']}? Past purchases stay in the stock history.");
    } ?></td></tr>
  <?php endforeach ?>
  <?= $p['rows'] ? '' : empty_row(6, $s !== '' ? 'No suppliers match that search.' : 'No suppliers yet.') ?></tbody></table></div>
  <?php pager($p) ?>
</div>
<?php
if ($manage) {
    form_modal('supplierModal', 'Add supplier', 'save', field('name', 'Supplier Name', 'required maxlength="120"') . field('company', 'Company Name', 'maxlength="120"')
        . field('phone', 'Phone Number', 'maxlength="30"', 'tel') . field('email', 'Email', 'maxlength="190"', 'email') . field('address', 'Address', 'maxlength="255"', 'text', '', 'col-12'));
}
layout_footer();
