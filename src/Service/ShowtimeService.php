<?php

namespace App\Service;

use App\Repository\ShowtimeRepository;
use DateTimeImmutable;
use PDOException;

// Admin scheduling rules and the month-calendar date maths for showtimes.
final class ShowtimeService
{
    private const CLEANUP_INTERVAL = 86400;

    public function __construct(private ShowtimeRepository $showtimes)
    {
    }

    // Automatic housekeeping: deletes past, unbooked showtimes at most once a day.
    // The marker file's modified time records the last run, so no extra table is needed.
    // Failures are logged only, so a cleanup problem never breaks the page.
    public function cleanupPastShowtimes(): void
    {
        $marker = sys_get_temp_dir() . '/pixel_cinema_showtime_cleanup';
        if (is_file($marker) && time() - (int) filemtime($marker) < self::CLEANUP_INTERVAL) {
            return;
        }

        // Touch first so simultaneous requests don't all run the cleanup.
        @touch($marker);
        try {
            $this->showtimes->deletePastUnbooked();
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
        }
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
            return [$errors, $parsed];
        }

        try {
            $checks = $this->showtimes->checkScheduling($movieId, $theaterId, $startsAt);
            if (!(int) $checks['movie_exists'] || !(int) $checks['theater_exists']) {
                return [['The selected movie or theater is no longer available.'], $parsed];
            }
            if (!(int) $checks['is_future']) {
                return [['Showtimes must be scheduled in the future.'], $parsed];
            }
            if ($this->showtimes->hasConflict($theaterId, $startsAt)) {
                return [['That theater already has a showtime at this date and time.'], $parsed];
            }

            $this->showtimes->create($movieId, $theaterId, $startsAt, $price);
            return [[], $parsed];
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return [['Could not add the showtime. Please try again.'], $parsed];
        }
    }
}
