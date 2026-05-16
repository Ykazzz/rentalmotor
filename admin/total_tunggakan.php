<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Controllers/Admin/TotalTunggakanController.php';
(new \App\Controllers\Admin\TotalTunggakanController(dirname(__DIR__)))->handle();
__halt_compiler();
