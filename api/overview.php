<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
allow('GET');
instructor();
$stats = query("SELECT COUNT(*) AS total_respondents, COUNT(IF(submitted_date=?,1,NULL)) AS submissions_today,
    (SELECT COUNT(*) FROM campaigns) AS total_campaigns,
    (SELECT COUNT(*) FROM campaigns WHERE status='active') AS active_campaigns,
    (SELECT COUNT(*) FROM members) AS total_members FROM respondent", [date('Y-m-d')])->fetch();
respond(['stats' => $stats,
    'organizations' => query('SELECT organization AS label,COUNT(*) AS total FROM respondent GROUP BY organization ORDER BY total DESC')->fetchAll(),
    'campaigns' => query("SELECT COALESCE(c.title,'Unassigned') AS label,COUNT(*) AS total FROM respondent r
        LEFT JOIN campaigns c ON r.campaign_id=c.id GROUP BY r.campaign_id,c.title ORDER BY total DESC")->fetchAll(),
    'recent' => query('SELECT r.*,c.title AS campaign FROM respondent r LEFT JOIN campaigns c ON r.campaign_id=c.id ORDER BY r.id DESC LIMIT 10')->fetchAll()]);
