<?php
declare(strict_types=1);
return [
    'dsn' => 'mysql:host=127.0.0.1;dbname=phishdefense;charset=utf8mb4',
    'user' => 'root',
    'password' => '',
    'base_url' => 'http://localhost/PhishDefense',
    'mail' => [
        'host' => '',
        'port' => 587,
        'encryption' => 'tls',
        'username' => '',
        'password' => '',
        'from_email' => '',
        'from_name' => 'PhishDefense Training',
    ],
];
