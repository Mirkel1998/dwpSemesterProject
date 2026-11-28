<?php
// Serves a fresh captcha image and remembers its code in the session.
require_once dirname(__DIR__) . '/src/bootstrap.php';

$captcha->image();
