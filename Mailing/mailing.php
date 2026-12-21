<?php
declare(strict_types=1);

session_start();
ob_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function respondMail(bool $ok, string $message, int $status = 200, array $extra = []): void {
    http_response_code($status);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra));
    exit;
}

if (empty($_SESSION['user_id'])) {
    respondMail(false, 'Please log in first.', 401, ['redirect' => '../Login/login.html']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondMail(false, 'Invalid request method.', 405);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);

$toEmail = is_array($data) && isset($data['email'])
    ? trim((string) $data['email'])
    : trim((string) ($_POST['email'] ?? ''));

$orgName = is_array($data) && isset($data['organization'])
    ? trim((string) $data['organization'])
    : 'College of Computer and Information Sciences';

if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
    respondMail(false, 'Please enter a valid email address.', 422);
}

$phpmailerCandidates = [
    __DIR__ . '/PHPMailer-master/src',
    __DIR__ . '/PHPMailer/src',
    __DIR__ . '/../PHPMailer-master/src',
    __DIR__ . '/../PHPMailer/src',
];

$phpmailerDir = null;
foreach ($phpmailerCandidates as $candidate) {
    if (is_file($candidate . '/PHPMailer.php')) {
        $phpmailerDir = $candidate;
        break;
    }
}

if ($phpmailerDir === null) {
    respondMail(false, 'PHPMailer files not found in Mailing folder.', 500);
}

require_once $phpmailerDir . '/Exception.php';
require_once $phpmailerDir . '/PHPMailer.php';
require_once $phpmailerDir . '/SMTP.php';

$confirmUrl = 'http://localhost/PhishDefense/Confirm/confirm.html';

$safeOrg = htmlspecialchars($orgName, ENT_QUOTES, 'UTF-8');
$safeUrl = htmlspecialchars($confirmUrl, ENT_QUOTES, 'UTF-8');

$senderEmail = 'Haroldgorospe100@gmail.com';
$appPassword = str_replace(' ', '', 'zamc vqfx hdcd fwew');

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = $senderEmail;
    $mail->Password   = $appPassword;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $mail->CharSet = 'UTF-8';
    $mail->setFrom($senderEmail, "{$orgName} Office");
    $mail->addAddress($toEmail);

    $mail->isHTML(true);
    $mail->Subject = 'Organization Membership Confirmation & Survey';
    $mail->Body    = "
        <div style='font-family:Arial,sans-serif;line-height:1.6;color:#1f2937;'>
            <p>Good day,</p>
            <p>
                The <strong>{$safeOrg}</strong> would like to confirm whether you belong to a
                student organization for an upcoming member survey and record update.
            </p>
            <p>
                Please complete the short confirmation form using the link below:
            </p>
            <p style='margin:16px 0;'>
                <a href='{$safeUrl}' style='background:#7c1917;color:#ffffff;padding:10px 16px;text-decoration:none;border-radius:6px;display:inline-block;'>
                    Confirm Membership
                </a>
            </p>
            <p style='font-size:13px;color:#4b5563;'>Or open this link: {$safeUrl}</p>
            <p style='margin-top:18px;'>Thank you,<br />{$safeOrg}</p>
        </div>
    ";
    $mail->AltBody = "Good day,\n\nThe {$orgName} would like to confirm whether you belong to a student organization for an upcoming member survey and record update.\n\nConfirm here: {$confirmUrl}\n\nThank you,\n{$orgName}";

    $mail->send();
    respondMail(true, 'Email Has Sent', 200, [
        'status'    => 'Email Has Sent',
        'recipient' => $toEmail,
    ]);
} catch (Exception $e) {
    respondMail(false, 'Failed to send email: ' . $mail->ErrorInfo, 500);
}
