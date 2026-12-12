<?php
// Admin dashboard: require administrator access, list user accounts, and
// handle account deletion requests before rendering the user-management table.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\AdminController;

extract($container->get(AdminController::class)->dashboard());
require dirname(__DIR__) . '/includes/header.php';
?>
<h1>ADMIN PANEL</h1>
<a class="btn" href="admin_user.php">+ New user</a>
<a class="btn" href="contact_messages.php">Contact messages</a>
<a class="btn" href="admin_bookings.php">Bookings</a>
<a class="btn" href="admin_movies.php">Manage movies</a>
<a class="btn" href="admin_showtimes.php">Manage showtimes</a>
<a class="btn" href="admin_news.php">Manage news</a>
<a class="btn" href="admin_company.php">Company info</a>
<section class="panel">
    <table>
        <tr><td>ID</td><td>User</td><td>Email</td><td>Role</td><td>LV / XP</td><td></td></tr>
        <?php foreach ($users as $u): ?>
        <tr>
            <td><?= (int) $u['userID'] ?></td>
            <td><?= e($u['username']) ?></td>
            <td><?= e($u['email']) ?></td>
            <td><?= e($u['role']) ?></td>
            <td><?= (int) $u['level'] ?> / <?= (int) $u['xp'] ?></td>
            <td>
                <a class="btn small" href="admin_user.php?id=<?= (int) $u['userID'] ?>">Edit</a>
                <?php if ((int) $u['userID'] !== (int) $admin['userID']): ?>
                <form method="post" class="inline" onsubmit="return confirm('Delete this user and all their bookings?')">
                    <?= $csrf->field() ?>
                    <input type="hidden" name="userID" value="<?= (int) $u['userID'] ?>">
                    <button class="btn small" type="submit">Delete</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
