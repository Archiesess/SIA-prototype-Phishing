<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
allow('POST');
$data = input();
$campaignId = positiveId($data['campaign_id'] ?? null);
$type = $data['event_type'] ?? '';
$allowed = ['opened_estimated','clicked','reported','lesson_completed'];
if (!is_string($type) || !in_array($type, $allowed, true)) fail('Invalid activity event.');
$key = $data['participant_key'] ?? '';
if (!is_string($key) || !preg_match('/^[a-f0-9-]{36}$/i', $key)) fail('Invalid participant key.');
if (!query("SELECT id FROM campaigns WHERE id=? AND status='active'", [$campaignId])->fetch()) fail('This exercise is unavailable.', 404);
$participantKey = hash('sha256', strtolower($key));
query('INSERT IGNORE INTO activity_events (campaign_id,participant_key,event_type) VALUES (?,?,?)',
    [$campaignId, $participantKey, $type]);
respond(['message' => 'Activity recorded.'], 201);

