<?php
require __DIR__ . '/includes/bootstrap.php';
require_permission('@admin');

if (is_post()) {
    run_actions(['save' => function () {
        $new = ['pharmacy_name' => in_text('pharmacy_name', 'Pharmacy Name', 80, true), 'slogan' => in_text('slogan', 'Slogan', 120), 'phone' => in_text('phone', 'Phone Number', 60), 'email' => in_email('email', 'Email'), 'address' => in_text('address', 'Address', 255),
            'currency' => in_text('currency', 'Currency', 8, true), 'timezone' => in_choice('timezone', 'Time Zone', DateTimeZone::listIdentifiers()), 'near_expiry_days' => (string) in_int('near_expiry_days', 'Expiration warning', 1, 730), 'receipt_footer' => in_text('receipt_footer', 'Receipt message', 200)];
        foreach ($new as $k => $v) {
            save_setting($k, $v);
        }
        log_activity('Settings', 'Changed settings');
        return 'Settings were saved.';
    }]);
}
$v = fn(string $k) => old($k, setting($k));
$zones = DateTimeZone::listIdentifiers();
layout_header('Settings', 'settings', 'Details shown on receipts and reports, and system preferences');
?>
<form class="card card-pad" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save">
  <h2 class="form-section">Pharmacy</h2>
  <div class="row g-3"><?= field('pharmacy_name', 'Pharmacy Name', 'required maxlength="80"', 'text', $v('pharmacy_name')) ?><?= field('slogan', 'Slogan', 'maxlength="120"', 'text', $v('slogan')) ?><?= field('phone', 'Phone Number', 'maxlength="60"', 'tel', $v('phone')) ?><?= field('email', 'Email', 'maxlength="190"', 'email', $v('email')) ?><?= field('address', 'Address', 'maxlength="255"', 'text', $v('address'), 'col-12') ?><?= field('receipt_footer', 'Receipt message', 'maxlength="200"', 'text', $v('receipt_footer'), 'col-12') ?></div>
  <h2 class="form-section">Preferences</h2>
  <div class="row g-3"><?= field('currency', 'Currency symbol', 'required maxlength="8"', 'text', $v('currency'), 'col-md-4', 'For example $, KSh or SOS') ?><?= select_field('timezone', 'Time Zone', array_combine($zones, $zones), $v('timezone'), '', '', 'col-md-4') ?><?= field('near_expiry_days', 'Warn before expiration (days)', 'required min="1" max="730"', 'number', $v('near_expiry_days'), 'col-md-4') ?></div>
  <div class="mt-4"><button class="btn btn-primary">Save settings</button></div>
</form>
<?php layout_footer();
