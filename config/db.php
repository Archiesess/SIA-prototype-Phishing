<?php
declare(strict_types=1);

function settings(): array {
    static $config;
    if (!$config) {
        $local = __DIR__ . '/config.local.php';
        $config = array_replace(require __DIR__ . '/config.example.php', is_file($local) ? require $local : []);
    }
    return $config;
}

function db(): PDO {
    static $pdo;
    $config = settings();
    return $pdo ??= new PDO($config['dsn'], $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function query(string $sql, array $params = []): PDOStatement {
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}
