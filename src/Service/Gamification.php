<?php

namespace App\Service;

use App\Core\Flash;
use PDO;

// Applies XP awards, daily-login, booking, and achievement rewards.
final class Gamification
{
    public function __construct(private PDO $pdo, private Flash $flash)
    {
    }

    public function award(int $userId, int $amount, string $reason): void
    {
        // Add positive XP to the account and history, then synchronize its level.
        if ($amount > 0) {
            $this->pdo->prepare('UPDATE users SET xp = xp + ? WHERE userID = ?')->execute([$amount, $userId]);
            $this->pdo->prepare('INSERT INTO xp_log (userID, amount, reason) VALUES (?, ?, ?)')
                ->execute([$userId, $amount, $reason]);
            $this->flash->add('xp', "+$amount XP: $reason");
        }

        $stmt = $this->pdo->prepare('SELECT xp, level FROM users WHERE userID = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        $newLevel = LevelRules::levelForXp((int) $user['xp']);

        if ($newLevel > (int) $user['level']) {
            $this->pdo->prepare('UPDATE users SET level = ? WHERE userID = ?')->execute([$newLevel, $userId]);
            $this->flash->add('levelup', "LEVEL UP! You are now level $newLevel: " . LevelRules::title($newLevel));
            if ($newLevel >= 5) {
                $this->unlock($userId, 'LEVEL_5');
            }
        }
    }

    public function unlock(int $userId, string $code): void
    {
        // Insert an achievement once per user; grant its reward only on first unlock.
        $stmt = $this->pdo->prepare('SELECT achievementID, name, xp_reward FROM achievements WHERE code = ?');
        $stmt->execute([$code]);
        $achievement = $stmt->fetch();
        if (!$achievement) {
            return;
        }

        $insert = $this->pdo->prepare('INSERT IGNORE INTO user_achievements (userID, achievementID) VALUES (?, ?)');
        $insert->execute([$userId, $achievement['achievementID']]);
        if ($insert->rowCount() === 1) {
            $this->flash->add('achievement', 'ACHIEVEMENT UNLOCKED: ' . $achievement['name']);
            $this->award($userId, (int) $achievement['xp_reward'], 'Achievement: ' . $achievement['name']);
        }
    }

    public function onRegister(int $userId): void
    {
        // A new account gets a welcome award and login rewards. The WELCOME achievement
        // itself is unlocked by the trg_users_welcome_achievement database trigger.
        $this->award($userId, 50, 'Welcome bonus');
        $this->flash->add('achievement', 'ACHIEVEMENT UNLOCKED: Player One');
        $this->onLogin($userId);
    }

    // Daily login bonus with a streak multiplier (max 7 days).
    public function onLogin(int $userId): void
    {
        // Give at most one daily award, increasing the streak only on consecutive days.
        $stmt = $this->pdo->prepare('SELECT login_streak, last_login_date FROM users WHERE userID = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        $today = date('Y-m-d');
        if ($user['last_login_date'] === $today) {
            return;
        }
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $streak = $user['last_login_date'] === $yesterday ? (int) $user['login_streak'] + 1 : 1;

        $this->pdo->prepare('UPDATE users SET login_streak = ?, last_login_date = ? WHERE userID = ?')
            ->execute([$streak, $today, $userId]);

        $this->award($userId, 10 + min($streak, 7) * 5, "Daily login (streak $streak)");
        if ($streak >= 3) {
            $this->unlock($userId, 'STREAK_3');
        }
    }

    public function onBooking(int $userId, int $seatCount, string $startsAt): void
    {
        // The 10 XP per seat is added by the trg_bookings_award_seat_xp trigger when the
        // seats are inserted; here we add the flat bonus and unlock any milestones.
        $this->flash->add('xp', '+' . (10 * $seatCount) . " XP: Booked $seatCount seat(s)");
        $this->award($userId, 50, 'Booking bonus');

        $stmt = $this->pdo->prepare('SELECT COUNT(DISTINCT showtimeID) FROM bookings WHERE userID = ?');
        $stmt->execute([$userId]);
        $bookingCount = (int) $stmt->fetchColumn();

        $this->unlock($userId, 'FIRST_TICKET');
        if ($bookingCount >= 5) {
            $this->unlock($userId, 'REGULAR');
        }
        if ($seatCount >= 4) {
            $this->unlock($userId, 'SQUAD');
        }
        if (date('H', strtotime($startsAt)) === '21') {
            $this->unlock($userId, 'NIGHT_OWL');
        }
    }
}
