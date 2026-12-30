<?php
declare(strict_types=1);

/** Brings a database created by an earlier version up to date. Each step runs once. */
const SCHEMA_VERSION = 4;

/** The short texts of version 3. Pages that still have them receive the full content. */
const SHORT_PAGES = [
    'home' => "Welcome to our pharmacy. Browse the medicines we stock, see their prices and check what is available today.",
    'services' => "Medicines: tablets, capsules, syrups, injections, vitamins and medical equipment.\n\nLaboratory: tests are registered, checked by our staff and given to you as a printed report.",
    'about' => "We are a pharmacy with its own laboratory. Our staff follow the stock and expiration date of every medicine, so what you buy is safe to use.",
    'contact' => "Visit us at the pharmacy, or use the contact details shown on this website.",
];

function upgrade_schema(): void
{
    if ((int) setting('schema_version') >= SCHEMA_VERSION) {
        return;
    }
    // 2: pictures for medicines
    if (!val("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='medicines' AND column_name='image'")) {
        db()->exec('ALTER TABLE medicines ADD COLUMN image VARCHAR(60) NULL AFTER description');
    }
    // 3: registration details for users, and the public website
    $columns = [
        'first_name' => "VARCHAR(50) NOT NULL DEFAULT '' AFTER id",
        'last_name' => "VARCHAR(110) NOT NULL DEFAULT '' AFTER first_name",
        'sex' => "ENUM('Male','Female') NULL AFTER full_name",
        'picture' => 'VARCHAR(60) NULL AFTER phone',
        'pending_approval' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER status',
        'password_reset_requested_at' => 'DATETIME NULL AFTER pending_approval',
    ];
    foreach ($columns as $name => $definition) {
        if (!val("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='users' AND column_name=?", [$name])) {
            db()->exec("ALTER TABLE users ADD COLUMN $name $definition");
        }
    }
    db()->exec("UPDATE users SET first_name=LEFT(SUBSTRING_INDEX(full_name,' ',1),50), last_name=LEFT(TRIM(SUBSTRING(full_name, CHAR_LENGTH(SUBSTRING_INDEX(full_name,' ',1))+1)),110) WHERE first_name=''");
    db()->exec("CREATE TABLE IF NOT EXISTS site_pages (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(80) NOT NULL UNIQUE,
        title VARCHAR(80) NOT NULL,
        body TEXT NOT NULL,
        show_medicines TINYINT(1) NOT NULL DEFAULT 0,
        is_published TINYINT(1) NOT NULL DEFAULT 1,
        sort_order INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pages = require __DIR__ . '/default_pages.php';
    foreach ($pages as $i => $page) {
        q('INSERT IGNORE INTO site_pages (slug, title, body, show_medicines, sort_order) VALUES (?,?,?,?,?)', [...$page, $i + 1]);
    }
    // 4: full website content; a page somebody has edited is left alone
    foreach ($pages as [$slug, , $body]) {
        q('UPDATE site_pages SET body=? WHERE slug=? AND body=?', [$body, $slug, SHORT_PAGES[$slug]]);
    }
    save_setting('schema_version', (string) SCHEMA_VERSION);
}
