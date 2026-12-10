<?php
// Admin-only editor for one showtime. Once seats are booked only the ticket price can change.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\AdminController;

extract($container->get(AdminController::class)->editShowtime());
require dirname(__DIR__) . '/includes/header.php';
?>
<header class="content-heading">
    <p class="eyebrow">PIXEL CINEMA &bull; ADMIN</p>
    <h1>EDIT SHOWTIME</h1>
    <p><a href="admin_showtimes.php?day=<?= e(substr($show['starts_at'], 0, 10)) ?>">Back to calendar</a></p>
</header>
<?php foreach ($errors as $err): ?><div class="flash error"><?= e($err) ?></div><?php endforeach; ?>
<?php if ($started): ?>
<p class="muted">This showtime has already started and cannot be edited.</p>
<?php else: ?>
<?php if ($locked): ?>
<p class="muted"><?= (int) $show['booked_seats'] ?> seat(s) are already booked, so only the ticket price can be changed.</p>
<?php endif; ?>
<form method="post" class="panel narrow">
    <?= $csrf->field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <label>Movie
        <select name="movieID" required <?= $locked ? 'disabled' : '' ?>>
            <?php foreach ($movies as $movie): ?>
            <option value="<?= (int) $movie['movieID'] ?>" <?= (int) $form['movieID'] === (int) $movie['movieID'] ? 'selected' : '' ?>><?= e($movie['title']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Theater
        <select name="theaterID" required <?= $locked ? 'disabled' : '' ?>>
            <?php foreach ($theaters as $theater): ?>
            <option value="<?= (int) $theater['theaterID'] ?>" <?= (int) $form['theaterID'] === (int) $theater['theaterID'] ? 'selected' : '' ?>><?= e($theater['name'] . ' - ' . $theater['city']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Date <input type="date" name="show_date" value="<?= e((string) $form['show_date']) ?>" required <?= $locked ? 'disabled' : '' ?>></label>
    <label>Start time <input type="time" name="show_time" value="<?= e((string) $form['show_time']) ?>" required <?= $locked ? 'disabled' : '' ?>></label>
    <label>Ticket price (kr) <input type="number" name="price" value="<?= e((string) $form['price']) ?>" min="1" step="1" required></label>
    <button class="btn" type="submit">Save showtime</button>
</form>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
