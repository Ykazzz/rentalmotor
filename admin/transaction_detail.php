<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Controllers/Admin/TransactionDetailController.php';

(new \App\Controllers\Admin\TransactionDetailController(dirname(__DIR__)))->handle();

