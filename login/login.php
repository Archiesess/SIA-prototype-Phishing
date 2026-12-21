<?php
declare(strict_types=1);
require __DIR__ . '/../api/bootstrap.php';
allow('POST');
$data = input();
$email = is_string($data['email'] ?? null) ? trim($data['email']) : '';
$password = $data['password'] ?? '';
if (!$email || !is_string($password) || $password === '') fail('Email and password are required.', 400);
$user = query('SELECT id,email,password_hash FROM `user` WHERE email=? LIMIT 1', [$email])->fetch();
$stored = $user['password_hash'] ?? '';
$legacy = !str_starts_with($stored, '$');
if (!$user || !($legacy ? hash_equals($stored, $password) : password_verify($password, $stored))) {
    fail('Invalid email or password.', 401);
}
if ($legacy && strlen($password) <= 72) {
    query('UPDATE `user` SET password_hash=? WHERE id=? AND BINARY password_hash=?',
        [password_hash($password, PASSWORD_BCRYPT), $user['id'], $stored]);
}
session_regenerate_id(true);
$_SESSION = ['user_id' => (int) $user['id'], 'user_email' => $user['email']];
respond(['email' => $user['email'], 'redirect' => '../Mailing/mailing.html', 'message' => 'Login successful.']);
