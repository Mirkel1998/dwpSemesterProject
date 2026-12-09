<?php
// Admin-only movie list: links to the add/edit form and handles movie deletion.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\AdminController;

extract($container->get(AdminController::class)->movies());
require dirname(__DIR__) . '/includes/header.php';
?>
<header class="content-heading">
    <p class="eyebrow">PIXEL CINEMA &bull; ADMIN</p>
    <h1>MANAGE MOVIES</h1>
    <p><a href="admin.php">Back to Admin</a></p>
</header>
<a class="btn" href="admin_movie.php">+ New movie</a>
<section class="panel">
    <?php if (!$movies): ?>
        <p class="muted">No movies yet.</p>
    <?php else: ?>
    <table>
        <tr><td>Title</td><td>Released</td><td>Rating</td><td>Genres</td><td>Next showing</td><td></td></tr>
        <?php foreach ($movies as $m): ?>
        <tr>
            <td><?= e($m['title']) ?></td>
            <td><?= e(substr((string) $m['release_date'], 0, 10)) ?></td>
            <td><?= $m['rating'] !== null ? e(number_format((float) $m['rating'], 1)) : '–' ?></td>
            <td><?= e($m['genres'] ?? '') ?></td>
            <td><?= $m['next_show'] ? e(date('D j M, H:i', strtotime($m['next_show']))) : '–' ?></td>
            <td>
                <a class="btn small" href="admin_movie.php?id=<?= (int) $m['movieID'] ?>">Edit</a>
                <form method="post" class="inline" onsubmit="return confirm('Delete this movie and all its showtimes?')">
                    <?= $csrf->field() ?>
                    <input type="hidden" name="movieID" value="<?= (int) $m['movieID'] ?>">
                    <button class="btn small" type="submit">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
