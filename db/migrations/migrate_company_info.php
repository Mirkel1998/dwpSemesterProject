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

// A single row (companyID = 1) holds the presentation text; edit it with SQL to change the copy.
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS company_info (
        companyID TINYINT NOT NULL PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        tagline VARCHAR(150) NOT NULL,
        about TEXT NOT NULL,
        email VARCHAR(255) NOT NULL,
        opening_hours VARCHAR(150) NOT NULL
    ) ENGINE=InnoDB"
);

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
