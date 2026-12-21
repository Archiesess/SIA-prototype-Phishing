<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

$rawInput = file_get_contents('php://input');
$payload = json_decode($rawInput ?: '', true);

$email = is_array($payload) && isset($payload['email'])
    ? trim((string) $payload['email'])
    : trim((string) ($_POST['email'] ?? ''));

$password = is_array($payload) && isset($payload['password'])
    ? (string) $payload['password']
    : (string) ($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Email and password are required.']);
    exit;
}

try {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;dbname=phishdefense;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $stmt = $pdo->prepare(
        'SELECT `id`, `email`, `password_hash` FROM `user` WHERE LOWER(`email`) = LOWER(:email) LIMIT 1'
    );
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    $stored = (string) ($user['password_hash'] ?? '');
    $validPassword = $user && (
        str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$2b$')
            ? password_verify($password, $stored)
            : hash_equals($stored, $password)
    );

    if (!$validPassword) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Invalid email or password.']);
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_email'] = $user['email'];

    echo json_encode([
        'ok'       => true,
        'email'    => $user['email'],
        'redirect' => '../Mailing/Mailing.html',
        'message'  => 'Login successful.',
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Database connection error.']);
}
