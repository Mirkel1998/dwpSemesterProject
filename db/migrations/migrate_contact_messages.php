<?php
// Creates the contact_messages table if it is missing.
// Run with: /Applications/XAMPP/bin/php db/migrations/migrate_contact_messages.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

require dirname(__DIR__, 2) . '/src/autoload.php';
$pdo = App\Core\Database::fromConfigFile();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS contact_messages (
        contactID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        userID INT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL,
        subject VARCHAR(150) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('new', 'read') NOT NULL DEFAULT 'new',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY contact_messages_status_created (status, created_at),
        CONSTRAINT contact_messages_user
            FOREIGN KEY (userID) REFERENCES users(userID) ON DELETE SET NULL
    ) ENGINE=InnoDB"
    // ON DELETE SET NULL keeps old messages when a user is deleted.
);

echo "Contact message storage is ready.\n";
