<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Controllers/Admin/CustomerReportController.php';
(new \App\Controllers\Admin\CustomerReportController(dirname(__DIR__)))->handle();
__halt_compiler();
