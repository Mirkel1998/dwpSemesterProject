<?php

namespace App\Repository;

use PDO;

// Persistence for showtimes and the theaters they run in.
final class ShowtimeRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findBookable(?int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.showtimeID, s.starts_at, s.price, m.title, t.name, t.city, t.seat_rows, t.seats_per_row
             FROM showtimes s
             JOIN movies m ON m.movieID = s.movieID
             JOIN theaters t ON t.theaterID = s.theaterID
             WHERE s.showtimeID = ? AND s.starts_at > NOW()'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function upcomingForMovie(int $movieId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT showtimeID, starts_at, price, theater_name AS name, city, capacity, seats_taken AS taken
             FROM v_showtime_availability
             WHERE movieID = ? AND starts_at > NOW()
             ORDER BY starts_at'
        );
        $stmt->execute([$movieId]);
        return $stmt->fetchAll();
    }

    // Showtimes that start later today, with seats left, for the front page.
    public function upcomingToday(): array
    {
        return $this->pdo->query(
            'SELECT showtimeID, movieID, title, theater_name, city, starts_at, price, seats_left
             FROM v_showtime_availability
             WHERE starts_at > NOW() AND starts_at < CURDATE() + INTERVAL 1 DAY
             ORDER BY starts_at, theater_name'
        )->fetchAll();
    }

    // Showtimes in [from, to) with booked-seat counts, for the admin calendar.
    public function inRange(string $from, string $to): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT showtimeID, movieID, theaterID, starts_at, price, title, theater_name, city,
                    seats_taken AS booked_seats
             FROM v_showtime_availability
             WHERE starts_at >= ? AND starts_at < ?
             ORDER BY starts_at, theater_name, title'
        );
        $stmt->execute([$from, $to]);
        return $stmt->fetchAll();
    }

    public function theaterOptions(): array
    {
        return $this->pdo->query('SELECT theaterID, name, city FROM theaters ORDER BY name')->fetchAll();
    }

    // Reports whether the movie and theater exist and the start time is in the future.
    public function checkScheduling(int $movieId, int $theaterId, string $startsAt): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                EXISTS(SELECT 1 FROM movies WHERE movieID = ?) AS movie_exists,
                EXISTS(SELECT 1 FROM theaters WHERE theaterID = ?) AS theater_exists,
                (? > NOW()) AS is_future'
        );
        $stmt->execute([$movieId, $theaterId, $startsAt]);
        return $stmt->fetch();
    }

    // True when the theater already has a showtime at that time (ignoring $exceptId when editing).
    public function hasConflict(int $theaterId, string $startsAt, int $exceptId = 0): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM showtimes WHERE theaterID = ? AND starts_at = ? AND showtimeID <> ? LIMIT 1'
        );
        $stmt->execute([$theaterId, $startsAt, $exceptId]);
        return (bool) $stmt->fetchColumn();
    }

    // One showtime for the admin editor, with how many seats are already booked.
    public function findForAdmin(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.showtimeID, s.movieID, s.theaterID, s.starts_at, s.price,
                    (SELECT COUNT(*) FROM bookings b WHERE b.showtimeID = s.showtimeID) AS booked_seats
             FROM showtimes s WHERE s.showtimeID = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function update(int $id, int $movieId, int $theaterId, string $startsAt, int $price): void
    {
        $this->pdo->prepare('UPDATE showtimes SET movieID = ?, theaterID = ?, starts_at = ?, price = ? WHERE showtimeID = ?')
            ->execute([$movieId, $theaterId, $startsAt, $price, $id]);
    }

    public function updatePrice(int $id, int $price): void
    {
        $this->pdo->prepare('UPDATE showtimes SET price = ? WHERE showtimeID = ?')->execute([$price, $id]);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM showtimes WHERE showtimeID = ?')->execute([$id]);
    }

    public function create(int $movieId, int $theaterId, string $startsAt, int $price): void
    {
        $this->pdo->prepare('INSERT INTO showtimes (movieID, theaterID, starts_at, price) VALUES (?, ?, ?, ?)')
            ->execute([$movieId, $theaterId, $startsAt, $price]);
    }

    // Removes showtimes that already started and have no bookings; booked ones stay
    // because tickets and booking history depend on them. Returns the rows deleted.
    public function deletePastUnbooked(): int
    {
        return $this->pdo->exec(
            'DELETE FROM showtimes
             WHERE starts_at < NOW()
               AND NOT EXISTS (SELECT 1 FROM bookings b WHERE b.showtimeID = showtimes.showtimeID)'
        );
    }
}
