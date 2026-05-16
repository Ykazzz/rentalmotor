<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Controllers/Admin/MaintenanceExpensesController.php';
(new \App\Controllers\Admin\MaintenanceExpensesController(dirname(__DIR__)))->handle();
__halt_compiler();
