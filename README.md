# dwpSemesterProject
1. semester DWP project PBA-WD

## Code structure

Every page in `pages/` (`book.php`, `profile.php`, ...) is a thin entry point: it loads
`src/bootstrap.php`, asks one controller method for its data, and renders the
markup below it. Application code lives in `src/` under the `App\` namespace
and is loaded by the autoloader in `src/autoload.php`:

- `src/Controller/` - one class per area; reads the request and returns page data.
- `src/Service/` - business rules (booking, gamification, validation).
- `src/Repository/` - the only place that runs SQL.
- `src/Core/` - framework pieces: `Container` (dependency injection), `Session`,
  `Auth`, `Csrf`, `Flash`, `Request`, `Response`, `Url`, `Database`.

Layers depend downwards only: controllers use services and repositories, and
services use repositories. `includes/` now only holds the shared page layout.

## Optional navigation modules

The shared navbar links to Home, Movies, My Account, News, FAQ, and Contact.
Admin is only shown to signed-in administrators. News and FAQ are standalone
pages (`pages/news.php` and `pages/faq.php`). Contact submissions are stored for review in
the admin-only Contact messages inbox.

Home (`pages/index.php`; the project root forwards to it) is a movie-night landing page. Movies (`pages/movies.php`) is a
separate catalogue with genre filters, search, and sorting. To add the Sci-Fi
category and tag the matching sample films in an existing database, run:

```sh
/Applications/XAMPP/bin/php db/migrations/migrate_movie_genres.php
```

To enable contact-message storage in an existing database, run:

```sh
/Applications/XAMPP/bin/php db/migrations/migrate_contact_messages.php
```

To enable admin-managed news (Admin → Manage news, shown on the home page), run:

```sh
/Applications/XAMPP/bin/php db/migrations/migrate_news_posts.php
```

To enable the database-driven company presentation on the home page (the "About us" section,
which also lists the `theaters` table), run:

```sh
/Applications/XAMPP/bin/php db/migrations/migrate_company_info.php
```

The text lives in the single `company_info` row and is edited in Admin → Company info (description, opening hours, email, phone, address). Re-run the migration after updating to add the phone and address columns. If the table is missing, the section is hidden.

Uploaded news images are stored in `assets/uploads/news/`, which must be writable by the web server.

The database views live in `db/views/` and the triggers in `db/triggers/` (one PHP file
per object, named after it). Install or refresh all of them with:

```sh
/Applications/XAMPP/bin/php db/migrations/migrate_views_triggers.php
```

Views: `v_leaderboard`, `v_showtime_availability`, `v_booking_details` (used by the
repositories). Triggers: `trg_bookings_award_seat_xp` (10 XP + `xp_log` row per booked seat),
`trg_users_welcome_achievement` (unlocks WELCOME for every new user), and
`trg_bookings_validate_seat` (rejects seats outside the theater layout).

Test/demo data lives in `db/seeds/`. Run the seeders from the project root:

```sh
/Applications/XAMPP/bin/php db/seeds/seed_users.php
/Applications/XAMPP/bin/php db/seeds/seed_showtimes.php
```

`db/seeds/seed_showtimes.sql` is an SQL equivalent of the showtimes seeder.

The News and FAQ pages can be removed by deleting their page files and navbar
links. Contact is isolated in `pages/contact.php`, `pages/contact_messages.php`, and
`db/migrations/migrate_contact_messages.php`; remove those pieces, its navbar/admin links,
and the `contact_messages` table definition from `db/CreateMovieDB.sql` if that
module is not needed.
