<?php

declare(strict_types=1);


require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/helpers/session.php';
require_once __DIR__ . '/../app/helpers/log.php';
require_once __DIR__ . '/../app/helpers/view.php';
require_once __DIR__ . '/../app/helpers/route.php';
require_once __DIR__ . '/../app/helpers/middleware.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$conn = (new App\Config\Database())->getConnection();

startSecureSession();
