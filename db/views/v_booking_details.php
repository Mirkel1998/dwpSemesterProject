<?php
// View definition: one row per booked seat joined with its movie, showtime, and theater.
return <<<'SQL'
CREATE OR REPLACE VIEW v_booking_details AS
SELECT b.bookingID,
       b.userID,
       b.booking_ref,
       b.showtimeID,
       m.title,
       s.starts_at,
       t.name AS theater_name,
       t.city,
       b.seat_row,
       b.seat_number,
       b.price_paid,
       b.created_at
FROM bookings b
JOIN showtimes s ON s.showtimeID = b.showtimeID
JOIN movies m ON m.movieID = s.movieID
JOIN theaters t ON t.theaterID = s.theaterID
SQL;
