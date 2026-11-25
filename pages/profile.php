<?php
// Signed-in account page: process email/password changes, then load the user's
// progress, achievements, tickets, and recent XP history for display.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\ProfileController;
use App\Service\LevelRules;

extract($container->get(ProfileController::class)->profile());
require dirname(__DIR__) . '/includes/header.php';
?>
<?php if ($ticketsOnly): ?>
<header class="ticket-page-heading">
    <p class="eyebrow">PIXEL CINEMA &bull; BOOKING CONFIRMED</p>
    <div class="ticket-user">
        <h1><?= e($user['username']) ?></h1>
        <span class="ticket-level">LEVEL <?= $lvl ?> &bull; <?= e(LevelRules::title($lvl)) ?></span>
    </div>
</header>
<section class="panel my-tickets-panel">
    <h2>MY TICKETS</h2>
    <?php if (!$bookings): ?>
        <p>No tickets yet. <a href="index.php">Browse films</a></p>
    <?php else: ?>
    <div class="ticket-list">
        <?php foreach ($bookings as $b): ?>
        <?php
            $isNewestTicket = $newestBookingRef !== null
                ? $b['booking_ref'] === $newestBookingRef
                : ($b['booking_ref'] === null
                    && $b['created_at'] === $newestBookingTime
                    && (int) $b['showtimeID'] === $newestShowtimeId);
        ?>
        <a class="cinema-ticket <?= $isNewestTicket ? 'is-newest' : '' ?>" href="ticket.php?id=<?= (int) $b['bookingID'] ?>">
            <div class="cinema-ticket-main">
                <?php if ($isNewestTicket): ?><span class="newest-ticket-label">NEWEST BOOKING</span><?php endif; ?>
                <h3><?= e($b['title']) ?></h3>
                <p><?= e($b['name']) ?> &bull; <?= e($b['city']) ?></p>
                <time datetime="<?= e(date('c', strtotime($b['starts_at']))) ?>"><?= e(date('D j M, H:i', strtotime($b['starts_at']))) ?></time>
                <span class="btn small cinema-ticket-see">See ticket</span>
            </div>
            <div class="cinema-ticket-seat">
                <span>YOUR SEAT</span>
                <strong><?= chr(64 + (int) $b['seat_row']) ?><?= (int) $b['seat_number'] ?></strong>
            </div>
            <div class="cinema-ticket-price"><?= (int) $b['price_paid'] ?> kr</div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
<?php else: ?>
<h1><?= e($user['username']) ?></h1>
<section class="panel">
    <h2>LV <?= $lvl ?> &ndash; <?= e(LevelRules::title($lvl)) ?></h2>
    <div class="xpbar"><span style="width:<?= $pct ?>%"></span></div>
    <p><?= (int) $user['xp'] ?> / <?= $next ?> XP &bull; Login streak: <?= (int) $user['login_streak'] ?> day(s) &bull; Ticket discount: <?= LevelRules::discountPercent($lvl) ?>%</p>
</section>

<section class="panel">
    <details class="collapsible">
        <summary><h2>ACHIEVEMENTS <span class="muted">(<?= count(array_filter($achievements, static fn (array $a): bool => (bool) $a['unlocked_at'])) ?>/<?= count($achievements) ?>)</span></h2></summary>
        <div class="grid small">
        <?php foreach ($achievements as $a): ?>
            <div class="badge <?= $a['unlocked_at'] ? 'on' : 'off' ?>">
                <strong><?= e($a['name']) ?></strong>
                <p><?= e($a['description']) ?></p>
                <p class="muted"><?= $a['unlocked_at'] ? 'UNLOCKED' : 'LOCKED' ?> &bull; +<?= (int) $a['xp_reward'] ?> XP</p>
            </div>
        <?php endforeach; ?>
        </div>
    </details>
</section>

<section class="panel">
    <details class="collapsible">
        <summary><h2>MY TICKETS <span class="muted">(<?= count($bookings) ?>)</span></h2></summary>
        <?php if (!$bookings): ?><p>No tickets yet. <a href="index.php">Pick a movie.</a></p><?php endif; ?>
        <table>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td><a href="ticket.php?id=<?= (int) $b['bookingID'] ?>"><?= e($b['title']) ?></a></td>
                <td><?= e(date('D j M, H:i', strtotime($b['starts_at']))) ?></td>
                <td><?= e($b['name']) ?>, <?= e($b['city']) ?></td>
                <td>Seat <?= chr(64 + (int) $b['seat_row']) . (int) $b['seat_number'] ?></td>
                <td><?= (int) $b['price_paid'] ?> kr</td>
                <td><a class="btn small" href="ticket.php?id=<?= (int) $b['bookingID'] ?>">See ticket</a></td>
            </tr>
        <?php endforeach; ?>
        </table>
    </details>
</section>

<section class="panel">
    <details class="collapsible">
        <summary><h2>XP LOG <span class="muted">(<?= count($log) ?>)</span></h2></summary>
        <table>
        <?php foreach ($log as $l): ?>
            <tr><td>+<?= (int) $l['amount'] ?> XP</td><td><?= e($l['reason']) ?></td><td class="muted"><?= e($l['created_at']) ?></td></tr>
        <?php endforeach; ?>
        </table>
    </details>
</section>
<section class="panel">
    <h2>ACCOUNT SETTINGS</h2>
    <?php foreach ($settingsErrors as $err): ?><div class="flash error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" class="narrow">
        <?= $csrf->field() ?>
        <label>Email <input type="email" name="email" value="<?= e($currentEmail) ?>" required></label>
        <label>New password <input type="password" name="password" minlength="8" placeholder="blank = keep"></label>
        <label>Current password <input type="password" name="current_password" required></label>
        <button class="btn" type="submit">Save</button>
    </form>
</section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
