<?php
// Admin-only booking overview, filterable by show date, movie and user.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\AdminController;

extract($container->get(AdminController::class)->bookings());
require dirname(__DIR__) . '/includes/header.php';
?>
<header class="content-heading">
    <p class="eyebrow">PIXEL CINEMA &bull; ADMIN</p>
    <h1>BOOKINGS</h1>
    <p><a href="admin.php">Back to Admin</a></p>
</header>
<section class="panel">
    <form method="get" class="booking-filter">
        <label>From
            <input type="date" name="from" value="<?= e($filters['from'] ?? '') ?>">
        </label>
        <label>To
            <input type="date" name="to" value="<?= e($filters['to'] ?? '') ?>">
        </label>
        <label>Movie
            <select name="movie">
                <option value="">All movies</option>
                <?php foreach ($movies as $movie): ?>
                <option value="<?= (int) $movie['movieID'] ?>" <?= $filters['movie'] === (int) $movie['movieID'] ? 'selected' : '' ?>><?= e($movie['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>User
            <select name="user">
                <option value="">All users</option>
                <?php foreach ($users as $u): ?>
                <option value="<?= (int) $u['userID'] ?>" <?= $filters['user'] === (int) $u['userID'] ? 'selected' : '' ?>><?= e($u['username']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <span class="booking-filter-actions">
            <button class="btn" type="submit">Filter</button>
            <?php if ($filtered): ?><a class="btn" href="admin_bookings.php">Clear</a><?php endif; ?>
        </span>
    </form>
</section>
<section class="panel showtimes-table">
    <?php if (!$bookings): ?>
        <p class="muted">No bookings match these filters.</p>
    <?php else: ?>
    <p class="muted"><?= count($bookings) ?> seat<?= count($bookings) === 1 ? '' : 's' ?> &bull; <?= (int) $total ?> kr total</p>
    <table>
        <thead>
            <tr><th>Ref</th><th>User</th><th>Movie</th><th>Showtime</th><th>Theater</th><th>Seat</th><th>Price</th><th>Booked</th></tr>
        </thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
        <tr>
            <td><?= e($b['booking_ref'] ?? '#' . $b['bookingID']) ?></td>
            <td><?= e($b['username'] ?? 'Deleted user') ?></td>
            <td><?= e($b['title']) ?></td>
            <td><?= e(date('Y-m-d H:i', strtotime($b['starts_at']))) ?></td>
            <td><?= e($b['theater_name'] . ', ' . $b['city']) ?></td>
            <td><?= e(chr(64 + (int) $b['seat_row']) . (int) $b['seat_number']) ?></td>
            <td><?= (int) $b['price_paid'] ?> kr</td>
            <td><?= e(date('Y-m-d H:i', strtotime($b['created_at']))) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
