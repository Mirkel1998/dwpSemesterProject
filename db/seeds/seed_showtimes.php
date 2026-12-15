<?php
// Fills the showtimes table with demo showtimes for the next 2 months.
// Run with: /Applications/XAMPP/bin/php db/seeds/seed_showtimes.php
// Safe to run again, existing showtimes are skipped.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

require dirname(__DIR__, 2) . '/src/autoload.php';
$pdo = App\Core\Database::fromConfigFile();

$movies = $pdo->query('SELECT movieID FROM movies ORDER BY movieID')->fetchAll(PDO::FETCH_COLUMN);
$theaters = $pdo->query('SELECT theaterID FROM theaters ORDER BY theaterID')->fetchAll(PDO::FETCH_COLUMN);

if (!$movies) {
    throw new RuntimeException('Cannot seed showtimes: no movies are in the database.');
}
if (!$theaters) {
    throw new RuntimeException('Cannot seed showtimes: no theaters are in the database.');
}

// Use the database's date so it matches the MySQL timezone.
$today = $pdo->query('SELECT CURDATE()')->fetchColumn();
$firstDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $today);
if (!$firstDate) {
    throw new RuntimeException('Could not read the database calendar date.');
}

// The schedule runs from tomorrow until two months from today.
$lastDate = $firstDate->modify('+2 months');

// Only inserts if the same movie, theater and time doesn't exist yet.
$insert = $pdo->prepare(
    'INSERT INTO showtimes (movieID, theaterID, starts_at, price)
     SELECT ?, ?, ?, 90 FROM DUAL
     WHERE NOT EXISTS (
         SELECT 1 FROM showtimes
         WHERE movieID = ? AND theaterID = ? AND starts_at = ?
     )'
);

$inserted = 0;
// One transaction so a failure doesn't leave half the showtimes added.
$pdo->beginTransaction();
try {
    foreach ($movies as $movieID) {
        $movieID = (int) $movieID;
        // Each movie plays in two theaters, picked from the movie ID with modulo.
        $firstTheaterIndex = $movieID % count($theaters);
        $movieTheaters = array_values(array_unique([
            (int) $theaters[$firstTheaterIndex],
            (int) $theaters[($firstTheaterIndex + 1) % count($theaters)],
        ]));

        // Two showings per day (18:00 and 21:00) in each of its theaters.
        for ($day = $firstDate->modify('+1 day'); $day <= $lastDate; $day = $day->modify('+1 day')) {
            $date = $day->format('Y-m-d');
            foreach ($movieTheaters as $theaterID) {
                foreach (['18:00:00', '21:00:00'] as $time) {
                    $startsAt = $date . ' ' . $time;
                    // Values are passed twice, once for the insert and once for the NOT EXISTS check.
                    $insert->execute([
                        $movieID, $theaterID, $startsAt,
                        $movieID, $theaterID, $startsAt,
                    ]);
                    $inserted += $insert->rowCount();
                }
            }
        }
    }

    $pdo->commit();
} catch (Throwable $error) {
    $pdo->rollBack();
    throw $error;
}

echo "Added $inserted demo showtimes for the next 2 months. Existing showtimes were left unchanged.\n";
