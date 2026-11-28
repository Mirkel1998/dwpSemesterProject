<?php
// Shared entry point for application pages: load the autoloader, start the
// session, and build the dependency container that pages use to reach controllers.
declare(strict_types=1);

require_once __DIR__ . '/autoload.php';
require_once __DIR__ . '/helpers.php';

use App\Core\Captcha;
use App\Core\Container;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;

$container = new Container();
$container->set(PDO::class, Database::fromConfigFile());
$container->get(Session::class)->start();

// Available to page markup for forms.
$csrf = $container->get(Csrf::class);
$captcha = $container->get(Captcha::class);
