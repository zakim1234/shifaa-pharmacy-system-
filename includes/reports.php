<?php
declare(strict_types=1);

/** key => [title, group, permissions, uses dates, default "from"] */
const REPORTS = [
    'daily' => ['Daily Sales', 'Sales', ['view_revenue_reports', 'view_financial_reports'], true, '-29 days'],
    'weekly' => ['Weekly Sales', 'Sales', ['view_revenue_reports', 'view_financial_reports'], true, '-11 weeks'],
    'monthly' => ['Monthly Sales', 'Sales', ['view_revenue_reports', 'view_financial_reports'], true, 'first day of january'],
    'annual' => ['Annual Sales', 'Sales', ['view_revenue_reports', 'view_financial_reports'], true, 'first day of january -4 years'],
    'inventory' => ['Medicine Inventory', 'Stock', ['view_stock'], false, ''],
    'low_stock' => ['Low Stock Medicines', 'Stock', ['view_stock'], false, ''],
    'expired' => ['Expired Medicines', 'Stock', ['view_stock'], false, ''],
    'laboratory' => ['Laboratory Report', 'Laboratory', ['view_patients'], true, '-29 days'],
    'patients' => ['Patient Registration Report', 'Laboratory', ['view_patients'], true, '-29 days'],
    'staff' => ['Staff Activity Report', 'Staff', ['view_staff'], true, '-6 days'],
];

/**
 * Builds one report used by the screen, CSV and PDF alike.
 * Columns are [label, format, width weight]; format is text, int, money, date or datetime.
 */
