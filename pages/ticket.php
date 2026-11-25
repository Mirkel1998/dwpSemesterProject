<?php
// Digital ticket page: shows one booking's movie, theater, seats, and holder.
// Only the signed-in user's own bookings are visible; anything else is a 404.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\BookingController;

extract($container->get(BookingController::class)->ticket());
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="digital-ticket-page">
    <article class="digital-ticket">
        <header class="digital-ticket-head">
            <p class="eyebrow">PIXEL CINEMA &bull; ONLINE TICKET</p>
            <h1><?= e($ticket['title']) ?></h1>
            <p><?= e($ticket['name']) ?> &bull; <?= e($ticket['city']) ?></p>
        </header>

        <dl class="digital-ticket-info">
            <div>
                <dt>DATE</dt>
                <dd><time datetime="<?= e(date('c', $startsAt)) ?>"><?= e(date('l j F Y', $startsAt)) ?></time></dd>
            </div>
            <div>
                <dt>SHOWTIME</dt>
                <dd><?= e(date('H:i', $startsAt)) ?></dd>
            </div>
            <div>
                <dt>SEATS</dt>
                <dd><?= e(implode(', ', $seatLabels)) ?></dd>
            </div>
            <div>
                <dt>TICKETS</dt>
                <dd><?= count($seats) ?></dd>
            </div>
            <div>
                <dt>TICKET HOLDER</dt>
                <dd><?= e($user['username']) ?></dd>
            </div>
            <div>
                <dt>PAID</dt>
                <dd><?= $total ?> kr</dd>
            </div>
        </dl>

        <div class="digital-ticket-stub">
            <div class="digital-ticket-ref">
                <span>BOOKING REFERENCE</span>
                <strong><?= e($reference) ?></strong>
            </div>
            <div class="digital-ticket-barcode" aria-hidden="true">
                <?php foreach ($barcodeBars as $width): ?>
                <span style="width:<?= $width * 2 ?>px"></span>
                <?php endforeach; ?>
            </div>
            <p class="digital-ticket-note">Show this ticket at the entrance.</p>
        </div>
    </article>
    <p class="digital-ticket-back"><a href="profile.php?view=tickets">&larr; Back to my tickets</a></p>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
