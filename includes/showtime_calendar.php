<?php
// Month calendar for the admin showtime page: month/year navigation and a day grid.
// Expects: $today, $monthStart, $gridStart, $gridEnd, $selectedKey, $showsByDate,
// $monthNames, $monthQuery, $dayQuery, $movieHue (all prepared by AdminController::showtimes()).
?>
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
