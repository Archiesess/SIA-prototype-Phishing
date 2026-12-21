<?php
declare(strict_types=1);
require __DIR__ . '/../api/bootstrap.php';
allow('POST');
instructor();
$data = input();
$campaignId = positiveId($data['campaign_id'] ?? null);
$templateId = isset($data['template_id']) && $data['template_id'] !== '' ? positiveId($data['template_id']) : null;
$type = $data['recipient_type'] ?? '';
if ($type === 'organization') {
    $organization = field($data, 'organization', 180);
    $recipients = query('SELECT id,email,full_name FROM members WHERE organization=? ORDER BY id', [$organization])->fetchAll();
} else {
    $memberId = positiveId($data['member_id'] ?? null);
    $recipients = query('SELECT id,email,full_name FROM members WHERE id=?', [$memberId])->fetchAll();
}
if (!$recipients) fail('No eligible roster members were found.', 422);
$campaign = query("SELECT c.id,c.title,c.organization,t.subject,t.body_preview
    FROM campaigns c LEFT JOIN templates t ON t.id=COALESCE(?,c.template_id)
    WHERE c.id=? AND c.status='active'", [$templateId, $campaignId])->fetch();
if (!$campaign) fail('Choose an active campaign.', 422);
$config = settings()['mail'] ?? [];
foreach (['host','username','password','from_email'] as $required) {
    if (!is_string($config[$required] ?? null) || trim($config[$required]) === '') fail('SMTP is not configured in config.local.php.', 503);
}
$src = __DIR__ . '/PHPMailer-master/src';
foreach (['Exception.php','PHPMailer.php','SMTP.php'] as $file) {
    if (!is_file($src . '/' . $file)) fail('PHPMailer is unavailable.', 500);
    require_once $src . '/' . $file;
}
$mail = new \PHPMailer\PHPMailer\PHPMailer(true);
$mail->isSMTP();
$mail->Host = $config['host'];
$mail->SMTPAuth = true;
$mail->Username = $config['username'];
$mail->Password = $config['password'];
$mail->Port = (int) ($config['port'] ?? 587);
$mail->SMTPSecure = strtolower((string) ($config['encryption'] ?? 'tls')) === 'ssl'
    ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
    : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
$mail->CharSet = 'UTF-8';
$mail->setFrom($config['from_email'], (string) ($config['from_name'] ?? 'PhishDefense Training'));
$mail->isHTML(true);
$baseUrl = rtrim((string) settings()['base_url'], '/');
$url = $baseUrl . '/Confirm/confirm.html?campaign=' . $campaignId;
$sent = 0;
$failures = 0;
foreach ($recipients as $recipient) {
    $safeName = htmlspecialchars($recipient['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeOrg = htmlspecialchars($campaign['organization'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeBody = nl2br(htmlspecialchars((string) ($campaign['body_preview'] ?: 'Review this practice message and identify warning signs.'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    $safeUrl = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $mail->clearAddresses();
    $mail->addAddress($recipient['email'], $recipient['full_name']);
    $mail->Subject = '[Training exercise] ' . ($campaign['subject'] ?: $campaign['title']);
    $mail->Body = '<div style="font-family:Arial,sans-serif;line-height:1.6">'
        . '<p style="padding:12px;background:#f7eae7;border-left:4px solid #7c1917"><strong>PhishDefense awareness training exercise.</strong> This is a disclosed practice message. Use fictional details only; never enter a password.</p>'
        . '<p>Hello ' . $safeName . ',</p><p>' . $safeBody . '</p><p><a href="' . $safeUrl . '">Open the disclosed practice exercise</a></p>'
        . '<p>Organization: ' . $safeOrg . '</p><p>PhishDefense training</p></div>';
    $mail->AltBody = "PHISHDEFENSE AWARENESS TRAINING EXERCISE\nThis is a disclosed practice message. Use fictional details only; never enter a password.\n\nHello {$recipient['full_name']},\n\n{$campaign['body_preview']}\n\n{$url}";
    try {
        $mail->send();
        $actor = hash('sha256', 'member:' . $recipient['id']);
        query("INSERT IGNORE INTO activity_events (campaign_id,participant_key,event_type) VALUES (?,?, 'sent')", [$campaignId, $actor]);
        $sent++;
    } catch (\PHPMailer\PHPMailer\Exception $error) {
        error_log('Training email send failed.');
        $failures++;
    }
}
respond(['message' => $failures ? "Sent {$sent}; {$failures} failed." : "Disclosed practice email sent to {$sent} recipient(s).", 'sent_count' => $sent, 'failed_count' => $failures], $failures ? 207 : 200);
