<?php
// Fake payment page: shows a checkout form that processes no card data. Confirming
// saves the held seats and awards the same booking rewards as before.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\BookingController;

extract($container->get(BookingController::class)->pay());
require dirname(__DIR__) . '/includes/header.php';
?>
<header class="booking-intro">
    <p class="eyebrow">PIXEL CINEMA &bull; CHECKOUT</p>
    <h1>Payment</h1>
    <p class="muted">Secure checkout &bull; encrypted connection</p>
</header>

<div class="pay-layout">
    <section class="panel pay-summary" aria-labelledby="order-summary">
        <h2 id="order-summary">Order summary</h2>
        <dl>
            <dt>Movie</dt><dd><?= e($show['title']) ?></dd>
            <dt>Theater</dt><dd><?= e($show['name']) ?>, <?= e($show['city']) ?></dd>
            <dt>Showing</dt><dd><?= e(date('D j M, H:i', strtotime($show['starts_at']))) ?></dd>
            <dt>Seats</dt><dd><?= e(implode(', ', $seatLabels)) ?></dd>
            <dt>Tickets</dt><dd><?= count($seats) ?> &times; <?= $price ?> kr<?= $discount ? " ($discount% member discount)" : '' ?></dd>
        </dl>
        <p class="pay-total">Total <strong><?= $total ?> kr</strong></p>
    </section>

    <form method="post" class="panel pay-form" autocomplete="off">
        <?= $csrf->field() ?>
        <h2>Card details</h2>
        <label>Cardholder name
            <input type="text" name="card_name" required placeholder="Name on card">
        </label>
        <label>Card number
            <input type="text" name="card_number" required inputmode="numeric" placeholder="1234 5678 9012 3456" maxlength="19">
        </label>
        <div class="pay-row">
            <label>Expiry
                <input type="text" name="card_expiry" required placeholder="MM/YY" maxlength="5">
            </label>
            <label>CVC
                <input type="text" name="card_cvc" required inputmode="numeric" placeholder="123" maxlength="4">
            </label>
        </div>
        <div class="pay-actions">
            <a class="btn small" href="book.php?showtime=<?= (int) $show['showtimeID'] ?>">Back to seats</a>
            <button class="btn" type="submit">Pay <?= $total ?> kr</button>
        </div>
        <p class="muted pay-note">Your card is charged once you confirm.</p>
    </form>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
