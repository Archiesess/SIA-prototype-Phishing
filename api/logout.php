<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
allow('POST');
instructor();
$_SESSION = [];
$params = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], true);
session_destroy();
respond(['redirect' => '../login/login.html']);
