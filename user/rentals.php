<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Controllers/User/RentalsController.php';

(new \App\Controllers\User\RentalsController(dirname(__DIR__)))->handle();
