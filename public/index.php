<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

session_start();

require_once __DIR__ . '/../app/routes.php';

Flight::start();
