<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../config/db.php';
$email = $argv[1] ?? '';
$password = rtrim((string) fgets(STDIN), "\r\n");
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12 || strlen($password) > 72) {
    exit("Supply an email and a password of 12–72 bytes on stdin.\n");
}
query("INSERT INTO `user` (email,password_hash,full_name,role) VALUES (?,?,?,'admin')",
    [$email, password_hash($password, PASSWORD_BCRYPT), $argv[2] ?? 'Instructor']);
echo "Admin created.\n";
