<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Manila');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(array $data = [], int $status = 200): void {
    http_response_code($status);
    echo json_encode(['ok' => $status < 400] + $data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function fail(string $message, int $status = 422): void {
    respond(['message' => $message], $status);
}

set_exception_handler(function (Throwable $error): void {
    error_log((string) $error);
    if ($error instanceof PDOException && $error->getCode() === '23000') {
        fail('Duplicate email or invalid linked record. Refresh and check your entries.', 409);
    }
    fail('The service is unavailable. Please try again.', 500);
});

$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_start(['cookie_httponly' => true, 'cookie_secure' => $secure,
    'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET') {
    $origin = ($secure ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
    if (($_SERVER['HTTP_ORIGIN'] ?? $origin) !== $origin ||
        ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
        fail('Please use the application directly.', 403);
    }
}

function allow(string ...$methods): void {
    if (!in_array($_SERVER['REQUEST_METHOD'], $methods, true)) fail('Method not allowed.', 405);
}

function instructor(): array {
    $user = empty($_SESSION['user_id']) ? false :
        query('SELECT id,email,role FROM `user` WHERE id=?', [$_SESSION['user_id']])->fetch();
    if (!$user || !in_array($user['role'], ['admin','tester'], true)) {
        respond(['authenticated' => false, 'message' => 'Please sign in again.',
            'redirect' => '../login/login.html'], 401);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' && ($_SERVER['HTTP_X_TRAINING'] ?? '') !== '1') {
        fail('Missing request header.', 403);
    }
    return $user;
}

function input(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (is_array($data)) return $data;
    if ($_POST || $raw === '') return $_POST;
    fail('Invalid request body.', 400);
}

function field(array $data, string $key, int $limit, bool $required = true): string {
    $value = $data[$key] ?? '';
    if (!is_string($value) || ($required && trim($value) === '') || mb_strlen(trim($value)) > $limit) {
        fail('Check the ' . str_replace('_', ' ', $key) . ' field.');
    }
    return trim($value);
}

function positiveId($value): int {
    if (!is_int($value) && !is_string($value)) fail('Invalid record ID.');
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) fail('Invalid record ID.');
    return $id;
}

function exercise(int $id, bool $lock = false): array {
    $row = query("SELECT c.title,c.organization,t.red_flags_json FROM campaigns c
        LEFT JOIN templates t ON t.id=c.template_id WHERE c.id=? AND c.status='active'"
        . ($lock ? ' FOR UPDATE' : ''), [$id])->fetch();
    if (!$row) fail('This exercise is unavailable.', 404);
    return ['title' => $row['title'], 'organization' => $row['organization'],
        'red_flags' => json_decode($row['red_flags_json'] ?? '[]', true)];
}
