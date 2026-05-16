<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Controllers/User/TransactionDetailController.php';
(new \App\Controllers\User\TransactionDetailController(dirname(__DIR__)))->handle();
__halt_compiler();
