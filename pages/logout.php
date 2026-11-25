<?php
// Log out only after a valid form token, clear the session, and return home.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\AuthController;

$container->get(AuthController::class)->logout();
