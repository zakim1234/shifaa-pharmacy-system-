<?php
declare(strict_types=1);

const DEFAULT_CATEGORIES = [
    ['Tablets', 1], ['Capsules', 1], ['Syrups', 1], ['Injections', 1],
    ['Antibiotics', 1], ['Vitamins', 1], ['Medical Equipment', 0], ['Other', 1],
];

const DEFAULT_ROLES = [
    'Pharmacist' => ['Manages medicines and stock, and serves customers', ['view_dashboard', 'view_medicines', 'add_medicines', 'edit_medicines', 'manage_categories', 'view_stock', 'add_stock', 'update_stock', 'view_stock_history', 'view_suppliers', 'access_pos', 'create_sales', 'view_sales_history', 'print_receipts']],
    'Cashier' => ['Sells at the counter only', ['access_pos', 'create_sales', 'print_receipts']],
    'Laboratory Technician' => ['Registers patients, runs tests and enters results', ['view_patients', 'register_patients', 'add_lab_tests', 'enter_lab_results', 'print_lab_reports']],
    'Stock Keeper' => ['Receives and counts stock', ['view_medicines', 'add_medicines', 'view_stock', 'add_stock', 'update_stock', 'view_stock_history', 'view_suppliers']],
];

/**
 * Creates the database, tables, default lists and the admin account. Safe to re-run after a partial failure.
 * $admin holds full_name, email and password_hash, chosen by whoever runs the setup.
 */
function install_system(array $admin): void
{
    $name = $GLOBALS['config']['db_name'];
    if (!preg_match('/^\w+$/', $name)) {
        throw new RuntimeException('Database name may only contain letters, numbers and underscores.');
    }
    db_connect(false)->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $sql = preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/../database/schema.sql'));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        db()->exec($statement);
    }

    transaction(function () use ($admin): void {
        foreach (DEFAULT_CATEGORIES as [$category, $expiry]) {
            q('INSERT IGNORE INTO categories (name, requires_expiry) VALUES (?,?)', [$category, $expiry]);
        }
        foreach (DEFAULT_ROLES as $role => [$description, $perms]) {
            q('INSERT IGNORE INTO roles (name, description) VALUES (?,?)', [$role, $description]);
            $id = val('SELECT id FROM roles WHERE name=?', [$role]);
            foreach ($perms as $perm) {
                q('INSERT IGNORE INTO role_permissions (role_id, permission_key) VALUES (?,?)', [$id, $perm]);
            }
        }
        if (!val('SELECT 1 FROM users WHERE is_admin=1 LIMIT 1')) {
            q('INSERT INTO users (full_name, email, username, password_hash, position, is_admin) VALUES (?,?,?,?,?,1)',
                [$admin['full_name'], $admin['email'], 'admin', $admin['password_hash'], 'Administrator']);
        }
        foreach (DEFAULT_SETTINGS as $key => $value) {
            q('INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?,?)', [$key, $value]);
        }
        q("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('installed_at', NOW())");
    });
}
