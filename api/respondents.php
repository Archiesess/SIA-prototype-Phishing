<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
allow('GET');
instructor();
$search = '%' . field($_GET, 'search', 254, false) . '%';
$org = field($_GET, 'organization', 180, false);
$sql = "SELECT r.id,r.full_name,r.organization,r.campaign_id,c.title AS campaign,r.submitted_date,r.submitted_time
    FROM respondent r LEFT JOIN campaigns c ON c.id=r.campaign_id
    WHERE (r.full_name LIKE ? OR r.organization LIKE ? OR c.title LIKE ?) AND (?='' OR r.organization=?)";
$params = [$search,$search,$search,$org,$org];
if (($_GET['campaign_id'] ?? '') !== '') {
    $sql .= ' AND r.campaign_id=?';
    $params[] = positiveId($_GET['campaign_id']);
}
$results = query($sql . ' ORDER BY r.id DESC', $params);
if (($_GET['format'] ?? '') !== 'csv') respond(['items' => $results->fetchAll()]);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="exercise-results.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['ID','Practice name','Organization','Campaign ID','Campaign','Date','Time (Manila)'], ',', '"', '');
while ($row = $results->fetch()) {
    $cells = array_map(function ($value) {
        $text = (string) $value;
        return preg_match('/^[\p{Z}\p{C}]*[=+@\-]|^[\t\r\n]/u', $text) ? "'" . $text : $text;
    }, array_values($row));
    fputcsv($out, $cells, ',', '"', '');
}
