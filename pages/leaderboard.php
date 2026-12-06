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
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
