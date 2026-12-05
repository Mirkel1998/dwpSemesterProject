<?php
// CLI-only, repeatable setup for the weekly leaderboard snapshots.
// Each finished week (Monday-Sunday) the top XP earners are stored here, so the
// "last week's champions" survive even though users' total XP is never reset.
// username is copied on purpose: the snapshot keeps its name if the account is later deleted.
// Run with: /Applications/XAMPP/bin/php db/migrations/migrate_weekly_leaderboard.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

require dirname(__DIR__, 2) . '/src/autoload.php';
$pdo = App\Core\Database::fromConfigFile();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS weekly_leaderboard (
        snapshotID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        week_start DATE NOT NULL,
        rank_position INT NOT NULL,
        userID INT NULL,
        username VARCHAR(20) NOT NULL,
        xp_earned INT NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY one_rank_per_week (week_start, rank_position),
        CONSTRAINT weekly_leaderboard_user
            FOREIGN KEY (userID) REFERENCES users(userID) ON DELETE SET NULL
    ) ENGINE=InnoDB"
);

echo "Weekly leaderboard storage is ready.\n";
