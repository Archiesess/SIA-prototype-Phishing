<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
allow('GET');
instructor();
$stats = query("SELECT COUNT(*) AS total_respondents, COUNT(IF(submitted_date=?,1,NULL)) AS submissions_today,
    (SELECT COUNT(*) FROM campaigns) AS total_campaigns,
    (SELECT COUNT(*) FROM campaigns WHERE status='active') AS active_campaigns,
    (SELECT COUNT(*) FROM members) AS total_members FROM respondent", [date('Y-m-d')])->fetch();
$activity = query("SELECT COUNT(DISTINCT IF(event_type='opened_estimated',participant_key,NULL)) AS opened_estimated,
    COUNT(DISTINCT IF(event_type='clicked',participant_key,NULL)) AS clicked,
    COUNT(DISTINCT IF(event_type='submitted',participant_key,NULL)) AS submitted,
    COUNT(DISTINCT IF(event_type='reported',participant_key,NULL)) AS reported,
    COUNT(DISTINCT IF(event_type='lesson_completed',participant_key,NULL)) AS lesson_completed
    FROM activity_events")->fetch();
respond(['stats' => $stats, 'activity' => $activity,
    'organizations' => query('SELECT organization AS label,COUNT(*) AS total FROM respondent GROUP BY organization ORDER BY total DESC')->fetchAll(),
    'campaigns' => query("SELECT COALESCE(c.title,'Unassigned') AS label,COUNT(*) AS total FROM respondent r
        LEFT JOIN campaigns c ON r.campaign_id=c.id GROUP BY r.campaign_id,c.title ORDER BY total DESC")->fetchAll(),
    'recent' => query('SELECT r.*,c.title AS campaign FROM respondent r LEFT JOIN campaigns c ON r.campaign_id=c.id ORDER BY r.id DESC LIMIT 10')->fetchAll(),
    'recent_activity' => query("SELECT c.title AS campaign,a.event_type,a.occurred_at
        FROM activity_events a JOIN campaigns c ON c.id=a.campaign_id ORDER BY a.occurred_at DESC,a.id DESC LIMIT 25")->fetchAll()]);
