<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Controllers/User/TransactionsController.php';
(new \App\Controllers\User\TransactionsController(dirname(__DIR__)))->handle();
__halt_compiler();
