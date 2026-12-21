<?php
declare(strict_types=1);
require __DIR__ . '/../api/bootstrap.php';
allow('POST');
$data = input();
$name = field($data, 'name', 150);
$organization = field($data, 'organization', 16);
if (!in_array($organization, ['IbITS','Microsoft','AWS','GDG','CISCO','AsCII','ARK'], true)) fail('Choose an approved organization.');
if (!filter_var($data['agreement'] ?? false, FILTER_VALIDATE_BOOLEAN)) fail('Please accept the agreement.');
$id = isset($data['campaign_id']) ? positiveId($data['campaign_id']) : null;
db()->beginTransaction();
$metadata = $id ? exercise($id, true) : [];
if ($id && !in_array($organization, array_map('trim', explode(',', $metadata['organization'])), true)) fail('Choose an organization associated with this exercise.');
$date = new DateTimeImmutable();
$day = $date->format('Y-m-d');
$time = $date->format('H:i:s');
query('INSERT INTO respondent (full_name,organization,agreement_accepted,submitted_date,submitted_time,campaign_id)
       VALUES (?,?,1,?,?,?)', [$name, $organization, $day, $time, $id]);
$record = (int) db()->lastInsertId();
$participantKey = $data['participant_key'] ?? '';
if ($id && is_string($participantKey) && preg_match('/^[a-f0-9-]{36}$/i', $participantKey)) {
    query("INSERT IGNORE INTO activity_events (campaign_id,participant_key,event_type) VALUES (?,?, 'submitted')",
        [$id, hash('sha256', strtolower($participantKey))]);
}
db()->commit();
respond(['message' => 'Respondent saved.', 'id' => $record, 'submitted_date' => $day,
    'submitted_time' => $time, 'campaign_id' => $id,
    'notice' => 'Thank you for participating in this CCIS PhishDefense prototype. This was an awareness exercise. '
        . ($metadata['title'] ?? 'Review the warning signs below.')] + $metadata, 201);





