-- SQL equivalent of migrate_news_posts, migrate_company_info, migrate_contact_messages and
-- migrate_movie_genres, for hosts without a command line. Import it in phpMyAdmin.
-- Repeatable: tables are only created when missing and rows are only inserted once.

CREATE TABLE IF NOT EXISTS news_posts (
    newsID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    image_path VARCHAR(100) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY news_posts_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS company_info (
    companyID TINYINT NOT NULL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    tagline VARCHAR(150) NOT NULL,
    about TEXT NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NOT NULL DEFAULT '',
    address VARCHAR(200) NOT NULL DEFAULT '',
    opening_hours VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO company_info (companyID, name, tagline, about, email, opening_hours)
VALUES (
    1,
    'Pixel Cinema',
    'Your neighborhood picture house',
    'Pixel Cinema is a small, independent cinema chain with a big love for movies and games.\nWe show new releases and fan favorites in cozy theaters across Denmark, with seats you pick yourself and a little reward for every visit: earn XP, level up, and unlock member discounts.',
    'hello@pixelcinema.example',
    'Daily 12:00 - 23:00'
);

CREATE TABLE IF NOT EXISTS contact_messages (
    contactID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    userID INT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'read') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY contact_messages_status_created (status, created_at),
    CONSTRAINT contact_messages_user
        FOREIGN KEY (userID) REFERENCES users(userID) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO genre (genreName)
SELECT 'Sci-Fi' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM genre WHERE genreName = 'Sci-Fi');

INSERT INTO movieGenreRelation (movieID, genreID)
SELECT m.movieID, g.genreID
FROM movies m
JOIN genre g ON g.genreName = 'Sci-Fi'
WHERE m.title IN ('Inception', 'Interstellar', 'The Matrix')
  AND NOT EXISTS (
      SELECT 1 FROM movieGenreRelation r WHERE r.movieID = m.movieID AND r.genreID = g.genreID
  );
