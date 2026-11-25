<?php
// View definition: one row per user with the numbers shown on the high-score page.
// The file name is the view name; the runner executes the returned SQL.
return <<<'SQL'
CREATE OR REPLACE VIEW v_leaderboard AS
SELECT u.userID,
       u.username,
       u.xp,
       u.level,
       (SELECT COUNT(*) FROM bookings b WHERE b.userID = u.userID) AS seats_booked,
       (SELECT COUNT(*) FROM user_achievements ua WHERE ua.userID = u.userID) AS achievements_unlocked
FROM users u
SQL;
