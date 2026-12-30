<?php
declare(strict_types=1);

/** The full permission catalogue. Keys are what the backend checks. */
const PERMISSIONS = [
    'Medicine Management' => [
        'view_medicines' => 'View Medicines',
        'add_medicines' => 'Add Medicines',
        'edit_medicines' => 'Edit Medicines',
        'delete_medicines' => 'Delete Medicines',
        'manage_categories' => 'Manage Categories',
    ],
    'Stock Management' => [
        'view_stock' => 'View Stock',
        'add_stock' => 'Add Stock',
        'update_stock' => 'Update Stock',
        'view_stock_history' => 'View Stock History',
    ],
    'Suppliers' => [
        'view_suppliers' => 'View Suppliers',
        'manage_suppliers' => 'Manage Suppliers',
    ],
    'Laboratory' => [
        'view_patients' => 'View Patients',
        'register_patients' => 'Register Patients',
        'add_lab_tests' => 'Add Laboratory Tests',
        'enter_lab_results' => 'Enter Laboratory Results',
        'edit_lab_results' => 'Edit Laboratory Results',
        'print_lab_reports' => 'Print Laboratory Reports',
    ],
    'Sales' => [
        'access_pos' => 'Access POS',
        'create_sales' => 'Create Sales',
        'view_sales_history' => 'View Sales History',
        'print_receipts' => 'Print Receipts',
        'view_revenue_reports' => 'View Revenue Reports',
    ],
    'Staff' => [
        'view_staff' => 'View Staff',
        'add_staff' => 'Add Staff',
        'edit_staff' => 'Edit Staff',
        'manage_permissions' => 'Manage Permissions',
    ],
    'Reports' => [
        'view_dashboard' => 'View Dashboard',
        'view_financial_reports' => 'View Financial Reports',
        'export_reports' => 'Export Reports',
    ],
];

/** Sidebar order. Each page lists the permissions of which any one opens it. */
const NAV = [
    'dashboard' => ['Dashboard', 'dashboard.php', 'fa-gauge-high', ['view_dashboard']],
    'medicines' => ['Medicine Management', 'medicines.php', 'fa-pills', ['view_medicines', 'add_medicines']],
    'categories' => ['Medicine Categories', 'categories.php', 'fa-layer-group', ['view_medicines', 'manage_categories']],
    'suppliers' => ['Suppliers', 'suppliers.php', 'fa-truck-medical', ['view_suppliers', 'manage_suppliers']],
    'stock' => ['Stock Management', 'stock.php', 'fa-boxes-stacked', ['view_stock', 'add_stock', 'view_stock_history']],
    'pos' => ['Sales & POS', 'pos.php', 'fa-cash-register', ['access_pos']],
    'sales' => ['Sales History', 'sales.php', 'fa-receipt', ['view_sales_history']],
    'laboratory' => ['Laboratory Management', 'laboratory.php', 'fa-flask-vial', ['view_patients', 'add_lab_tests']],
    'patients' => ['Patient Registration', 'patients.php', 'fa-hospital-user', ['view_patients', 'register_patients']],
    'lab_results' => ['Laboratory Test Results', 'lab_results.php', 'fa-microscope', ['enter_lab_results', 'edit_lab_results', 'print_lab_reports']],
    'staff' => ['Staff Management', 'staff.php', 'fa-users', ['view_staff', 'add_staff']],
    'roles' => ['Roles & Permissions', 'roles.php', 'fa-user-shield', ['manage_permissions']],
    'reports' => ['Reports & Analytics', 'reports.php', 'fa-chart-line', ['view_revenue_reports', 'view_financial_reports', 'view_stock', 'view_patients', 'view_staff']],
    'notifications' => ['Notifications', 'notifications.php', 'fa-bell', []],
    'pages' => ['Website Pages', 'pages.php', 'fa-globe', ['@admin']],
    'settings' => ['Settings', 'settings.php', 'fa-gear', ['@admin']],
];

function permission_keys(): array
{
    return array_merge(...array_map('array_keys', array_values(PERMISSIONS)));
}

function permission_label(string $key): string
{
    foreach (PERMISSIONS as $group) {
        if (isset($group[$key])) {
            return $group[$key];
        }
    }
    return $key;
}
