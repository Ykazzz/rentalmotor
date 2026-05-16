<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/Controllers/Admin/Cashflow/HarianController.php';

(new \App\Controllers\Admin\Cashflow\HarianController(dirname(__DIR__, 2)))->handle();

