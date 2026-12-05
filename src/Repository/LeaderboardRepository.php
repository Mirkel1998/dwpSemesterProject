<?php

namespace App\Repository;

use PDO;
use PDOException;

// Persistence for the weekly leaderboard snapshots.
final class LeaderboardRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    // Monday of the most recently finished week, using the database's own calendar.
    public function lastFinishedWeekStart(): string
    {
        return (string) $this->pdo->query(
            'SELECT DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) + 7 DAY)'
        )->fetchColumn();
    }

    public function hasSnapshot(string $weekStart): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM weekly_leaderboard WHERE week_start = ? LIMIT 1');
        $stmt->execute([$weekStart]);
        return (bool) $stmt->fetchColumn();
    }

    // Saves the top XP earners of the week starting on $weekStart, ranked by XP gained
    // that week. Returns the number of ranked rows found; an existing snapshot is never overwritten.
    public function saveWeek(string $weekStart, int $limit): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.userID, u.username, SUM(l.amount) AS xp_earned
             FROM xp_log l
             JOIN users u ON u.userID = l.userID
             WHERE l.created_at >= ? AND l.created_at < DATE_ADD(?, INTERVAL 7 DAY)
             GROUP BY u.userID, u.username
             HAVING SUM(l.amount) > 0
             ORDER BY xp_earned DESC, u.userID
             LIMIT ?'
        );
        $stmt->bindValue(1, $weekStart);
        $stmt->bindValue(2, $weekStart);
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $insert = $this->pdo->prepare(
            'INSERT IGNORE INTO weekly_leaderboard (week_start, rank_position, userID, username, xp_earned)
             VALUES (?, ?, ?, ?, ?)'
        );
        $this->pdo->beginTransaction();
        try {
            foreach ($rows as $i => $row) {
                $insert->execute([$weekStart, $i + 1, $row['userID'], $row['username'], $row['xp_earned']]);
            }
            $this->pdo->commit();
        } catch (PDOException $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }
        return count($rows);
    }

    // The most recent saved week with its ranked rows, or [null, []] when none exists yet.
    public function latestSnapshot(): array
    {
        $weekStart = $this->pdo->query('SELECT MAX(week_start) FROM weekly_leaderboard')->fetchColumn();
        if (!$weekStart) {
            return [null, []];
        }

        $stmt = $this->pdo->prepare(
            'SELECT rank_position, username, xp_earned FROM weekly_leaderboard
             WHERE week_start = ? ORDER BY rank_position'
        );
        $stmt->execute([$weekStart]);
        return [$weekStart, $stmt->fetchAll()];
    }
}
