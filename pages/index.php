<?php
// Cinema landing page with a featured film, genre shortcuts, and a few picks.
require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controller\HomeController;

extract($container->get(HomeController::class)->index());
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="home-hero home-hero-showcase">
    <div class="home-hero-copy">
        <p class="eyebrow">PIXEL CINEMA &bull; YOUR NEIGHBORHOOD PICTURE HOUSE</p>
        <h1>MAKE TONIGHT<br> A MOVIE NIGHT</h1>
        <p class="home-hero-description">Find the film, pick your seats, and let the little details make it a night.</p>
        <div class="home-hero-actions">
            <a class="hero-cta" href="movies.php">Explore movies</a>
            <?php if ($navUser): ?>
            <a class="btn" href="profile.php">My account</a>
            <?php else: ?>
            <a class="btn" href="register.php">Create user</a>
            <?php endif; ?>
            <a class="hero-secondary-link" href="movies.php#genre-tiles">Browse by genre <span aria-hidden="true">↓</span></a>
        </div>
        <div class="hero-perks" aria-label="Booking information">
            <span>UPCOMING SHOWTIMES</span>
            <span>CHOOSE YOUR SEATS</span>
            <span>BOOK IN MINUTES</span>
        </div>
    </div>
    <div class="home-hero-art">
        <div class="hero-sparkle hero-sparkle-one" aria-hidden="true">✦</div>
        <div class="hero-sparkle hero-sparkle-two" aria-hidden="true">✧</div>
        <img class="mascot" src="../assets/mascot.svg" alt="Pixel Cinema camera mascot">
        <?php if ($featuredMovie): ?>
        <a class="hero-featured-film" href="movie.php?id=<?= (int) $featuredMovie['movieID'] ?>">
            <span class="featured-film-label">ON THE BIG SCREEN</span>
            <span class="featured-film-title"><?= e($featuredMovie['title']) ?></span>
            <span class="featured-film-meta">
                <?= e(substr((string) $featuredMovie['release_date'], 0, 4)) ?>
                <?php if ($featuredMovie['rating'] !== null): ?>
                    <span aria-hidden="true"> &bull; </span>★ <?= e(number_format((float) $featuredMovie['rating'], 1)) ?>
                <?php endif; ?>
            </span>
            <span class="featured-film-link"><?= $featuredMovie['next_show'] ? 'Find a showing →' : 'View film →' ?></span>
        </a>
        <?php endif; ?>
    </div>
</section>

<section class="home-today" aria-labelledby="home-today-title">
    <div class="home-section-heading">
        <div>
            <p class="eyebrow"><?= e(date('l j F')) ?></p>
            <h2 id="home-today-title">TODAY'S SHOWINGS</h2>
        </div>
        <a href="movies.php">All movies <span aria-hidden="true">→</span></a>
    </div>
    <?php if ($todayShowings): ?>
    <div class="today-carousel" data-carousel>
        <button class="carousel-btn" type="button" data-carousel-prev aria-label="Previous showings" hidden>&#8592;</button>
        <ul class="today-track" data-carousel-track tabindex="0" aria-label="Today's showings">
            <?php foreach ($todayShowings as $show): ?>
            <li class="today-card">
                <span class="today-time"><?= e(date('H:i', strtotime($show['starts_at']))) ?></span>
                <a class="today-title" href="movie.php?id=<?= (int) $show['movieID'] ?>"><?= e($show['title']) ?></a>
                <span class="muted"><?= e($show['theater_name']) ?>, <?= e($show['city']) ?></span>
                <span class="muted"><?= (int) $show['price'] ?> kr</span>
                <?php if ((int) $show['seats_left'] > 0): ?>
                <a class="btn" href="book.php?showtime=<?= (int) $show['showtimeID'] ?>">Book (<?= (int) $show['seats_left'] ?> left)</a>
                <?php else: ?>
                <span class="muted">Sold out</span>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <button class="carousel-btn" type="button" data-carousel-next aria-label="Next showings" hidden>&#8594;</button>
    </div>
    <script src="../styling/carousel.js" defer></script>
    <?php else: ?>
    <p class="muted">No more showings today. Browse the movies to book another day.</p>
    <?php endif; ?>
