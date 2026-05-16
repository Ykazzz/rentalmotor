<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Controllers/Auth/LoginController.php';
(new \App\Controllers\Auth\LoginController(__DIR__))->handle();
__halt_compiler();
