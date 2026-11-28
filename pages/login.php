<?php
// Login form: reject already-authenticated visitors, verify submitted
// credentials against the stored password hash, then start their session.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\AuthController;

extract($container->get(AuthController::class)->login());
require dirname(__DIR__) . '/includes/header.php';
?>
<h1>LOGIN</h1>
<?php foreach ($errors as $err): ?><div class="flash error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" class="panel narrow">
    <?= $csrf->field() ?>
    <label>Username <input name="username" value="<?= e($username) ?>" required maxlength="20" autofocus></label>
    <label>Password <input type="password" name="password" required></label>
    <?= $captcha->field() ?>
    <button class="btn" type="submit">Start</button>
    <p class="muted">New player? <a href="register.php">Create account</a></p>
</form>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>


