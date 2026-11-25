<?php
// Admin-only month calendar for creating and reviewing cinema showtimes.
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
<section class="panel datepicker" aria-label="Pick a date">
    <div class="datepicker-header">
        <a class="datepicker-nav" href="<?= e($monthQuery($monthStart->modify('-1 month'))) ?>" aria-label="Previous month">&lsaquo;</a>
        <form method="get" class="datepicker-jump">
            <label class="visually-hidden" for="picker-month">Month</label>
            <select id="picker-month" name="m" data-picker-month>
                <?php foreach ($monthNames as $num => $name): ?>
                <option value="<?= $num ?>" <?= (int) $monthStart->format('n') === $num ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="visually-hidden" for="picker-year">Year</label>
            <select id="picker-year" name="y" data-picker-year>
                <?php for ($yr = (int) $today->format('Y') - 1; $yr <= (int) $today->format('Y') + 3; $yr++): ?>
                <option value="<?= $yr ?>" <?= (int) $monthStart->format('Y') === $yr ? 'selected' : '' ?>><?= $yr ?></option>
                <?php endfor; ?>
            </select>
        </form>
        <a class="datepicker-nav" href="<?= e($monthQuery($monthStart->modify('+1 month'))) ?>" aria-label="Next month">&rsaquo;</a>
    </div>

    <div class="datepicker-weekdays" aria-hidden="true">
        <?php foreach (['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'] as $wd): ?><span><?= $wd ?></span><?php endforeach; ?>
    </div>

    <div class="datepicker-grid">
        <?php for ($cursor = $gridStart; $cursor <= $gridEnd; $cursor = $cursor->modify('+1 day')):
            $key = $cursor->format('Y-m-d');
            $dayShows = $showsByDate[$key] ?? [];
            $classes = ['datepicker-day'];
            if ($cursor->format('Y-m') !== $monthStart->format('Y-m')) { $classes[] = 'is-outside'; }
            if ($key === $today->format('Y-m-d')) { $classes[] = 'is-today'; }
            if ($key === $selectedKey) { $classes[] = 'is-selected'; }
            if ($dayShows) { $classes[] = 'has-shows'; }
        ?>
        <button type="button" class="<?= e(implode(' ', $classes)) ?>" data-day="<?= e($key) ?>"
                aria-pressed="<?= $key === $selectedKey ? 'true' : 'false' ?>"
                aria-label="<?= e($cursor->format('l, F j')) ?>, <?= count($dayShows) ?> showtime(s)">
            <span class="datepicker-number"><?= e($cursor->format('j')) ?></span>
            <span class="datepicker-dots" aria-hidden="true">
                <?php foreach (array_slice($dayShows, 0, 4) as $dot): ?><i style="--event-hue: <?= $movieHue((int) $dot['movieID']) ?>"></i><?php endforeach; ?>
            </span>
        </button>
        <?php endfor; ?>
    </div>

    <div class="datepicker-footer">
        <a class="btn small" href="<?= e($dayQuery($today)) ?>">Today</a>
        <span class="muted"><span class="datepicker-legend" aria-hidden="true"></span> has showtimes</span>
    </div>
</section>

<div class="showtime-side">
<section class="panel day-panel" aria-live="polite">
    <?php for ($cursor = $gridStart; $cursor <= $gridEnd; $cursor = $cursor->modify('+1 day')):
        $key = $cursor->format('Y-m-d');
        $dayShows = $showsByDate[$key] ?? []; ?>
    <details class="day-detail" data-day-panel="<?= e($key) ?>" <?= $key === $selectedKey ? '' : 'hidden' ?>>
        <summary class="day-detail-summary">
            <div>
                <span class="eyebrow"><?= e(strtoupper($cursor->format('l'))) ?></span>
                <h2><?= e($cursor->format('F j, Y')) ?></h2>
            </div>
            <span class="day-detail-count"><?= count($dayShows) ?> showtime<?= count($dayShows) === 1 ? '' : 's' ?></span>
        </summary>
        <?php if (!$dayShows): ?>
            <p class="day-empty">No showtimes yet. Add the first one below.</p>
        <?php endif; ?>
        <ul class="day-list">
            <?php foreach ($dayShows as $show): ?>
            <li class="day-show" style="--event-hue: <?= $movieHue((int) $show['movieID']) ?>">
                <time datetime="<?= e(date('c', strtotime($show['starts_at']))) ?>"><?= e(date('H:i', strtotime($show['starts_at']))) ?></time>
                <div>
                    <strong><?= e($show['title']) ?></strong>
                    <span><?= e($show['theater_name']) ?> &bull; <?= e($show['city']) ?></span>
                </div>
                <span class="day-show-meta"><?= (int) $show['price'] ?> kr<br><?= (int) $show['booked_seats'] ?> booked</span>
            </li>
            <?php endforeach; ?>
        </ul>
    </details>
    <?php endfor; ?>
</section>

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
