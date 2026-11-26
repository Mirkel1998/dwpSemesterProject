<?php
// Admin-only news manager: publish a post with an optional image for the home page, or delete one.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\AdminController;

extract($container->get(AdminController::class)->news());
require dirname(__DIR__) . '/includes/header.php';
?>
<header class="content-heading">
    <p class="eyebrow">PIXEL CINEMA &bull; ADMIN</p>
    <h1>MANAGE NEWS</h1>
    <p><a href="admin.php">Back to Admin</a></p>
</header>
<?php foreach ($errors as $err): ?><div class="flash error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="panel narrow">
    <?= $csrf->field() ?>
    <label>Headline <input name="title" value="<?= e($form['title']) ?>" required minlength="3" maxlength="150"></label>
    <label>Text <textarea name="body" rows="5" required minlength="10" maxlength="5000"><?= e($form['body']) ?></textarea></label>
    <label>Image (optional) <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp"></label>
    <p class="muted">JPG, PNG, GIF or WebP. Landscape (4:3 to 21:9), at least 600x300 px, max 4000 px per side, max 3 MB.</p>
    <button class="btn" type="submit">Publish</button>
</form>

<section class="panel">
    <?php if (!$posts): ?>
        <p class="muted">No news posts yet.</p>
    <?php else: ?>
    <table>
        <tr><td>Image</td><td>Headline</td><td>Published</td><td></td></tr>
        <?php foreach ($posts as $post): ?>
        <tr>
            <td><?php if ($post['image_path']): ?><img class="news-admin-thumb" src="../assets/uploads/news/<?= e($post['image_path']) ?>" alt=""><?php endif; ?></td>
            <td><?= e($post['title']) ?></td>
            <td><?= e(substr((string) $post['created_at'], 0, 10)) ?></td>
            <td>
                <form method="post" class="inline" onsubmit="return confirm('Delete this news post?')">
                    <?= $csrf->field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="newsID" value="<?= (int) $post['newsID'] ?>">
                    <button class="btn small" type="submit">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
