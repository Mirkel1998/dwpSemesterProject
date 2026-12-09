<?php

namespace App\Repository;

use PDO;

// Write-side queries for admin movie management, including genre links and cascading delete.
final class MovieAdminRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT movieID, title, release_date, rating FROM movies WHERE movieID = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function genres(): array
    {
        return $this->pdo->query('SELECT genreID, genreName FROM genre ORDER BY genreName')->fetchAll();
    }

    public function genreIds(int $movieId): array
    {
        $stmt = $this->pdo->prepare('SELECT genreID FROM movieGenreRelation WHERE movieID = ?');
        $stmt->execute([$movieId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function genreIdsExisting(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("SELECT genreID FROM genre WHERE genreID IN ($marks)");
        $stmt->execute(array_values($ids));
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function hasBookings(int $movieId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM bookings b JOIN showtimes s ON s.showtimeID = b.showtimeID WHERE s.movieID = ? LIMIT 1'
        );
        $stmt->execute([$movieId]);
        return (bool) $stmt->fetchColumn();
    }

    // Inserts the movie and its genre links; returns the new movie ID.
    public function create(string $title, string $releaseDate, ?string $rating, array $genreIds): int
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('INSERT INTO movies (title, release_date, rating) VALUES (?, ?, ?)')
                ->execute([$title, $releaseDate, $rating]);
            $id = (int) $this->pdo->lastInsertId();
            $this->replaceGenres($id, $genreIds);
            $this->pdo->commit();
            return $id;
        } catch (\Throwable $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }
    }

    public function update(int $id, string $title, string $releaseDate, ?string $rating, array $genreIds): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('UPDATE movies SET title = ?, release_date = ?, rating = ? WHERE movieID = ?')
                ->execute([$title, $releaseDate, $rating, $id]);
            $this->replaceGenres($id, $genreIds);
            $this->pdo->commit();
        } catch (\Throwable $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }
    }

    // Removes the movie with its showtimes, cast credits, and genre links.
    public function delete(int $id): void
    {
        $this->pdo->beginTransaction();
        try {
            foreach (['showtimes', 'castMovieRelation', 'movieGenreRelation', 'movies'] as $table) {
                $this->pdo->prepare("DELETE FROM $table WHERE movieID = ?")->execute([$id]);
            }
            $this->pdo->commit();
        } catch (\Throwable $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }
    }

    private function replaceGenres(int $movieId, array $genreIds): void
    {
        $this->pdo->prepare('DELETE FROM movieGenreRelation WHERE movieID = ?')->execute([$movieId]);
        $insert = $this->pdo->prepare('INSERT INTO movieGenreRelation (movieID, genreID) VALUES (?, ?)');
        foreach ($genreIds as $genreId) {
            $insert->execute([$movieId, $genreId]);
        }
    }
}
