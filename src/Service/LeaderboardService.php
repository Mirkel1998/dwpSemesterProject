<?php

namespace App\Service;

use App\Core\ScheduledTask;
use App\Repository\LeaderboardRepository;

// Weekly leaderboard: saves the finished week's top XP earners. Total XP is never reset.
final class LeaderboardService
{
    private const TOP_COUNT = 10;

    public function __construct(private LeaderboardRepository $leaderboard, private ScheduledTask $tasks)
    {
    }

    // Automatic housekeeping: each day, makes sure last week's snapshot has been saved.
    public function snapshotLastWeek(): void
    {
        $this->tasks->runDaily('leaderboard_snapshot', function (): void {
            $weekStart = $this->leaderboard->lastFinishedWeekStart();
            if (!$this->leaderboard->hasSnapshot($weekStart)) {
                $this->leaderboard->saveWeek($weekStart, self::TOP_COUNT);
            }
        });
    }
}
