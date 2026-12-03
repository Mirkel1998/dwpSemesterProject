<?php

namespace App\Core;

use PDOException;

// Runs housekeeping jobs at most once per interval, triggered by normal page requests.
// A marker file in the temp folder records the last run, so no extra table is needed.
// Database failures are logged only, so a cleanup problem never breaks the page.
final class ScheduledTask
{
    public function runDaily(string $name, callable $job): void
    {
        $marker = sys_get_temp_dir() . '/pixel_cinema_' . $name;
        if (is_file($marker) && time() - (int) filemtime($marker) < 86400) {
            return;
        }

        // Touch first so simultaneous requests don't all run the job.
        @touch($marker);
        try {
            $job();
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
        }
    }
}
