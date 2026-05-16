<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Controllers/User/MotorsController.php';
(new \App\Controllers\User\MotorsController(dirname(__DIR__)))->handle();
__halt_compiler();
