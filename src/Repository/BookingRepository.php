<?php

namespace App\Repository;

use PDO;

// Persistence for seat bookings.
final class BookingRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function forUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT bookingID, title, starts_at, showtimeID, theater_name AS name, city, seat_row, seat_number,
                    price_paid, created_at, booking_ref
             FROM v_booking_details
             WHERE userID = ?
             ORDER BY created_at DESC, bookingID DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    // One booking row with its movie and theater, only if it belongs to the user.
    public function findTicket(int $bookingId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT bookingID, booking_ref, showtimeID, title, starts_at, theater_name AS name, city
             FROM v_booking_details
             WHERE bookingID = ? AND userID = ?'
        );
        $stmt->execute([$bookingId, $userId]);
        return $stmt->fetch() ?: null;
    }

    // Seats bought in the same order share a booking_ref; older rows without
    // a reference only match themselves.
    public function seatsOfTicket(int $userId, array $ticket): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT seat_row, seat_number, price_paid
             FROM bookings
             WHERE userID = ? AND showtimeID = ? AND (booking_ref = ? OR bookingID = ?)
             ORDER BY seat_row, seat_number'
        );
        $stmt->execute([$userId, $ticket['showtimeID'], $ticket['booking_ref'], $ticket['bookingID']]);
        return $stmt->fetchAll();
    }

    // Returns a lookup keyed by "row-number" for seats already booked.
    public function takenSeats(int $showtimeId): array
    {
        $stmt = $this->pdo->prepare('SELECT seat_row, seat_number FROM bookings WHERE showtimeID = ?');
        $stmt->execute([$showtimeId]);
        $taken = [];
        foreach ($stmt as $row) {
            $taken[$row['seat_row'] . '-' . $row['seat_number']] = true;
        }
        return $taken;
    }

    // Inserts one row per [row, number] seat under a shared booking reference.
    public function insertSeats(int $userId, int $showtimeId, string $bookingRef, array $seats, int $price): void
    {
        $insert = $this->pdo->prepare(
            'INSERT INTO bookings (userID, showtimeID, booking_ref, seat_row, seat_number, price_paid)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($seats as [$row, $number]) {
            $insert->execute([$userId, $showtimeId, $bookingRef, $row, $number, $price]);
        }
    }
}
