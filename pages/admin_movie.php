<?php
// Admin-only form to add a movie or edit an existing one (title, release date, rating, genres).
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\AdminController;

extract($container->get(AdminController::class)->editMovie());
require dirname(__DIR__) . '/includes/header.php';
?>
<header class="content-heading">
    <p class="eyebrow">PIXEL CINEMA &bull; ADMIN</p>
    <h1><?= $editing ? 'EDIT MOVIE' : 'NEW MOVIE' ?></h1>
    <p><a href="admin_movies.php">Back to movies</a></p>
</header>
<?php foreach ($errors as $err): ?><div class="flash error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" class="panel narrow">
    <?= $csrf->field() ?>
    <?php if ($id): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>
    <label>Title <input name="title" value="<?= e($form['title']) ?>" required maxlength="255"></label>
    <label>Release date <input type="date" name="release_date" value="<?= e($form['release_date']) ?>" required></label>
    <label>Rating (0-10, optional) <input type="number" name="rating" value="<?= e($form['rating']) ?>" min="0" max="10" step="0.1"></label>
    <fieldset class="genre-checks">
        <legend>Genres</legend>
        <?php foreach ($genres as $g): ?>
        <label><input type="checkbox" name="genres[]" value="<?= (int) $g['genreID'] ?>" <?= in_array((int) $g['genreID'], $form['genres'], true) ? 'checked' : '' ?>> <?= e($g['genreName']) ?></label>
        <?php endforeach; ?>
    </fieldset>
    <button class="btn" type="submit">Save movie</button>
</form>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
