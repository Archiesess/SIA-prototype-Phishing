<?php
declare(strict_types=1);
require __DIR__ . '/../api/bootstrap.php';
allow('POST');
$data = input();
$name = field($data, 'name', 150);
$organization = field($data, 'organization', 180);
if (!filter_var($data['agreement'] ?? false, FILTER_VALIDATE_BOOLEAN)) fail('Please accept the agreement.');
$id = isset($data['campaign_id']) ? positiveId($data['campaign_id']) : null;
db()->beginTransaction();
$metadata = $id ? exercise($id, true) : [];
$date = new DateTimeImmutable();
$day = $date->format('Y-m-d');
$time = $date->format('H:i:s');
query('INSERT INTO respondent (full_name,organization,agreement_accepted,submitted_date,submitted_time,campaign_id)
       VALUES (?,?,1,?,?,?)', [$name, $organization, $day, $time, $id]);
$record = (int) db()->lastInsertId();
db()->commit();
respond(['message' => 'Respondent saved.', 'id' => $record, 'submitted_date' => $day,
    'submitted_time' => $time, 'campaign_id' => $id,
    'notice' => 'Thank you for participating in this CCIS PhishDefense prototype. This was an awareness exercise. '
        . ($metadata['title'] ?? 'Review the warning signs below.')] + $metadata, 201);
