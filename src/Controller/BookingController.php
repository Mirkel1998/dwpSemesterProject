<?php

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Url;
use App\Repository\BookingRepository;
use App\Repository\ShowtimeRepository;
use App\Service\BookingService;
use PDOException;

// The booking flow: pick seats, pay, and view the resulting ticket.
final class BookingController
{
    private const PENDING = 'pending_booking';

    public function __construct(
        private Request $request,
        private Response $response,
        private Csrf $csrf,
        private Session $session,
        private Flash $flash,
        private Auth $auth,
        private ShowtimeRepository $showtimes,
        private BookingRepository $bookings,
        private BookingService $service
    ) {
    }

    // Seat selection: validate the chosen seats and hold them until payment.
    public function book(): array
    {
        $user = $this->auth->requireLogin();

        // Accept the showing ID from either the initial URL or the submitted form.
        $id = $this->request->queryInt('showtime') ?: $this->request->postInt('showtime');
        $show = $this->showtimes->findBookable($id);
        if (!$show) {
            $this->response->notFound('Showing not found or already started.');
        }

        [$discount, $price] = $this->service->quote($show, (int) $user['level']);
        $errors = [];

        if ($this->request->isPost()) {
            $this->csrf->check();
            [$seats, $errors] = $this->service->selectSeats($this->request->postRaw('seats'), $show);
            if (!$errors) {
                // Hold the selection until the payment page confirms the booking.
                $this->session->set(self::PENDING, ['showtimeID' => (int) $show['showtimeID'], 'seats' => $seats]);
                $this->response->redirect(Url::page('pay'));
            }
        }

        return [
            'pageTitle' => 'Book ' . $show['title'],
            'show' => $show,
            'discount' => $discount,
            'price' => $price,
            'errors' => $errors,
            'taken' => $this->bookings->takenSeats((int) $show['showtimeID']),
        ];
    }

    // Checkout: confirming saves the held seats and awards the booking rewards.
    public function pay(): array
    {
        $user = $this->auth->requireLogin();

        $pending = $this->session->get(self::PENDING);
        if (!$pending || empty($pending['seats'])) {
            $this->flash->add('error', 'Your seat selection has expired. Pick your seats again.');
            $this->response->redirect(Url::page('movies'));
        }

        $show = $this->showtimes->findBookable((int) $pending['showtimeID']);
        if (!$show) {
            $this->session->forget(self::PENDING);
            $this->flash->add('error', 'That showing has already started or no longer exists.');
            $this->response->redirect(Url::page('movies'));
        }

        $seats = $pending['seats'];
        [$discount, $price] = $this->service->quote($show, (int) $user['level']);
        $total = count($seats) * $price;

        if ($this->request->isPost()) {
            $this->csrf->check();
            try {
                $this->service->book((int) $user['userID'], $show, $seats, $price);
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') {
                    $this->session->forget(self::PENDING);
                    $this->flash->add('error', 'Someone just took one of those seats. Pick again.');
                } else {
                    error_log($ex->getMessage());
                    $this->flash->add('error', 'Booking failed. Try again.');
                }
                $this->response->redirect(Url::page('book', ['showtime' => (int) $show['showtimeID']]));
            }

            $this->session->forget(self::PENDING);
            $this->flash->add('success', 'Booked ' . count($seats) . ' seat(s) for ' . $show['title'] . ' - ' . $total . ' kr.');
            $this->response->redirect(Url::page('profile', ['view' => 'tickets']));
        }

        return [
            'pageTitle' => 'Payment - ' . $show['title'],
            'show' => $show,
            'seats' => $seats,
            'discount' => $discount,
            'price' => $price,
            'total' => $total,
            'seatLabels' => array_map(fn (array $s): string => chr(64 + $s[0]) . $s[1], $seats),
        ];
    }

    // Digital ticket: only the signed-in user's own bookings are visible.
    public function ticket(): array
    {
        $user = $this->auth->requireLogin();

        $bookingId = $this->request->queryInt('id');
        $ticket = $bookingId ? $this->bookings->findTicket($bookingId, (int) $user['userID']) : null;
        if (!$ticket) {
            $this->response->notFound('Ticket not found.');
        }

        $seats = $this->bookings->seatsOfTicket((int) $user['userID'], $ticket);
        $reference = $ticket['booking_ref'] ?? 'PC-' . str_pad((string) $ticket['bookingID'], 6, '0', STR_PAD_LEFT);

        // A decorative barcode derived from the reference, so each ticket looks distinct.
        $barcodeBars = [];
        foreach (str_split(md5($reference)) as $char) {
            $barcodeBars[] = hexdec($char) % 3 + 1;
        }

        return [
            'pageTitle' => 'Ticket: ' . $ticket['title'],
            'user' => $user,
            'ticket' => $ticket,
            'seats' => $seats,
            'seatLabels' => array_map(
                static fn (array $seat): string => chr(64 + (int) $seat['seat_row']) . (int) $seat['seat_number'],
                $seats
            ),
            'total' => array_sum(array_map(static fn (array $seat): int => (int) $seat['price_paid'], $seats)),
            'reference' => $reference,
            'startsAt' => strtotime($ticket['starts_at']),
            'barcodeBars' => $barcodeBars,
        ];
    }
}
