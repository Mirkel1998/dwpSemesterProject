<?php
// Admin-only editor for the company presentation (description, opening hours, contact details) shown on the home page.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\AdminController;

extract($container->get(AdminController::class)->company());
require dirname(__DIR__) . '/includes/header.php';
?>
<header class="content-heading">
    <p class="eyebrow">PIXEL CINEMA &bull; ADMIN</p>
    <h1>COMPANY INFO</h1>
    <p><a href="admin.php">Back to Admin</a></p>
</header>
<?php foreach ($errors as $err): ?><div class="flash error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" class="panel narrow">
    <?= $csrf->field() ?>
    <label>Company name <input name="name" value="<?= e($form['name']) ?>" required minlength="2" maxlength="100"></label>
    <label>Tagline <input name="tagline" value="<?= e($form['tagline']) ?>" required minlength="3" maxlength="150"></label>
    <label>Description <textarea name="about" rows="7" required minlength="20" maxlength="3000"><?= e($form['about']) ?></textarea></label>
    <label>Opening hours <input name="opening_hours" value="<?= e($form['opening_hours']) ?>" required minlength="3" maxlength="150"></label>
    <label>Contact email <input type="email" name="email" value="<?= e($form['email']) ?>" required maxlength="255"></label>
    <label>Phone (optional) <input type="tel" name="phone" value="<?= e($form['phone']) ?>" maxlength="30" pattern="[0-9+() \-]{5,30}"></label>
    <label>Address (optional) <input name="address" value="<?= e($form['address']) ?>" maxlength="200"></label>
    <button class="btn" type="submit">Save</button>
</form>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