function build_report(string $key, string $from, string $to): array
{
    $range = [$from, $to];
    switch ($key) {
        case 'daily':
        case 'weekly':
        case 'monthly':
        case 'annual':
            $period = ['daily' => 'DATE(s.created_at)', 'weekly' => 'YEARWEEK(s.created_at, 3)', 'monthly' => "DATE_FORMAT(s.created_at, '%Y-%m')", 'annual' => 'YEAR(s.created_at)'][$key];
            $data = rows("SELECT $period AS period, MIN(DATE(s.created_at)) AS first_day, COUNT(*) AS sales, SUM(i.units) AS units, SUM(s.subtotal) AS gross, SUM(s.discount) AS discount, SUM(s.total) AS revenue, SUM(i.cost) AS cost
                FROM sales s JOIN (SELECT sale_id, SUM(quantity) AS units, SUM(quantity*cost_price) AS cost FROM sale_items GROUP BY sale_id) i ON i.sale_id=s.id
                WHERE s.created_at >= ? AND s.created_at < ? + INTERVAL 1 DAY GROUP BY period ORDER BY period DESC", $range);
            $columns = [['Period', 'text', 3], ['Sales', 'int', 1.3], ['Units', 'int', 1.3], ['Subtotal', 'money', 2], ['Discounts', 'money', 2], ['Revenue', 'money', 2]];
            $financial = can('view_financial_reports');
            if ($financial) {
                array_push($columns, ['Cost', 'money', 2], ['Profit', 'money', 2]);
            }
            $rows = array_map(function ($r) use ($key, $financial) {
                $t = strtotime($r['first_day']);
                $monday = date('N', $t) === '1' ? $t : strtotime('last monday', $t);
                $label = ['daily' => date('d M Y', $t), 'weekly' => 'Week of ' . date('d M Y', $monday), 'monthly' => date('F Y', $t), 'annual' => date('Y', $t)][$key];
                $line = [$label, $r['sales'], $r['units'], $r['gross'], $r['discount'], $r['revenue']];
                return $financial ? [...$line, $r['cost'], $r['revenue'] - $r['cost']] : $line;
            }, $data);
            $sum = fn(string $c) => array_sum(array_column($data, $c));
            $summary = ['Revenue' => money($sum('revenue')), 'Sales' => number_format($sum('sales')), 'Units sold' => number_format($sum('units')), 'Discounts' => money($sum('discount'))];
            if ($financial) {
                $summary['Profit'] = money($sum('revenue') - $sum('cost'));
            }
            break;

        case 'inventory':
        case 'low_stock':
            $data = rows('SELECT m.*, c.name AS category, ' . STOCK_COLS . ', COALESCE((SELECT SUM(b.quantity*b.purchase_price) FROM medicine_batches b WHERE b.medicine_id=m.id),0) AS value FROM medicines m LEFT JOIN categories c ON c.id=m.category_id ' . STOCK_JOIN
                . ' WHERE m.deleted_at IS NULL' . ($key === 'low_stock' ? ' AND COALESCE(st.sellable_qty,0) <= m.min_stock ORDER BY COALESCE(st.sellable_qty,0), m.name' : ' ORDER BY m.name'));
            $columns = [['Medicine', 'text', 4], ['Code', 'text', 2], ['Category', 'text', 2.2], ['Sellable', 'int', 1.4], ['Expired', 'int', 1.4], ['Minimum', 'int', 1.4], ['Price', 'money', 1.6], ['Stock value', 'money', 2]];
            $rows = array_map(fn($r) => [$r['name'], $r['code'], $r['category'] ?? '', $r['sellable_qty'], $r['expired_qty'], $r['min_stock'], $r['selling_price'], $r['value']], $data);
            $summary = ['Medicines' => number_format(count($data)), 'Sellable units' => number_format(array_sum(array_column($data, 'sellable_qty'))), 'Stock value at cost' => money(array_sum(array_column($data, 'value')))];
            break;

        case 'expired':
            $data = rows('SELECT m.name, m.code, b.* FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id WHERE m.deleted_at IS NULL AND b.quantity>0 AND b.expiry_date < CURDATE() ORDER BY b.expiry_date');
            $columns = [['Medicine', 'text', 4], ['Code', 'text', 2], ['Batch', 'text', 2], ['Expired on', 'date', 2], ['Quantity', 'int', 1.4], ['Loss at cost', 'money', 2]];
            $rows = array_map(fn($r) => [$r['name'], $r['code'], $r['batch_number'], $r['expiry_date'], $r['quantity'], $r['quantity'] * $r['purchase_price']], $data);
            $summary = ['Expired batches' => number_format(count($data)), 'Units' => number_format(array_sum(array_column($data, 'quantity'))), 'Loss at cost' => money(array_sum(array_column($rows, 5)))];
            break;

        case 'laboratory':
            $data = rows('SELECT t.*, p.full_name, p.patient_code, u.full_name AS staff FROM lab_tests t JOIN patients p ON p.id=t.patient_id LEFT JOIN users u ON u.id=COALESCE(t.resulted_by, t.assigned_to) WHERE t.test_date BETWEEN ? AND ? ORDER BY t.test_date DESC, t.id DESC', $range);
            $columns = [['Date', 'date', 1.7], ['Test ID', 'text', 1.6], ['Patient', 'text', 3], ['Test', 'text', 3], ['Status', 'text', 1.6], ['Result', 'text', 2], ['Staff', 'text', 2.2]];
            $rows = array_map(fn($r) => [$r['test_date'], $r['test_code'], $r['full_name'], $r['test_name'], $r['status'], trim($r['result_value'] . ' ' . ($r['result_value'] !== '' ? $r['unit'] : '')), $r['staff'] ?? ''], $data);
            $count = array_count_values(array_column($data, 'status'));
            $summary = ['Tests' => number_format(count($data)), 'Positive' => number_format($count['Positive'] ?? 0), 'Negative' => number_format($count['Negative'] ?? 0), 'Pending' => number_format($count['Pending'] ?? 0), 'Completed' => number_format($count['Completed'] ?? 0)];
            break;

        case 'patients':
            $data = rows('SELECT p.*, (SELECT COUNT(*) FROM lab_tests t WHERE t.patient_id=p.id) AS tests FROM patients p WHERE p.registration_date BETWEEN ? AND ? ORDER BY p.registration_date DESC, p.id DESC', $range);
            $columns = [['Registered', 'date', 1.8], ['Patient ID', 'text', 1.7], ['Full name', 'text', 3], ['Gender', 'text', 1.3], ['Age', 'int', 0.9], ['Phone', 'text', 2], ['Referring doctor', 'text', 2.4], ['Tests', 'int', 1]];
            $rows = array_map(fn($r) => [$r['registration_date'], $r['patient_code'], $r['full_name'], $r['gender'], $r['age'], $r['phone'], $r['referring_doctor'], $r['tests']], $data);
            $gender = array_count_values(array_column($data, 'gender'));
            $summary = ['Patients' => number_format(count($data)), 'Female' => number_format($gender['Female'] ?? 0), 'Male' => number_format($gender['Male'] ?? 0)];
            break;

        case 'staff':
            $data = rows('SELECT a.*, u.full_name FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id WHERE a.created_at >= ? AND a.created_at < ? + INTERVAL 1 DAY ORDER BY a.id DESC LIMIT 5000', $range);
            $columns = [['Date', 'datetime', 2.2], ['Staff member', 'text', 2.2], ['Module', 'text', 1.5], ['Action', 'text', 2.6], ['Details', 'text', 4.5]];
            $rows = array_map(fn($r) => [$r['created_at'], $r['full_name'] ?? 'System', $r['module'], $r['action'], $r['description']], $data);
            $summary = ['Actions' => number_format(count($data)) . (count($data) === 5000 ? ' (newest shown)' : ''), 'Staff active' => number_format(count(array_unique(array_column($data, 'user_id'))))];
            break;

        default:
            throw new UserError('Unknown report.');
    }
    return ['title' => REPORTS[$key][0], 'columns' => $columns, 'rows' => $rows, 'summary' => $summary,
        'period' => REPORTS[$key][3] ? fdate($from) . ' to ' . fdate($to) : 'As of ' . fdate(date('Y-m-d'))];
}

function format_cell(mixed $v, string $format): string
{
    return match ($format) {
        'money' => money($v), 'int' => number_format((int) $v), 'date' => fdate($v), 'datetime' => fdatetime($v), default => (string) $v,
    };
}

function export_csv(array $r, string $filename): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"$filename.csv\"");
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // Lets Excel recognise UTF-8.
    // A leading = + - @ would run as a formula in a spreadsheet, so such text is quoted.
    $safe = fn($v) => is_string($v) && !is_numeric($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'$v" : $v;
    fputcsv($out, array_column($r['columns'], 0), ',', '"', '');
    foreach ($r['rows'] as $line) {
        foreach ($r['columns'] as $i => [, $format]) {
            $line[$i] = $format === 'money' ? number_format((float) $line[$i], 2, '.', '') : $safe($line[$i]);
        }
        fputcsv($out, $line, ',', '"', '');
    }
    exit;
}

