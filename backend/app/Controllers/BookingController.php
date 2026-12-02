<?php
/**
 * API of bookings. A customer books and sees / cancels their own bookings;
 * the admin sees all bookings and changes their status.
 */

declare(strict_types=1);

final class BookingController
{
    private BookingRepository $bookings;
    private BookingService $bookingService;

    public function __construct()
    {
        $this->bookings = new BookingRepository();
        $this->bookingService = new BookingService();
    }

    /** POST /api/bookings — the price is counted on the server, never taken from the browser. */
    public function store(Request $request): array
    {
        $user = Auth::requireUser();
        $form = new Validator($request->body());

        $booking = [
            'adventureId' => $form->integer('adventureId', 1, PHP_INT_MAX, 'Choose an adventure first'),
            'date' => $form->date('date', 'Choose a date'),
            'people' => $form->integer('people', 1, 40, 'Number of people must be a whole number from 1 to 40'),
            'gear' => $form->boolean('gear'),
            'pickup' => $form->boolean('pickup'),
            'phone' => $form->requiredPhone('phone', 'We need a phone number to contact you before the trip'),
            'notes' => $form->optionalText('notes', BookingService::NOTES_MAX_LENGTH, 'Please keep notes under 300 characters'),
        ];
        if (!$form->boolean('agree')) {
            throw HttpException::badRequest('Please accept the cancellation rules', 'agree');
        }

        return $this->bookingService->createBooking($user, $booking);
    }

    /** GET /api/bookings/mine */
    public function mine(Request $request): array
    {
        $user = Auth::requireUser();
        return $this->bookings->findByUser($user['id']);
    }

    /** GET /api/bookings/{id} — only the owner or an admin. */
    public function show(Request $request, int $id): array
    {
        $user = Auth::requireUser();
        return $this->bookingService->findVisibleBooking($user, $id);
    }

    /** POST /api/bookings/{id}/cancel — the owner cancels a future booking. */
    public function cancel(Request $request, int $id): array
    {
        $user = Auth::requireUser();
        return $this->bookingService->cancelByCustomer($user, $id);
    }

    /** GET /api/bookings?status=Pending&q=dana — admin list with filters. */
    public function index(Request $request): array
    {
        Auth::requireAdmin();
        $filters = new Validator($request->queryParams());

        return $this->bookings->findForAdmin(
            $filters->optionalOneOf('status', BookingService::STATUSES, '', 'Unknown status'),
            $filters->optionalText('q', 100)
        );
    }

    /** PATCH /api/bookings/{id}/status — admin only. */
    public function updateStatus(Request $request, int $id): array
    {
        $admin = Auth::requireAdmin();
        $status = (new Validator($request->body()))->oneOf('status', BookingService::STATUSES, 'Unknown status');

        return $this->bookingService->changeStatus($admin, $id, $status);
    }
}
