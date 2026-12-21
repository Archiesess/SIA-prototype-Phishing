<?php
declare(strict_types=1);

ob_start();
header('Content-Type: application/json; charset=utf-8');

function respondJson(bool $ok, string $message, int $status = 200, array $extra = []): void {
    http_response_code($status);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondJson(false, 'Invalid request method.', 405);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);

$fullName = is_array($data) && isset($data['name'])
    ? trim((string) $data['name'])
    : trim((string) ($_POST['name'] ?? ''));

$organization = is_array($data) && isset($data['organization'])
    ? trim((string) $data['organization'])
    : trim((string) ($_POST['organization'] ?? ''));

$agreement = is_array($data)
    ? !empty($data['agreement'])
    : !empty($_POST['agreement']);

if ($fullName === '' || mb_strlen($fullName) > 150) {
    respondJson(false, 'Please enter a valid full name.', 422);
}

if ($organization === '' || mb_strlen($organization) > 180) {
    respondJson(false, 'Please enter a valid organization.', 422);
}

if (!$agreement) {
    respondJson(false, 'You must accept the user agreement.', 422);
}

// Update these credentials to match your XAMPP MySQL setup
$dbHost = '127.0.0.1';
$dbName = 'phishdefense';
$dbUser = 'root';
$dbPass = '';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // Automatic local date & time (set your timezone if needed)
    $tz = new DateTimeZone('Asia/Manila');
    $now = new DateTime('now', $tz);
    $submittedDate = $now->format('Y-m-d');
    $submittedTime = $now->format('H:i:s');

    $stmt = $pdo->prepare(
        'INSERT INTO Respondent (full_name, organization, agreement_accepted, submitted_date, submitted_time)
         VALUES (:full_name, :organization, :agreement_accepted, :submitted_date, :submitted_time)'
    );

    $stmt->execute([
        ':full_name'          => $fullName,
        ':organization'       => $organization,
        ':agreement_accepted' => 1,
        ':submitted_date'     => $submittedDate,
        ':submitted_time'     => $submittedTime,
    ]);

    respondJson(true, 'Respondent saved.', 201, [
        'id'             => (int) $pdo->lastInsertId(),
        'submitted_date' => $submittedDate,
        'submitted_time' => $submittedTime,
        'notice'         => 'HELLO WE ARE CCIS STUDENT AND WE CURRENTLY CONDUCTING A PROTOTYPE FOR OUR PROJECT, THANKYOU FOR YOUR TIME AND DONT WORRY ALL THE DETAILS YOU INPUT IS PROTECTED.',
    ]);
} catch (PDOException $e) {
    respondJson(false, 'Database error: ' . $e->getMessage(), 500);
}
