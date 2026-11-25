<?php
// CLI-only, repeatable setup for the database views and triggers.
// Each file in db/views/ and db/triggers/ returns one CREATE statement and is
// named after the object it creates. Views are created first, then triggers.
// Run with: /Applications/XAMPP/bin/php db/migrations/migrate_views_triggers.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

require dirname(__DIR__, 2) . '/src/autoload.php';
$pdo = App\Core\Database::fromConfigFile();

foreach (glob(__DIR__ . '/../views/*.php') as $file) {
    $name = basename($file, '.php');
    $pdo->exec(require $file); // CREATE OR REPLACE VIEW, so re-running is safe
    echo "View ready: $name\n";
}

foreach (glob(__DIR__ . '/../triggers/*.php') as $file) {
    $name = basename($file, '.php');
    // Triggers cannot be replaced in place, so drop the old one first.
    $pdo->exec("DROP TRIGGER IF EXISTS `$name`");
    $pdo->exec(require $file);
    echo "Trigger ready: $name\n";
}
