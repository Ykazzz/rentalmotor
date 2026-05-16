<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Controllers/Admin/UsersController.php';
(new \App\Controllers\Admin\UsersController(dirname(__DIR__)))->handle();
__halt_compiler();
