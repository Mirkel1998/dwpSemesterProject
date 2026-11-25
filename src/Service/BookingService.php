<?php

namespace App\Service;

use App\Core\Flash;
use App\Repository\BookingRepository;
use PDO;
use Throwable;

// Booking use case: seat-selection rules, pricing, and the atomic save-and-reward flow.
final class BookingService
{
    public const MAX_SEATS = 8;

    public function __construct(
        private PDO $pdo,
        private BookingRepository $bookings,
        private Gamification $gamification,
        private Flash $flash
    ) {
    }

    // Keep only distinct "row-number" seats that fit the theater layout.
    public static function parseSeats(mixed $submitted, int $rows, int $perRow): array
    {
        $seats = [];
        foreach ((array) $submitted as $raw) {
            if (is_string($raw) && preg_match('/^(\d{1,2})-(\d{1,2})$/', $raw, $m)) {
                $r = (int) $m[1];
                $n = (int) $m[2];
                if ($r >= 1 && $r <= $rows && $n >= 1 && $n <= $perRow) {
                    $seats["$r-$n"] = [$r, $n];
                }
            }
        }
        return $seats;
    }

    // The member's level decides the discount: returns [discount percent, ticket price].
    public function quote(array $show, int $level): array
    {
        $discount = LevelRules::discountPercent($level);
        return [$discount, (int) round($show['price'] * (100 - $discount) / 100)];
    }

    // Validate a seat selection; returns the seats and any error messages.
    public function selectSeats(mixed $submitted, array $show): array
    {
        $seats = self::parseSeats($submitted, (int) $show['seat_rows'], (int) $show['seats_per_row']);
        $errors = [];
        if (!$seats) {
            $errors[] = 'Pick at least one seat.';
        } elseif (count($seats) > self::MAX_SEATS) {
            $errors[] = 'Max ' . self::MAX_SEATS . ' seats per booking.';
        }
        return [array_values($seats), $errors];
    }

    // Saves every seat and awards booking rewards atomically.
    public function book(int $userId, array $show, array $seats, int $price): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->bookings->insertSeats($userId, (int) $show['showtimeID'], bin2hex(random_bytes(16)), $seats, $price);
            $this->gamification->onBooking($userId, count($seats), $show['starts_at']);
            $this->pdo->commit();
        } catch (Throwable $ex) {
            $this->pdo->rollBack();
            // Discard flashes queued by the rolled-back transaction.
            $this->flash->pull();
            throw $ex;
        }
    }
}
