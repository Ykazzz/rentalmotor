<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Controllers/Auth/RegisterController.php';
(new \App\Controllers\Auth\RegisterController(__DIR__))->handle();
__halt_compiler();
