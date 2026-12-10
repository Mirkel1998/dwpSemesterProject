<?php
// Showtime list for the day picked in the calendar; the page script shows one day at a time.
// Expects: $csrf, $gridStart, $gridEnd, $selectedKey, $showsByDate, $movieHue.
?>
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
                <span class="day-show-actions">
                    <?php if (strtotime($show['starts_at']) > time()): ?>
                    <a class="btn small" href="admin_showtime.php?id=<?= (int) $show['showtimeID'] ?>">Edit</a>
                    <?php endif; ?>
                    <?php if ((int) $show['booked_seats'] === 0): ?>
                    <form method="post" class="inline" onsubmit="return confirm('Delete this showtime?')">
                        <?= $csrf->field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="showtimeID" value="<?= (int) $show['showtimeID'] ?>">
                        <button class="btn small" type="submit">Delete</button>
                    </form>
                    <?php endif; ?>
                </span>
            </li>
            <?php endforeach; ?>
        </ul>
    </details>
    <?php endfor; ?>
</section>
