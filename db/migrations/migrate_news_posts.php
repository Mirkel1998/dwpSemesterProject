<?php
// CLI-only, repeatable setup for the admin-managed news module.
// Run with: /Applications/XAMPP/bin/php db/migrations/migrate_news_posts.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

require dirname(__DIR__, 2) . '/src/autoload.php';
$pdo = App\Core\Database::fromConfigFile();

// image_path is the stored file name inside assets/uploads/news/ (NULL = no image).
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS news_posts (
        newsID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(150) NOT NULL,
        body TEXT NOT NULL,
        image_path VARCHAR(100) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY news_posts_created (created_at)
    ) ENGINE=InnoDB"
);

echo "News storage is ready.\n";