function export_pdf(array $r, string $filename): never
{
    define('FPDF_FONTPATH', __DIR__ . '/fpdf/font/');
    require_once __DIR__ . '/fpdf/fpdf.php';
    // The built-in PDF fonts are Latin only; other scripts are transliterated where possible.
    $t = function (mixed $s): string {
        $latin = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', (string) $s);
        return $latin === false ? '?' : $latin;
    };

    $pdf = new class('L') extends FPDF {
        public string $foot = '';
        public ?Closure $tableHead = null;
        function Header(): void { if ($this->PageNo() > 1 && $this->tableHead) { ($this->tableHead)(); } }
        function Footer(): void
        {
            $this->SetY(-12);
            $this->SetFont('Helvetica', '', 8);
            $this->SetTextColor(94, 99, 112);
            $this->Cell(0, 6, $this->foot);
            $this->SetX(10);
            $this->Cell(0, 6, 'Page ' . $this->PageNo() . ' of {nb}', 0, 0, 'R');
        }
    };
    $pdf->AliasNbPages();
    $pdf->SetTitle($r['title'] . ' - ' . setting('pharmacy_name'), true);
    $pdf->foot = $t('Generated ' . date('d M Y, H:i') . ' by ' . current_user()['full_name']);
    $pdf->SetAutoPageBreak(false);
    $width = 277;
    $scale = $width / array_sum(array_column($r['columns'], 2));
    $w = array_map(fn($c) => $c[2] * $scale, $r['columns']);
    $right = array_map(fn($c) => in_array($c[1], ['int', 'money'], true), $r['columns']);
    $pdf->tableHead = function () use ($pdf, $r, $w, $right, $t): void {
        $pdf->SetFont('Helvetica', 'B', 8.5);
        $pdf->SetFillColor(201, 31, 50);
        $pdf->SetTextColor(255);
        foreach ($r['columns'] as $i => [$label]) {
            $pdf->Cell($w[$i], 8, $t($label), 0, 0, $right[$i] ? 'R' : 'L', true);
        }
        $pdf->Ln();
        $pdf->SetFont('Helvetica', '', 8.5);
        $pdf->SetTextColor(37);
    };

    $pdf->AddPage();
    $pdf->Image(__DIR__ . '/../assets/img/logo.png', 10, 10, 24);
    $pdf->SetXY(38, 11);
    $pdf->SetFont('Helvetica', 'B', 15);
    $pdf->Cell(0, 7, $t(setting('pharmacy_name')), 0, 2);
    $pdf->SetFont('Helvetica', '', 9);
    $pdf->Cell(0, 5, $t(setting('slogan')), 0, 2);
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->Cell(0, 8, $t($r['title'] . ': ' . $r['period']), 0, 1);
    $pdf->SetY(38);
    $pdf->SetFont('Helvetica', '', 9.5);
    $pdf->MultiCell(0, 6, $t(implode('     ', array_map(fn($k, $v) => "$k: $v", array_keys($r['summary']), $r['summary']))));
    $pdf->Ln(3);
    ($pdf->tableHead)();

    // Wraps text to the column so long names are never cut off.
    $wrap = function (string $s, float $max) use ($pdf): array {
        $lines = [''];
        foreach (preg_split('/\s+/', $s) as $word) {
            while ($pdf->GetStringWidth($word) > $max && strlen($word) > 1) {
                $n = strlen($word) - 1;
                while ($n > 1 && $pdf->GetStringWidth(substr($word, 0, $n)) > $max) { $n--; }
                if (end($lines) !== '') { $lines[] = ''; }
                $lines[array_key_last($lines)] = substr($word, 0, $n);
                $lines[] = '';
                $word = substr($word, $n);
            }
            $try = trim(end($lines) . ' ' . $word);
            if ($pdf->GetStringWidth($try) <= $max) { $lines[array_key_last($lines)] = $try; } else { $lines[] = $word; }
        }
        return $lines;
    };
    $pdf->SetDrawColor(230, 232, 236);
    foreach ($r['rows'] as $line) {
        $cells = [];
        foreach ($r['columns'] as $i => [, $format]) {
            $cells[$i] = $wrap($t(format_cell($line[$i], $format)), $w[$i] - 3);
        }
        $h = max(array_map('count', $cells)) * 4.6 + 2.4;
        if ($pdf->GetY() + $h > 194) {
            $pdf->AddPage();
        }
        [$x, $y] = [10, $pdf->GetY()];
        foreach ($cells as $i => $texts) {
            foreach ($texts as $n => $text) {
                $pdf->SetXY($x, $y + 1.2 + $n * 4.6);
                $pdf->Cell($w[$i], 4.6, $text, 0, 0, $right[$i] ? 'R' : 'L');
            }
            $x += $w[$i];
        }
        $pdf->Line(10, $y + $h, 287, $y + $h);
        $pdf->SetXY(10, $y + $h);
    }
    if (!$r['rows']) {
        $pdf->Cell(0, 12, 'No records for this period.', 0, 1, 'C');
    }
    $pdf->Output('D', "$filename.pdf");
    exit;
}
