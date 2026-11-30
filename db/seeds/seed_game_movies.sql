-- Turns the 10 sample movies into game-related movies (video game adaptations and movies about gaming).
-- Run in phpMyAdmin: select the database (try a copy such as movieDB_test first), open the SQL tab
-- or Import, and run this file.
-- Movies are renamed in place (IDs 1-10), so users, showtimes and bookings are kept.
-- Cast, directors and genre links are replaced to match the new movies.
-- Genre IDs: 1 Action, 2 Comedy, 3 Drama, 4 Horror, 5 Romance, 6 Sci-Fi (as created by CreateMovieDB.sql).

START TRANSACTION;

UPDATE `movies` SET title = 'The Super Mario Bros. Movie', release_date = '2023-04-05', rating = 7.0 WHERE movieID = 1;
UPDATE `movies` SET title = 'Sonic the Hedgehog', release_date = '2020-02-14', rating = 6.5 WHERE movieID = 2;
UPDATE `movies` SET title = 'Pokemon Detective Pikachu', release_date = '2019-05-10', rating = 6.5 WHERE movieID = 3;
UPDATE `movies` SET title = 'Ready Player One', release_date = '2018-03-29', rating = 7.4 WHERE movieID = 4;
UPDATE `movies` SET title = 'Tron', release_date = '1982-07-09', rating = 6.7 WHERE movieID = 5;
UPDATE `movies` SET title = 'Jumanji: Welcome to the Jungle', release_date = '2017-12-20', rating = 6.9 WHERE movieID = 6;
UPDATE `movies` SET title = 'Wreck-It Ralph', release_date = '2012-11-02', rating = 7.7 WHERE movieID = 7;
UPDATE `movies` SET title = 'Mortal Kombat', release_date = '2021-04-23', rating = 6.0 WHERE movieID = 8;
UPDATE `movies` SET title = 'Five Nights at Freddy''s', release_date = '2023-10-27', rating = 5.4 WHERE movieID = 9;
UPDATE `movies` SET title = 'Uncharted', release_date = '2022-02-18', rating = 6.3 WHERE movieID = 10;

-- Remove the old cast, directors and genre links.
DELETE FROM `castMovieRelation`;
DELETE FROM `movieGenreRelation`;
DELETE FROM `cast`;

INSERT INTO `cast` (castID, firstName, lastName) VALUES
   (1, 'Chris', 'Pratt'),
   (2, 'Anya', 'Taylor-Joy'),
   (3, 'Charlie', 'Day'),
   (4, 'Jack', 'Black'),
   (5, 'Ben', 'Schwartz'),
   (6, 'James', 'Marsden'),
   (7, 'Jim', 'Carrey'),
   (8, 'Ryan', 'Reynolds'),
   (9, 'Justice', 'Smith'),
   (10, 'Kathryn', 'Newton'),
   (11, 'Tye', 'Sheridan'),
   (12, 'Olivia', 'Cooke'),
   (13, 'Ben', 'Mendelsohn'),
   (14, 'Jeff', 'Bridges'),
   (15, 'Bruce', 'Boxleitner'),
   (16, 'David', 'Warner'),
   (17, 'Dwayne', 'Johnson'),
   (18, 'Kevin', 'Hart'),
   (19, 'Karen', 'Gillan'),
   (20, 'John C.', 'Reilly'),
   (21, 'Sarah', 'Silverman'),
   (22, 'Jack', 'McBrayer'),
   (23, 'Lewis', 'Tan'),
   (24, 'Jessica', 'McNamee'),
   (25, 'Hiroyuki', 'Sanada'),
   (26, 'Josh', 'Hutcherson'),
   (27, 'Elizabeth', 'Lail'),
   (28, 'Matthew', 'Lillard'),
   (29, 'Tom', 'Holland'),
   (30, 'Mark', 'Wahlberg'),
   (31, 'Aaron', 'Horvath'),
   (32, 'Michael', 'Jelenic'),
   (33, 'Jeff', 'Fowler'),
   (34, 'Rob', 'Letterman'),
   (35, 'Steven', 'Spielberg'),
   (36, 'Steven', 'Lisberger'),
   (37, 'Jake', 'Kasdan'),
   (38, 'Rich', 'Moore'),
   (39, 'Simon', 'McQuoid'),
   (40, 'Emma', 'Tammi'),
   (41, 'Ruben', 'Fleischer');

INSERT INTO `castMovieRelation` (relationID, castID, movieID, relationToMovie) VALUES
   (NULL, 1, 1, 'Actor'),
   (NULL, 2, 1, 'Actor'),
   (NULL, 3, 1, 'Actor'),
   (NULL, 4, 1, 'Actor'),
   (NULL, 31, 1, 'Director'),
   (NULL, 32, 1, 'Director'),
   (NULL, 5, 2, 'Actor'),
   (NULL, 6, 2, 'Actor'),
   (NULL, 7, 2, 'Actor'),
   (NULL, 33, 2, 'Director'),
   (NULL, 8, 3, 'Actor'),
   (NULL, 9, 3, 'Actor'),
   (NULL, 10, 3, 'Actor'),
   (NULL, 34, 3, 'Director'),
   (NULL, 11, 4, 'Actor'),
   (NULL, 12, 4, 'Actor'),
   (NULL, 13, 4, 'Actor'),
   (NULL, 35, 4, 'Director'),
   (NULL, 14, 5, 'Actor'),
   (NULL, 15, 5, 'Actor'),
   (NULL, 16, 5, 'Actor'),
   (NULL, 36, 5, 'Director'),
   (NULL, 17, 6, 'Actor'),
   (NULL, 4, 6, 'Actor'),
   (NULL, 18, 6, 'Actor'),
   (NULL, 19, 6, 'Actor'),
   (NULL, 37, 6, 'Director'),
   (NULL, 20, 7, 'Actor'),
   (NULL, 21, 7, 'Actor'),
   (NULL, 22, 7, 'Actor'),
   (NULL, 38, 7, 'Director'),
   (NULL, 23, 8, 'Actor'),
   (NULL, 24, 8, 'Actor'),
   (NULL, 25, 8, 'Actor'),
   (NULL, 39, 8, 'Director'),
   (NULL, 26, 9, 'Actor'),
   (NULL, 27, 9, 'Actor'),
   (NULL, 28, 9, 'Actor'),
   (NULL, 40, 9, 'Director'),
   (NULL, 29, 10, 'Actor'),
   (NULL, 30, 10, 'Actor'),
   (NULL, 41, 10, 'Director');

INSERT INTO `movieGenreRelation` (relationID, movieID, genreID) VALUES
   (NULL, 1, 2),
   (NULL, 2, 1),
   (NULL, 2, 2),
   (NULL, 3, 1),
   (NULL, 3, 2),
   (NULL, 4, 1),
   (NULL, 4, 6),
   (NULL, 5, 6),
   (NULL, 5, 1),
   (NULL, 6, 1),
   (NULL, 6, 2),
   (NULL, 7, 2),
   (NULL, 8, 1),
   (NULL, 9, 4),
   (NULL, 10, 1);

COMMIT;
