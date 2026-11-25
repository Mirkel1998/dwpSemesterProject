<?php
// Trigger definition: every booked seat earns 10 XP and is recorded in xp_log.
// Level sync and the flat booking bonus stay in Gamification::onBooking().
return <<<'SQL'
CREATE TRIGGER trg_bookings_award_seat_xp
AFTER INSERT ON bookings
FOR EACH ROW
BEGIN
    UPDATE users SET xp = xp + 10 WHERE userID = NEW.userID;
    INSERT INTO xp_log (userID, amount, reason)
    VALUES (NEW.userID, 10, CONCAT('Booked seat ', NEW.seat_row, '-', NEW.seat_number));
END
SQL;
