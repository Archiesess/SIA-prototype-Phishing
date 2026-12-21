<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
allow('GET');
respond(['authenticated' => true, 'user' => instructor()]);
