<?php
// View definition: every showtime with its movie, theater, capacity, and seats sold/left.
return <<<'SQL'
CREATE OR REPLACE VIEW v_showtime_availability AS
SELECT s.showtimeID,
       s.movieID,
       s.theaterID,
       m.title,
       t.name AS theater_name,
       t.city,
       s.starts_at,
       s.price,
       t.seat_rows * t.seats_per_row AS capacity,
       (SELECT COUNT(*) FROM bookings b WHERE b.showtimeID = s.showtimeID) AS seats_taken,
       t.seat_rows * t.seats_per_row
           - (SELECT COUNT(*) FROM bookings b WHERE b.showtimeID = s.showtimeID) AS seats_left
FROM showtimes s
JOIN movies m ON m.movieID = s.movieID
JOIN theaters t ON t.theaterID = s.theaterID
SQL;
