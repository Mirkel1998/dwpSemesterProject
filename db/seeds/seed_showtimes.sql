-- Demo schedule for the next 2 months, equivalent to db/seeds/seed_showtimes.php.
-- Run this in phpMyAdmin (or any MySQL client) against the target database.
-- Requires movies and theaters to already exist.
-- Idempotent: existing movie/theater/time combinations are skipped.
-- Script for creating demo showtimes for the next 2 months via the "cloned" version of the DB on simply

INSERT INTO `showtimes` (movieID, theaterID, starts_at, price)
SELECT DISTINCT m.movieID, t.theaterID, slot.starts_at, 90
FROM (
    SELECT movieID,
           MOD(movieID, (SELECT COUNT(*) FROM `theaters`)) AS startIdx
    FROM `movies`
) m
JOIN (
    -- 0-based position of each theater when ordered by theaterID
    SELECT t1.theaterID,
           (SELECT COUNT(*) FROM `theaters` t2 WHERE t2.theaterID < t1.theaterID) AS idx
    FROM `theaters` t1
) t ON t.idx IN (m.startIdx, MOD(m.startIdx + 1, (SELECT COUNT(*) FROM `theaters`)))
CROSS JOIN (
    SELECT TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL d.n DAY), s.t) AS starts_at
    FROM (
        -- 1..99, limited to the days between today and two months from today
        SELECT tens.n * 10 + ones.n AS n
        FROM (SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
              UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) ones
        CROSS JOIN (SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
              UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) tens
    ) d
    CROSS JOIN (
        SELECT '18:00:00' AS t UNION ALL SELECT '21:00:00'
    ) s
    WHERE d.n BETWEEN 1 AND DATEDIFF(DATE_ADD(CURDATE(), INTERVAL 2 MONTH), CURDATE())
) slot
WHERE NOT EXISTS (
    SELECT 1 FROM `showtimes` x
    WHERE x.movieID = m.movieID
      AND x.theaterID = t.theaterID
      AND x.starts_at = slot.starts_at
);
