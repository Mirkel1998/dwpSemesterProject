<?php
// CLI-only, repeatable setup for the company presentation shown on the home page.
// Run with: /Applications/XAMPP/bin/php db/migrations/migrate_company_info.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

require dirname(__DIR__, 2) . '/src/autoload.php';
$pdo = App\Core\Database::fromConfigFile();

// A single row (companyID = 1) holds the presentation text; admins edit it in Admin → Company info.
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS company_info (
        companyID TINYINT NOT NULL PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        tagline VARCHAR(150) NOT NULL,
        about TEXT NOT NULL,
        email VARCHAR(255) NOT NULL,
        phone VARCHAR(30) NOT NULL DEFAULT '',
        address VARCHAR(200) NOT NULL DEFAULT '',
        opening_hours VARCHAR(150) NOT NULL
    ) ENGINE=InnoDB"
);

// Databases created by an earlier version of this migration lack the phone and address columns.
foreach (['phone' => 'VARCHAR(30)', 'address' => 'VARCHAR(200)'] as $column => $type) {
    $exists = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'company_info' AND COLUMN_NAME = '$column'"
    )->fetchColumn();
    if (!$exists) {
        $pdo->exec("ALTER TABLE company_info ADD COLUMN $column $type NOT NULL DEFAULT '' AFTER email");
    }
}

$pdo->prepare(
    'INSERT IGNORE INTO company_info (companyID, name, tagline, about, email, opening_hours)
     VALUES (1, ?, ?, ?, ?, ?)'
)->execute([
    'Pixel Cinema',
    'Your neighborhood picture house',
    "Pixel Cinema is a small, independent cinema chain with a big love for movies and games.\n"
    . "We show new releases and fan favorites in cozy theaters across Denmark, with seats you pick yourself "
    . "and a little reward for every visit: earn XP, level up, and unlock member discounts.",
    'hello@pixelcinema.example',
    'Daily 12:00 - 23:00',
]);

echo "Company information is ready.\n";
