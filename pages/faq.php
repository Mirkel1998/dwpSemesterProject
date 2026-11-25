<?php
// FAQ page: answer common questions about the currently implemented booking flow.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\PageController;

extract($container->get(PageController::class)->faq());
require dirname(__DIR__) . '/includes/header.php';
?>
<header class="content-heading">
    <p class="eyebrow">PIXEL CINEMA &bull; GOOD TO KNOW</p>
    <h1>FAQ</h1>
    <p class="muted">Quick answers about films, tickets, and bookings.</p>
</header>
<section class="panel faq-list" aria-label="Frequently asked questions">
    <?php foreach ($questions as $item): ?>
    <details class="faq-item">
        <summary><?= e($item['question']) ?></summary>
        <p><?= e($item['answer']) ?></p>
    </details>
    <?php endforeach; ?>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
