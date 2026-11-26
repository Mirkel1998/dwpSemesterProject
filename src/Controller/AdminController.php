<?php

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Url;
use App\Repository\MovieRepository;
use App\Repository\ShowtimeRepository;
use App\Repository\UserRepository;
use App\Service\NewsService;
use App\Service\ShowtimeService;
use App\Service\UserAdminService;
use DateTimeImmutable;

// Admin-only pages: user management, the showtime calendar, and news posts.
final class AdminController
{
    public function __construct(
        private Request $request,
        private Response $response,
        private Csrf $csrf,
        private Flash $flash,
        private Auth $auth,
        private UserRepository $users,
        private UserAdminService $userAdmin,
        private MovieRepository $movies,
        private ShowtimeRepository $showtimes,
        private ShowtimeService $showtimeService,
        private NewsService $newsService
    ) {
    }

    // User list; POST deletes the submitted user.
    public function dashboard(): array
    {
        $admin = $this->auth->requireAdmin();

        if ($this->request->isPost()) {
            $this->csrf->check();
            $error = $this->userAdmin->delete($this->request->postInt('userID'), (int) $admin['userID']);
            if ($error) {
                $this->flash->add('error', $error);
            } else {
                $this->flash->add('success', 'User deleted.');
            }
            $this->response->redirect(Url::page('admin'));
        }

        return ['pageTitle' => 'Admin', 'admin' => $admin, 'users' => $this->users->listAll()];
    }

    // Create a user, or edit one when an ID is supplied.
    public function editUser(): array
    {
        $admin = $this->auth->requireAdmin();

        $id = $this->request->queryInt('id') ?: $this->request->postInt('id');
        $editing = null;
        if ($id) {
            $editing = $this->users->findForEdit($id);
            if (!$editing) {
                $this->response->notFound('User not found.');
            }
        }
        $isSelf = $editing && (int) $editing['userID'] === (int) $admin['userID'];

        $errors = [];
        $form = [
            'username' => $editing['username'] ?? '',
            'email' => $editing['email'] ?? '',
            'role' => $editing['role'] ?? 'user',
            'xp' => $editing['xp'] ?? 0,
        ];

        if ($this->request->isPost()) {
            $this->csrf->check();
            // Normalize submitted fields and constrain role/XP to allowed values.
            $form['username'] = trim($this->request->post('username'));
            $form['email'] = trim($this->request->post('email'));
            $form['role'] = $isSelf ? 'admin' : ($this->request->post('role') === 'admin' ? 'admin' : 'user');
            $form['xp'] = filter_var(
                $this->request->postRaw('xp') ?? 0,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 0, 'max_range' => 10000000]]
            );

            $errors = $this->userAdmin->save($editing ? $id : null, $form, $this->request->post('password'));
            if (!$errors) {
                $this->flash->add('success', 'User saved.');
                $this->response->redirect(Url::page('admin'));
            }
        }

        return [
            'pageTitle' => $editing ? 'Edit user' : 'New user',
            'editing' => $editing,
            'isSelf' => $isSelf,
            'errors' => $errors,
            'form' => $form,
            'id' => $id,
        ];
    }

    // Month calendar for creating and reviewing showtimes; POST adds a showtime.
    public function showtimes(): array
    {
        $this->auth->requireAdmin();

        [$monthStart, , $gridStart, $gridEnd, $selectedDay] = $this->showtimeService->period(
            $this->request->query('day'),
            $this->request->query('month')
        );
        $dayQuery = static fn (DateTimeImmutable $date): string => '?day=' . $date->format('Y-m-d');
        $monthQuery = static fn (DateTimeImmutable $date): string => '?month=' . $date->format('Y-m');

        if ($this->request->isPost()) {
            $this->csrf->check();
            [$errors, $startsAt] = $this->showtimeService->create(
                $this->request->postRaw('movieID'),
                $this->request->postRaw('theaterID'),
                $this->request->postRaw('price'),
                $this->request->post('show_date'),
                $this->request->post('show_time')
            );

            if (!$errors) {
                $this->flash->add('success', 'Showtime added to the calendar.');
            }
            foreach ($errors as $error) {
                $this->flash->add('error', $error);
            }
            $this->response->redirect(Url::page('admin_showtimes') . $dayQuery($startsAt ?? $selectedDay));
        }

        return [
            'pageTitle' => 'Showtime calendar',
            'today' => new DateTimeImmutable('today'),
            'monthStart' => $monthStart,
            'gridStart' => $gridStart,
            'gridEnd' => $gridEnd,
            'selectedDay' => $selectedDay,
            'selectedKey' => $selectedDay->format('Y-m-d'),
            'movies' => $this->movies->options(),
            'theaters' => $this->showtimes->theaterOptions(),
            'showsByDate' => $this->showtimeService->showsByDate($gridStart, $gridEnd),
            'dayQuery' => $dayQuery,
            'monthQuery' => $monthQuery,
            'movieHue' => static fn (int $movieId): int => ($movieId * 67) % 360,
            'timePresets' => ['12:00', '15:00', '18:00', '21:00'],
            'monthNames' => [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        ];
    }

    // News posts shown on the home page; POST creates a post or deletes one.
    public function news(): array
    {
        $this->auth->requireAdmin();

        $form = ['title' => '', 'body' => ''];
        $errors = [];

        if ($this->request->isPost()) {
            $this->csrf->check();

            if ($this->request->post('action') === 'delete') {
                $error = $this->newsService->delete($this->request->postInt('newsID'));
                $error ? $this->flash->add('error', $error) : $this->flash->add('success', 'News post deleted.');
                $this->response->redirect(Url::page('admin_news'));
            }

            $form['title'] = trim($this->request->post('title'));
            $form['body'] = trim($this->request->post('body'));
            $errors = $this->newsService->create($form['title'], $form['body'], $this->request->file('image'));
            if (!$errors) {
                $this->flash->add('success', 'News post published on the home page.');
                $this->response->redirect(Url::page('admin_news'));
            }
        }

        return [
            'pageTitle' => 'Manage news',
            'form' => $form,
            'errors' => $errors,
            'posts' => $this->newsService->latest(50),
        ];
    }
}
