<?php
// Admin-only inbox for contact form submissions.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\ContactController;

extract($container->get(ContactController::class)->inbox());
require dirname(__DIR__) . '/includes/header.php';
?>
<header class="content-heading">
    <p class="eyebrow">PIXEL CINEMA &bull; ADMIN</p>
    <h1>CONTACT MESSAGES</h1>
    <p><a href="admin.php">Back to Admin</a></p>
</header>
<?php if (!$messages): ?>
    <section class="panel"><p class="muted">There are no contact messages yet.</p></section>
<?php else: ?>
    <section class="content-list" aria-label="Contact messages">
        <?php foreach ($messages as $message): ?>
        <article class="panel content-card">
            <p class="eyebrow"><?= e(strtoupper($message['status'])) ?> &bull; <?= e($message['created_at']) ?></p>
            <h2><?= e($message['subject']) ?></h2>
            <p>From <?= e($message['name']) ?> &lt;<a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>&gt;</p>
            <p class="contact-message"><?= nl2br(e($message['message'])) ?></p>
            <form method="post" class="inline">
                <?= $csrf->field() ?>
                <input type="hidden" name="messageID" value="<?= (int) $message['contactID'] ?>">
                <input type="hidden" name="status" value="<?= $message['status'] === 'new' ? 'read' : 'new' ?>">
                <button class="btn small" type="submit">Mark as <?= $message['status'] === 'new' ? 'read' : 'new' ?></button>
            </form>
        </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
