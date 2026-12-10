<?php

namespace App\Service;

use App\Core\ScheduledTask;
use App\Repository\ShowtimeRepository;
use DateTimeImmutable;
use PDOException;

// Admin scheduling rules and the month-calendar date maths for showtimes.
final class ShowtimeService
{
    public function __construct(private ShowtimeRepository $showtimes, private ScheduledTask $tasks)
    {
    }

    // Automatic housekeeping: deletes past, unbooked showtimes once a day.
    public function cleanupPastShowtimes(): void
    {
        $this->tasks->runDaily('showtime_cleanup', fn () => $this->showtimes->deletePastUnbooked());
    }

    // Strictly parse a date string; null when malformed or not a real date.
    public static function parseDate(mixed $value, string $format): ?DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $date->format($format) !== $value) {
            return null;
        }
        return $date;
    }

    // Work out which month grid and selected day the calendar should show.
    // Returns [month start, month end, grid start (Monday), grid end (Sunday), selected day].
    public function period(mixed $day, mixed $month): array
    {
        $today = new DateTimeImmutable('today');
        $selectedDay = self::parseDate($day, 'Y-m-d');
        $requestedMonth = self::parseDate($month, 'Y-m');
        if ($selectedDay) {
            $monthStart = $selectedDay->modify('first day of this month');
        } else {
            $monthStart = $requestedMonth ?? $today->modify('first day of this month');
            $selectedDay = $monthStart->format('Y-m') === $today->format('Y-m') ? $today : $monthStart;
        }

        $monthEnd = $monthStart->modify('last day of this month');
        return [$monthStart, $monthEnd, $monthStart->modify('monday this week'), $monthEnd->modify('sunday this week'), $selectedDay];
    }

    // Showtimes in the visible grid, grouped by "Y-m-d" date.
    public function showsByDate(DateTimeImmutable $gridStart, DateTimeImmutable $gridEnd): array
    {
        $shows = $this->showtimes->inRange(
            $gridStart->format('Y-m-d') . ' 00:00:00',
            $gridEnd->modify('+1 day')->format('Y-m-d') . ' 00:00:00'
        );

        $byDate = [];
        foreach ($shows as $show) {
            $byDate[substr($show['starts_at'], 0, 10)][] = $show;
        }
        return $byDate;
    }

    // Validate and add a showtime. Returns [error messages, parsed start time or null];
    // no errors means the showtime was added.
    public function create(mixed $movieId, mixed $theaterId, mixed $price, string $date, string $time): array
    {
        [$errors, $parsed, $values] = $this->validate($movieId, $theaterId, $price, $date, $time, 0);
        if ($errors) {
            return [$errors, $parsed];
        }

        try {
            $this->showtimes->create($values['movieId'], $values['theaterId'], $values['startsAt'], $values['price']);
            return [[], $parsed];
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return [['Could not add the showtime. Please try again.'], $parsed];
        }
    }

    // Validate and update a future showtime. Once seats are booked only the price can change,
    // so existing tickets keep pointing at the movie, theater and time they were bought for.
    // Returns [error messages, parsed start time or null].
    public function update(int $id, mixed $movieId, mixed $theaterId, mixed $price, string $date, string $time): array
    {
        $current = $this->showtimes->findForAdmin($id);
        if (!$current) {
            return [['Showtime not found.'], null];
        }
        if (strtotime($current['starts_at']) <= time()) {
            return [['This showtime has already started and cannot be edited.'], null];
        }

        try {
            if ((int) $current['booked_seats'] > 0) {
                $newPrice = filter_var($price, FILTER_VALIDATE_INT);
                if (!$newPrice || $newPrice < 1) {
                    return [['Enter a ticket price greater than zero.'], null];
                }
                $this->showtimes->updatePrice($id, $newPrice);
                return [[], new DateTimeImmutable($current['starts_at'])];
            }

            [$errors, $parsed, $values] = $this->validate($movieId, $theaterId, $price, $date, $time, $id);
            if ($errors) {
                return [$errors, $parsed];
            }
            $this->showtimes->update($id, $values['movieId'], $values['theaterId'], $values['startsAt'], $values['price']);
            return [[], $parsed];
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return [['Could not update the showtime. Please try again.'], null];
        }
    }

    // Returns an error message, or null when the showtime was deleted. Booked showtimes are kept.
    public function delete(?int $id): ?string
    {
        $current = $id ? $this->showtimes->findForAdmin($id) : null;
        if (!$current) {
            return 'Showtime not found.';
        }
        if ((int) $current['booked_seats'] > 0) {
            return 'This showtime has bookings and cannot be deleted.';
        }

        try {
            $this->showtimes->delete($id);
            return null;
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return 'Could not delete the showtime.';
        }
    }

    // Shared form rules. Returns [errors, parsed start time or null, cleaned values].
    private function validate(mixed $movieId, mixed $theaterId, mixed $price, string $date, string $time, int $exceptId): array
    {
        $movieId = filter_var($movieId, FILTER_VALIDATE_INT);
        $theaterId = filter_var($theaterId, FILTER_VALIDATE_INT);
        $price = filter_var($price, FILTER_VALIDATE_INT);

        $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i', "$date $time");
        $startErrors = DateTimeImmutable::getLastErrors();
        $validStart = $start
            && (!$startErrors || ($startErrors['warning_count'] === 0 && $startErrors['error_count'] === 0))
            && $start->format('Y-m-d H:i') === "$date $time";
        $startsAt = $validStart ? $start->format('Y-m-d H:i:s') : '';
        $parsed = $validStart ? $start : null;

        $errors = [];
        if (!$movieId || !$theaterId || !$price || $price < 1) {
            $errors[] = 'Choose a movie and theater, and enter a ticket price greater than zero.';
        }
        if (!$validStart) {
            $errors[] = 'Choose a valid showtime date and time.';
        }
        if ($errors) {
            return [$errors, $parsed, []];
        }

        try {
            $checks = $this->showtimes->checkScheduling($movieId, $theaterId, $startsAt);
            if (!(int) $checks['movie_exists'] || !(int) $checks['theater_exists']) {
                $errors[] = 'The selected movie or theater is no longer available.';
            } elseif (!(int) $checks['is_future']) {
                $errors[] = 'Showtimes must be scheduled in the future.';
            } elseif ($this->showtimes->hasConflict($theaterId, $startsAt, $exceptId)) {
                $errors[] = 'That theater already has a showtime at this date and time.';
            }
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $errors[] = 'Could not check the schedule. Please try again.';
        }

        return [$errors, $parsed, compact('movieId', 'theaterId', 'price', 'startsAt')];
    }
}
