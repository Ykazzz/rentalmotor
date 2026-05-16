<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Controllers/Admin/DashboardController.php';

(new \App\Controllers\Admin\DashboardController(dirname(__DIR__)))->handle();

