<?php
// Account-creation page: validate the submitted profile and password, store
// a password hash, sign the new user in, and apply first-login game rewards.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\AuthController;

extract($container->get(AuthController::class)->register());
require dirname(__DIR__) . '/includes/header.php';
?>
<h1>NEW PLAYER</h1>
<?php foreach ($errors as $err): ?><div class="flash error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" class="panel narrow">
    <?= $csrf->field() ?>
    <label>Username <input name="username" value="<?= e($username) ?>" required maxlength="20"></label>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" required></label>
    <label>Password <input type="password" name="password" required minlength="8"></label>
    <?= $captcha->field() ?>
    <button class="btn" type="submit">Create account</button>
</form>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
