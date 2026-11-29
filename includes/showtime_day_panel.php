<?php
// Showtime list for the day picked in the calendar; the page script shows one day at a time.
// Expects: $gridStart, $gridEnd, $selectedKey, $showsByDate, $movieHue.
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
            </li>
            <?php endforeach; ?>
        </ul>
    </details>
    <?php endfor; ?>
</section>
