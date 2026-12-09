<?php

namespace App\Service;

use App\Repository\MovieAdminRepository;
use PDOException;

// Admin rules for creating, editing, and deleting movies.
final class MovieAdminService
{
    public function __construct(private MovieAdminRepository $movies)
    {
    }

    // Validate and save: update when $id is given, otherwise create.
    // $form holds title, release_date, rating (text) and genres (list of IDs).
    // Returns error messages; an empty list means the movie was saved.
    public function save(?int $id, array $form): array
    {
        $errors = [];
        if (mb_strlen($form['title']) < 1 || mb_strlen($form['title']) > 255) {
            $errors[] = 'Enter a title between 1 and 255 characters.';
        }
        if (!ShowtimeService::parseDate($form['release_date'], 'Y-m-d')) {
            $errors[] = 'Enter a valid release date.';
        }
        $rating = null;
        if ($form['rating'] !== '') {
            if (!preg_match('/^\d{1,2}(\.\d)?$/', $form['rating']) || (float) $form['rating'] > 10) {
                $errors[] = 'Rating must be between 0 and 10 with at most one decimal, or left empty.';
            } else {
                $rating = number_format((float) $form['rating'], 1, '.', '');
            }
        }
        $genreIds = $this->movies->genreIdsExisting($form['genres']);
        if (count($genreIds) !== count($form['genres'])) {
            $errors[] = 'Choose genres from the list.';
        }
        if ($errors) {
            return $errors;
        }

        try {
            if ($id) {
                $this->movies->update($id, $form['title'], $form['release_date'], $rating, $genreIds);
            } else {
                $this->movies->create($form['title'], $form['release_date'], $rating, $genreIds);
            }
            return [];
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return ['The movie could not be saved right now.'];
        }
    }

    // Returns an error message, or null when the movie was deleted. Booked movies are kept.
    public function delete(?int $id): ?string
    {
        if (!$id || !$this->movies->find($id)) {
            return 'Movie not found.';
        }
        if ($this->movies->hasBookings($id)) {
            return 'This movie has bookings and cannot be deleted.';
        }

        try {
            $this->movies->delete($id);
            return null;
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return 'Could not delete the movie.';
        }
    }
}
