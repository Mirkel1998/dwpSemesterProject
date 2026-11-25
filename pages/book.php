<?php
// Seat-booking page: require a signed-in user, validate selected seats, and
// save the booking and related XP/achievement updates as one transaction.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\BookingController;

extract($container->get(BookingController::class)->book());
require dirname(__DIR__) . '/includes/header.php';
?>
<header class="booking-intro">
    <p class="eyebrow">PIXEL CINEMA &bull; SEAT SELECTION</p>
    <h1><?= e($show['title']) ?></h1>
    <p class="muted"><?= e($show['name']) ?>, <?= e($show['city']) ?> &bull; <?= e(date('D j M, H:i', strtotime($show['starts_at']))) ?></p>
    <p>Tickets <?= $price ?> kr each<?= $discount ? " ($discount% member discount)" : '' ?>. Earn 50 XP + 10 per seat.</p>
</header>
<?php foreach ($errors as $err): ?><div class="flash error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" class="panel booking-panel" data-booking-form data-ticket-price="<?= $price ?>">
    <?= $csrf->field() ?>
    <input type="hidden" name="showtime" value="<?= (int) $show['showtimeID'] ?>">
    <div class="screen">SCREEN</div>
    <div class="seat-legend" aria-label="Seat availability">
        <span><i class="seat-key" aria-hidden="true"></i> Available</span>
        <span><i class="seat-key selected" aria-hidden="true"></i> Selected</span>
        <span><i class="seat-key taken" aria-hidden="true"></i> Taken</span>
    </div>
    <div class="seats">
    <?php for ($r = 1; $r <= $show['seat_rows']; $r++): ?>
        <div class="seatrow">
            <span class="rowlabel"><?= chr(64 + $r) ?></span>
            <?php for ($n = 1; $n <= $show['seats_per_row']; $n++):
                $key = "$r-$n"; $isTaken = isset($taken[$key]); ?>
                <label class="seat <?= $isTaken ? 'taken' : '' ?>">
                    <input type="checkbox" name="seats[]" value="<?= $key ?>" <?= $isTaken ? 'disabled' : '' ?>>
                    <span><?= $n ?></span>
                </label>
            <?php endfor; ?>
        </div>
    <?php endfor; ?>
    </div>
    <div class="booking-submit">
        <p aria-live="polite"><strong data-seat-count>0 seats</strong> selected &bull; Total <strong data-booking-total><?= $price ?> kr</strong></p>
        <button class="btn" type="submit">Continue to booking</button>
    </div>
</form>
<script src="../styling/booking.js" defer></script>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
