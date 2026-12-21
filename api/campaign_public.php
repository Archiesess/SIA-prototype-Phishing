<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
allow('GET');
respond(exercise(positiveId($_GET['id'] ?? null)));
