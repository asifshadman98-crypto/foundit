<?php

declare(strict_types=1);
/**
 * api/export-csv.php — admin-only CSV download of all items.
 * Columns: id, type, title, category, location, date, status, owner
 */
require_once __DIR__ . '/../app/helpers.php';

if (!is_logged_in() || !is_admin()) {
    http_response_code(403);
    flash('warning', 'CSV export is for admins only.');
    redirect(base_url('index.php'));
}

try {
    $rows = Item::all_for_export();
} catch (Throwable) {
    flash('error', 'Something went wrong, please try again.');
    redirect(base_url('admin/index.php'));
}

$filename = 'foundit-items-' . date('Ymd-His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');

$out = fopen('php://output', 'w');

// UTF-8 BOM so Excel opens accented characters correctly.
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, ['id', 'type', 'title', 'category', 'location', 'date', 'status', 'owner']);
foreach ($rows as $r) {
    fputcsv($out, [
        $r['id'],
        $r['type'],
        $r['title'],
        $r['category_name'],
        $r['location'],
        $r['item_date'],
        $r['status'],
        $r['owner_name'],
    ]);
}

fclose($out);
exit;
