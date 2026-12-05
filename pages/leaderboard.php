<?php
// Public high-score page: fetch the ten users with the most XP and render
// their rank, level title, and score in the shared site layout.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\ProfileController;
use App\Service\LevelRules;

extract($container->get(ProfileController::class)->leaderboard());
require dirname(__DIR__) . '/includes/header.php';
?>
<h1>HIGH SCORES</h1>
<section class="panel">
    <table>
    <?php foreach ($top as $i => $row): ?>
        <tr>
            <td><?= $i + 1 ?>.</td>
            <td><?= e($row['username']) ?></td>
            <td>LV <?= (int) $row['level'] ?> <span class="muted"><?= e(LevelRules::title((int) $row['level'])) ?></span></td>
            <td><?= (int) $row['xp'] ?> XP</td>
            <td class="muted"><?= (int) $row['seats_booked'] ?> seats &bull; <?= (int) $row['achievements_unlocked'] ?> badges</td>
        </tr>
    <?php endforeach; ?>
    </table>
</section>
<?php if ($weekly): ?>
<?php $weekEnd = date('j M', strtotime($weekStart . ' +6 days')); ?>
<h2>LAST WEEK'S CHAMPIONS</h2>
<p class="muted"><?= e(date('j M', strtotime($weekStart))) ?> &ndash; <?= e($weekEnd) ?> &bull; XP earned that week</p>
<section class="panel">
    <table>
    <?php foreach ($weekly as $row): ?>
        <tr>
            <td><?= (int) $row['rank_position'] ?>.</td>
            <td><?= e($row['username']) ?></td>
            <td>+<?= (int) $row['xp_earned'] ?> XP</td>
        </tr>
    <?php endforeach; ?>
    </table>
</section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
