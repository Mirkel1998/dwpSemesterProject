<?php
// Trigger definition: every new account (register page, admin, seeders) unlocks
// the WELCOME achievement. Its XP reward is 0, so nothing else needs awarding.
return <<<'SQL'
CREATE TRIGGER trg_users_welcome_achievement
AFTER INSERT ON users
FOR EACH ROW
BEGIN
    INSERT IGNORE INTO user_achievements (userID, achievementID)
    SELECT NEW.userID, achievementID FROM achievements WHERE code = 'WELCOME';
END
SQL;
