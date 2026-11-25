<?php
// Admin-only user editor: load an existing account when an ID is supplied,
// validate changes, hash any new password, then save or show validation errors.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\AdminController;

extract($container->get(AdminController::class)->editUser());
require dirname(__DIR__) . '/includes/header.php';
?>
<h1><?= $editing ? 'EDIT USER' : 'NEW USER' ?></h1>
<?php foreach ($errors as $err): ?><div class="flash error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" class="panel narrow">
    <?= $csrf->field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>
    <label>Username <input name="username" value="<?= e($form['username']) ?>" required maxlength="20"></label>
    <label>Email <input type="email" name="email" value="<?= e($form['email']) ?>" required></label>
    <label>Password <input type="password" name="password" <?= $editing ? '' : 'required' ?> minlength="8" placeholder="<?= $editing ? 'blank = keep' : '' ?>"></label>
    <label>XP <input type="number" name="xp" min="0" value="<?= (int) $form['xp'] ?>"></label>
    <label>Role
        <select name="role" <?= $isSelf ? 'disabled' : '' ?>>
            <option value="user" <?= $form['role'] === 'user' ? 'selected' : '' ?>>user</option>
            <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
        </select>
    </label>
    <button class="btn" type="submit">Save</button>
    <a class="btn" href="admin.php">Cancel</a>
</form>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
