<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Controllers/Admin/WashingExpensesController.php';
(new \App\Controllers\Admin\WashingExpensesController(dirname(__DIR__)))->handle();
__halt_compiler();
