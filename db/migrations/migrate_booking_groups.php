<?php
// Adds booking_ref to bookings so seats bought in one checkout share a reference.
// Run with: /Applications/XAMPP/bin/php db/migrations/migrate_booking_groups.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

require dirname(__DIR__, 2) . '/src/autoload.php';
$pdo = App\Core\Database::fromConfigFile();

// ALTER TABLE can't skip an existing column, so check first.
$columns = $pdo->query("SHOW COLUMNS FROM bookings LIKE 'booking_ref'")->fetchAll();
if (!$columns) {
    $pdo->exec('ALTER TABLE bookings ADD booking_ref CHAR(32) NULL AFTER showtimeID');
}

$indexes = $pdo->query("SHOW INDEX FROM bookings WHERE Key_name = 'bookings_user_ref'")->fetchAll();
if (!$indexes) {
    $pdo->exec('ALTER TABLE bookings ADD KEY bookings_user_ref (userID, booking_ref)');
}

echo "Booking groups are ready.\n";
