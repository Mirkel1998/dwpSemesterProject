<?php

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Repository\CompanyRepository;
use App\Repository\MovieRepository;
use App\Repository\ShowtimeRepository;
use App\Service\CatalogService;
use App\Service\ContactService;
use App\Service\NewsService;
use App\Service\ShowtimeService;

// Public movie pages: landing page, catalogue, and movie details.
final class HomeController
{
    public function __construct(
        private Request $request,
        private Response $response,
        private CatalogService $catalog,
        private MovieRepository $movies,
        private ShowtimeRepository $showtimes,
        private NewsService $news,
        private ShowtimeService $showtimeService,
        private ContactService $contactService,
        private CompanyRepository $company
    ) {
    }

    // Cinema landing page with a featured film, today's showings, news, the company presentation, genre shortcuts, and a few picks.
    public function index(): array
    {
        $this->showtimeService->cleanupPastShowtimes();
        $this->contactService->purgeReadMessages();

        [$movies, $genres, $genreCounts] = $this->catalog->overview();
        $featuredMovie = $movies[0] ?? null;
        $homePicks = array_slice($movies, $featuredMovie ? 1 : 0, 4);

        $homeGenres = array_values(array_filter(
            ['Action', 'Sci-Fi', 'Horror', 'Romance'],
            static fn (string $genre): bool => in_array($genre, $genres, true)
        ));
        $genreIcons = ['Action' => '✦', 'Sci-Fi' => '☄', 'Horror' => '☾', 'Romance' => '♡'];

        return [
            'pageTitle' => 'Home',
            'movies' => $movies,
            'genres' => $genres,
            'genreCounts' => $genreCounts,
            'featuredMovie' => $featuredMovie,
            'homePicks' => $homePicks,
            'homeGenres' => $homeGenres,
            'genreIcons' => $genreIcons,
            'todayShowings' => $this->showtimes->upcomingToday(),
            'company' => $this->company->info(),
            'theaters' => $this->company->theaters(),
            'newsPost' => $this->news->latest(1)[0] ?? null,
        ];
    }

    // Movie catalogue with live category, search, and sort controls.
    public function movies(): array
    {
        [$movies, $genres, $genreCounts] = $this->catalog->overview();
        $genreIcons = ['Action' => '✦', 'Sci-Fi' => '☄', 'Horror' => '☾', 'Romance' => '♡', 'Comedy' => '☻', 'Drama' => '✧'];

        $selectedGenre = trim($this->request->query('genre'));
        if (!in_array($selectedGenre, $genres, true)) {
            $selectedGenre = '';
        }

        return [
            'pageTitle' => 'Movies',
            'movies' => $movies,
            'genres' => $genres,
            'genreCounts' => $genreCounts,
            'genreIcons' => $genreIcons,
            'selectedGenre' => $selectedGenre,
        ];
    }

    // Movie details: the movie, its cast, and upcoming showtimes (404 if unknown).
    public function movie(): array
    {
        $id = $this->request->queryInt('id');
        $movie = $this->movies->find($id);
        if (!$movie) {
            $this->response->notFound('Movie not found.');
        }

        return [
            'pageTitle' => $movie['title'],
            'movie' => $movie,
            'cast' => $this->movies->cast($id),
            'shows' => $this->showtimes->upcomingForMovie($id),
        ];
    }
}
