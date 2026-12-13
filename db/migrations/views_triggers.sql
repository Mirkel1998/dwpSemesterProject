-- SQL equivalent of db/migrations/migrate_views_triggers.php, for hosts without a command line.
-- Import this in phpMyAdmin (Import tab) or paste it into the SQL tab of the target database.
-- Repeatable: views are replaced and triggers are dropped and recreated.

CREATE OR REPLACE VIEW v_leaderboard AS
SELECT u.userID,
       u.username,
       u.xp,
       u.level,
       (SELECT COUNT(*) FROM bookings b WHERE b.userID = u.userID) AS seats_booked,
       (SELECT COUNT(*) FROM user_achievements ua WHERE ua.userID = u.userID) AS achievements_unlocked
FROM users u;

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
JOIN theaters t ON t.theaterID = s.theaterID;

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
JOIN theaters t ON t.theaterID = s.theaterID;

DELIMITER $$

DROP TRIGGER IF EXISTS trg_bookings_award_seat_xp$$
CREATE TRIGGER trg_bookings_award_seat_xp
AFTER INSERT ON bookings
FOR EACH ROW
BEGIN
    UPDATE users SET xp = xp + 10 WHERE userID = NEW.userID;
    INSERT INTO xp_log (userID, amount, reason)
    VALUES (NEW.userID, 10, CONCAT('Booked seat ', NEW.seat_row, '-', NEW.seat_number));
END$$

DROP TRIGGER IF EXISTS trg_bookings_validate_seat$$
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

    IF v_rows IS NOT NULL AND (
        NEW.seat_row < 1 OR NEW.seat_row > v_rows
        OR NEW.seat_number < 1 OR NEW.seat_number > v_per_row
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seat is outside the theater layout.';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_users_welcome_achievement$$
CREATE TRIGGER trg_users_welcome_achievement
AFTER INSERT ON users
FOR EACH ROW
BEGIN
    INSERT IGNORE INTO user_achievements (userID, achievementID)
    SELECT NEW.userID, achievementID FROM achievements WHERE code = 'WELCOME';
END$$

DELIMITER ;
