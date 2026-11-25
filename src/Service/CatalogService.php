<?php

namespace App\Service;

use App\Repository\MovieCatalogRepository;

// Catalogue view data shared by the home and movies pages.
final class CatalogService
{
    public function __construct(private MovieCatalogRepository $catalog)
    {
    }

    // Returns [movies, genre names, movie count per genre].
    public function overview(): array
    {
        $movies = $this->catalog->movies();
        $genres = $this->catalog->genreNames();

        $genreCounts = array_fill_keys($genres, 0);
        foreach ($movies as $movie) {
            foreach (array_filter(array_map('trim', explode(',', (string) ($movie['genres'] ?? '')))) as $genre) {
                if (array_key_exists($genre, $genreCounts)) {
                    $genreCounts[$genre]++;
                }
            }
        }

        return [$movies, $genres, $genreCounts];
    }
}
