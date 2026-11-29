<?php
// Admin-only month calendar for creating and reviewing cinema showtimes.
// The calendar and day list are the includes/showtime_*.php components.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\AdminController;

extract($container->get(AdminController::class)->showtimes());
require dirname(__DIR__) . '/includes/header.php';
?>
<header class="content-heading showtime-heading">
    <p class="eyebrow">PIXEL CINEMA &bull; ADMIN CONTROL ROOM</p>
    <h1>SHOWTIME CALENDAR</h1>
    <p>Pick a day, see what is playing, and schedule a new screening.</p>
    <p><a href="admin.php">Back to Admin</a></p>
</header>

<div class="showtime-layout">
<?php require dirname(__DIR__) . '/includes/showtime_calendar.php'; ?>

<div class="showtime-side">
<?php require dirname(__DIR__) . '/includes/showtime_day_panel.php'; ?>

<section class="panel showtime-form-panel" id="add-showtime">
    <div class="showtime-form-heading">
        <span class="showtime-form-icon" aria-hidden="true">&#9733;</span>
        <div>
            <p class="eyebrow">SCHEDULE A SCREENING</p>
            <h2>ADD SHOWTIME</h2>
        </div>
    </div>
    <?php if (!$movies || !$theaters): ?>
        <p class="muted">Add at least one movie and one theater before scheduling a showtime.</p>
    <?php else: ?>
    <form method="post" class="showtime-form">
        <?= $csrf->field() ?>
        <label>Movie
            <select name="movieID" required>
                <option value="">Choose a movie</option>
                <?php foreach ($movies as $movie): ?>
                <option value="<?= (int) $movie['movieID'] ?>"><?= e($movie['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Theater
            <select name="theaterID" required>
                <option value="">Choose a theater</option>
                <?php foreach ($theaters as $theater): ?>
                <option value="<?= (int) $theater['theaterID'] ?>"><?= e($theater['name'] . ' - ' . $theater['city']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <input type="hidden" name="show_date" value="<?= e($selectedKey) ?>" data-show-date>
        <div class="showtime-form-date">
            <span>Date</span>
            <strong data-show-date-label><?= e($selectedDay->format('D, M j Y')) ?></strong>
        </div>
        <label>Start time
            <input type="time" name="show_time" value="18:00" required>
            <span class="time-presets">
                <?php foreach ($timePresets as $preset): ?>
                <button class="time-chip" type="button" data-time="<?= $preset ?>"><?= $preset ?></button>
                <?php endforeach; ?>
            </span>
        </label>
        <label>Ticket price (kr)
            <input type="number" name="price" value="90" min="1" step="1" required>
        </label>
        <button class="btn showtime-submit" type="submit">Add to calendar</button>
    </form>
    <?php endif; ?>
</section>
</div>
</div>
<script src="../styling/admin_showtimes.js" defer></script>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