</section>

<?php if ($newsPost): ?>
<section class="home-news" aria-labelledby="home-news-title">
    <div class="home-section-heading">
        <div>
            <p class="eyebrow">FROM THE CINEMA</p>
            <h2 id="home-news-title">LATEST NEWS</h2>
        </div>
    </div>
    <article class="news-story home-news-card">
        <?php if ($newsPost['image_path']): ?>
        <img class="home-news-image" src="../assets/uploads/news/<?= e($newsPost['image_path']) ?>" alt="">
        <?php endif; ?>
        <div class="news-story-meta"><span><?= e(substr((string) $newsPost['created_at'], 0, 10)) ?></span></div>
        <h3><?= e($newsPost['title']) ?></h3>
        <p><?= nl2br(e($newsPost['body'])) ?></p>
    </article>
</section>
<?php endif; ?>

<section class="home-genres" aria-labelledby="home-genres-title">
    <div class="home-section-heading">
        <div>
            <p class="eyebrow">PICK A MOOD</p>
            <h2 id="home-genres-title">WHAT ARE WE WATCHING?</h2>
        </div>
        <a href="movies.php">All genres <span aria-hidden="true">→</span></a>
    </div>
    <div class="home-genre-links">
        <?php foreach ($homeGenres as $genre): ?>
        <a class="home-genre-link" data-genre-tone="<?= e(strtolower($genre)) ?>" href="movies.php?genre=<?= rawurlencode($genre) ?>">
            <span class="home-genre-icon" aria-hidden="true"><?= $genreIcons[$genre] ?? '✦' ?></span>
            <span class="home-genre-name"><?= e($genre) ?></span>
            <span class="home-genre-count"><?= $genreCounts[$genre] ? $genreCounts[$genre] . ($genreCounts[$genre] === 1 ? ' film' : ' films') : 'Coming soon' ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="home-picks" aria-labelledby="home-picks-title">
    <div class="home-section-heading">
        <div>
            <p class="eyebrow">THE PROGRAMME</p>
            <h2 id="home-picks-title">A FEW GOOD PICKS</h2>
        </div>
        <a href="movies.php">See all movies <span aria-hidden="true">→</span></a>
    </div>
    <?php if ($homePicks): ?>
    <div class="movie-grid home-picks-grid">
        <?php foreach ($homePicks as $m): ?>
            <?php require dirname(__DIR__) . '/includes/movie_card.php'; ?>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <p class="muted">The programme is being updated. Check back soon.</p>
    <?php endif; ?>
</section>
<?php if ($company): ?>
<section class="home-about" aria-labelledby="home-about-title">
    <div class="home-section-heading">
        <div>
            <p class="eyebrow">ABOUT US</p>
            <h2 id="home-about-title"><?= e(strtoupper($company['name'])) ?></h2>
        </div>
    </div>
    <div class="panel about-panel">
        <h3><?= e($company['tagline']) ?></h3>
        <p><?= nl2br(e($company['about'])) ?></p>
        <?php if ($theaters): ?>
        <ul class="about-theaters" aria-label="Our theaters">
            <?php foreach ($theaters as $theater): ?>
            <li><strong><?= e($theater['name']) ?></strong>, <?= e($theater['city']) ?> <span class="muted">&bull; <?= (int) $theater['seats'] ?> seats</span></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <p class="muted">Open <?= e($company['opening_hours']) ?></p>
        <p class="muted">
            <?php if ($company['address']): ?><?= e($company['address']) ?> &bull; <?php endif; ?>
            <?php if ($company['phone']): ?><?= e($company['phone']) ?> &bull; <?php endif; ?>
            <a href="mailto:<?= e($company['email']) ?>"><?= e($company['email']) ?></a>
        </p>
    </div>
</section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
