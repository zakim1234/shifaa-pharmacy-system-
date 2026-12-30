<?php
/** Website Pages: insert, update and delete the pages visitors see. */
require __DIR__ . '/includes/bootstrap.php';
require_permission('@admin');

if (is_post()) {
    run_actions([
        'save' => function () {
            $id = in_id('id');
            $old = $id ? (row('SELECT * FROM site_pages WHERE id=?', [$id]) ?? throw new UserError('That page no longer exists.')) : null;
            $data = [in_text('title', 'Title', 80, true), in_text('body', 'Content', 10000, true), in_int('sort_order', 'Menu position', 0, 999), isset($_POST['show_medicines']) ? 1 : 0, isset($_POST['is_published']) ? 1 : 0];
            if ($old && $old['slug'] === 'home' && !$data[4]) {
                throw new UserError('The home page must stay published.');
            }
            if ($id) {
                q('UPDATE site_pages SET title=?, body=?, sort_order=?, show_medicines=?, is_published=? WHERE id=?', [...$data, $id]);
            } else {
                // The address is made from the title once, so links keep working when the title changes.
                $slug = trim(preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($data[0])), '-') ?: 'page-' . bin2hex(random_bytes(3));
                if (val('SELECT 1 FROM site_pages WHERE slug=?', [$slug])) {
                    throw new UserError('Another page already uses that title.');
                }
                q('INSERT INTO site_pages (title, body, sort_order, show_medicines, is_published, slug) VALUES (?,?,?,?,?,?)', [...$data, $slug]);
            }
            log_activity('Website', $id ? 'Edited page' : 'Added page', $data[0]);
            return "{$data[0]} was saved.";
        },
        'delete' => function () {
            $page = row('SELECT * FROM site_pages WHERE id=?', [in_id('id')]) ?? throw new UserError('That page no longer exists.');
            if ($page['slug'] === 'home') {
                throw new UserError('The home page cannot be deleted. You can edit it.');
            }
            q('DELETE FROM site_pages WHERE id=?', [$page['id']]);
            log_activity('Website', 'Deleted page', $page['title']);
            return "{$page['title']} was deleted.";
        },
    ]);
}

$list = rows('SELECT * FROM site_pages ORDER BY sort_order, id');
layout_header('Website Pages', 'pages', 'The pages and menu that public visitors see', '<a class="btn btn-light" href="index.php"><i class="fa-solid fa-eye"></i> View website</a>' . modal_button('pageModal', 'Add page', 'fa-plus', ['is_published' => 1, 'sort_order' => count($list) + 1]));
?>
<div class="card"><div class="table-responsive"><table class="table">
  <thead><tr><th>Page</th><th>Content</th><th class="num">Menu position</th><th>Medicines list</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r): ?>
  <tr><td><strong><?= e($r['title']) ?></strong><small>index.php?view=<?= e($r['slug']) ?></small></td><td><?= e(mb_strimwidth($r['body'], 0, 90, '…')) ?></td><td class="num"><?= (int) $r['sort_order'] ?></td><td><?= $r['show_medicines'] ? 'Shown' : '—' ?></td><td><?= $r['is_published'] ? badge('Published', 'green') : badge('Hidden', 'gray') ?></td>
    <td class="row-actions"><?= modal_button('pageModal', 'Edit', 'fa-pen', array_diff_key($r, ['slug' => 1]), 'btn-row', 'Edit page', true) ?><?= $r['slug'] === 'home' ? '' : action_button('delete', (int) $r['id'], 'Delete', 'fa-trash', "Delete the page {$r['title']}?") ?></td></tr>
  <?php endforeach ?></tbody></table></div></div>
<?php
form_modal('pageModal', 'Add page', 'save', field('title', 'Title', 'required maxlength="80"', 'text', '', 'col-md-8') . field('sort_order', 'Menu position', 'required min="0" max="999"', 'number', '', 'col-md-4')
    . field('body', 'Content', 'required maxlength="10000"', 'textarea', '', 'col-12', 'Start a line with: ## for a heading, - for a card (- Title: text), 1. for a step (1. Title: text), ? for a question with its answer on the next line, ! for a red banner.')
    . '<div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="show_medicines" value="1"><span>Show the medicines list on this page</span></label>'
    . '<label class="form-check"><input class="form-check-input" type="checkbox" name="is_published" value="1"><span>Published</span></label></div>', 'Save page', 'modal-lg');
layout_footer();
