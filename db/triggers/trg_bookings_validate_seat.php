<?php
// Trigger definition: database-level safety net that rejects a seat outside the
// theater's rows / seats-per-row layout. The file name is the trigger name.
return <<<'SQL'
CREATE TRIGGER trg_bookings_validate_seat
BEFORE INSERT ON bookings
FOR EACH ROW
BEGIN
    DECLARE v_rows INT;
    DECLARE v_per_row INT;

    SELECT t.seat_rows, t.seats_per_row INTO v_rows, v_per_row
    FROM showtimes s
    JOIN theaters t ON t.theaterID = s.theaterID
    WHERE s.showtimeID = NEW.showtimeID;

    -- An unknown showtime is left to the foreign key to reject.
    IF v_rows IS NOT NULL AND (
        NEW.seat_row < 1 OR NEW.seat_row > v_rows
        OR NEW.seat_number < 1 OR NEW.seat_number > v_per_row
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seat is outside the theater layout.';
    END IF;
END
SQL;
