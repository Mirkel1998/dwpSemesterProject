<?php

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Url;
use App\Repository\BookingRepository;
use App\Repository\LeaderboardRepository;
use App\Repository\ProgressRepository;
use App\Repository\UserRepository;
use App\Service\LeaderboardService;
use App\Service\LevelRules;
use App\Service\ProfileService;

// Member account page and the public high-score table.
final class ProfileController
{
    public function __construct(
        private Request $request,
        private Response $response,
        private Csrf $csrf,
        private Flash $flash,
        private Auth $auth,
        private ProfileService $profile,
        private UserRepository $users,
        private BookingRepository $bookings,
        private ProgressRepository $progress,
        private LeaderboardRepository $weeklyBoard,
        private LeaderboardService $leaderboardService
    ) {
    }

    // Process email/password changes, then load the user's progress, tickets and XP history.
    public function profile(): array
    {
        $user = $this->auth->requireLogin();
        $userId = (int) $user['userID'];
        $ticketsOnly = $this->request->query('view') === 'tickets';

        $settingsErrors = [];
        if ($this->request->isPost() && !$ticketsOnly) {
            // Require the current password for either account-setting update.
            $this->csrf->check();
            $settingsErrors = $this->profile->updateSettings(
                $userId,
                trim($this->request->post('email')),
                $this->request->post('password'),
                $this->request->post('current_password')
            );
            if (!$settingsErrors) {
                $this->flash->add('success', 'Account updated.');
                $this->response->redirect(Url::page('profile'));
            }
        }

        $lvl = (int) $user['level'];
        $next = LevelRules::xpForLevel($lvl + 1);
        $pct = LevelRules::progressPercent($lvl, (int) $user['xp']);

        $bookings = $this->bookings->forUser($userId);
        $newestBookingRef = $bookings ? $bookings[0]['booking_ref'] : null;

        return [
            'pageTitle' => $ticketsOnly ? 'My Tickets' : 'Profile',
            'user' => $user,
            'ticketsOnly' => $ticketsOnly,
            'settingsErrors' => $settingsErrors,
            'lvl' => $lvl,
            'next' => $next,
            'pct' => $pct,
            'currentEmail' => $ticketsOnly ? '' : $this->users->emailOf($userId),
            'achievements' => $ticketsOnly ? [] : $this->progress->achievementsFor($userId),
            'log' => $ticketsOnly ? [] : $this->progress->recentXp($userId),
            'bookings' => $bookings,
            'newestBookingRef' => $newestBookingRef,
            'newestBookingTime' => $bookings && $newestBookingRef === null ? $bookings[0]['created_at'] : null,
            'newestShowtimeId' => $bookings && $newestBookingRef === null ? (int) $bookings[0]['showtimeID'] : null,
        ];
    }

    // The ten users with the most XP; user ID breaks ties consistently.
    // Also returns last week's saved top XP earners.
    public function leaderboard(): array
    {
        $this->leaderboardService->snapshotLastWeek();
        [$weekStart, $weekly] = $this->weeklyBoard->latestSnapshot();

        return [
            'pageTitle' => 'Ranks',
            'top' => $this->users->topByXp(10),
            'weekStart' => $weekStart,
            'weekly' => $weekly,
        ];
    }
}
