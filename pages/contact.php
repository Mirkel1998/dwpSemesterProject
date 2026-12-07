<?php
// Contact page: validate and store messages for the admin-only inbox.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\ContactController;

extract($container->get(ContactController::class)->contact());
require dirname(__DIR__) . '/includes/header.php';
?>
<header class="content-heading">
<section class="contact-page">
    <header class="content-heading">
        <p class="eyebrow">PIXEL CINEMA &bull; WE ARE LISTENING</p>
        <h1>CONTACT</h1>
        <p class="muted">Send a question to the cinema team. We’ll keep your message with your contact details for follow-up.</p>
    </header>
    <?php foreach ($errors as $error): ?><div class="flash error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" class="panel narrow contact-form">
        <?= $csrf->field() ?>
        <label>Your name <input name="name" value="<?= e($form['name']) ?>" required minlength="2" maxlength="100" autocomplete="name"></label>
        <label>Email <input type="email" name="email" value="<?= e($form['email']) ?>" required maxlength="255" autocomplete="email"></label>
        <label>Subject <input name="subject" value="<?= e($form['subject']) ?>" required minlength="3" maxlength="150"></label>
        <label>Message <textarea name="message" required minlength="10" maxlength="5000" rows="7"><?= e($form['message']) ?></textarea></label>
        <?php if ($needsCaptcha): ?><?= $captcha->field() ?><?php endif; ?>
        <button class="btn" type="submit">Send message</button>
    </form>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
