<?php
/**
 * API of the admin panel: dashboard numbers, users, contact messages, demo data reset.
 * Every method starts with Auth::requireAdmin() — the server checks the role on
 * EVERY request; hiding the menu link would not be enough.
 */

declare(strict_types=1);

final class AdminController
{
    private const LATEST_BOOKINGS_COUNT = 5;
    private const UPCOMING_DAYS = 60;
    private const TOP_ADVENTURES_COUNT = 5;
    private const ROLES = ['user', 'admin'];

    private ReportRepository $reports;
    private BookingRepository $bookings;
    private UserRepository $users;
    private MessageRepository $messages;

    public function __construct()
    {
        $this->reports = new ReportRepository();
        $this->bookings = new BookingRepository();
        $this->users = new UserRepository();
        $this->messages = new MessageRepository();
    }

    /** GET /api/admin/stats — everything the dashboard shows. */
    public function stats(Request $request): array
    {
        Auth::requireAdmin();
        return [
            'totals' => $this->reports->findTotals(),
            'byStatus' => $this->reports->countBookingsByStatus(),
            'latest' => $this->bookings->findLatest(self::LATEST_BOOKINGS_COUNT),
            'upcoming' => $this->reports->findUpcomingDepartures(self::UPCOMING_DAYS),
        ];
    }

    /**
     * GET /api/admin/reports?from=2026-01-01&to=2026-12-31 — the analytical SQL reports for a period
     * (the whole current year when no dates are given).
     */
    public function reports(Request $request): array
    {
        Auth::requireAdmin();
        $period = ReportPeriod::fromQuery($request->queryParams());

        return [
            'from' => $period->fromText(),
            'to' => $period->toText(),
            'monthlyRevenue' => $this->reports->findMonthlyRevenue($period),
            'topAdventures' => $this->reports->findTopAdventures($period, self::TOP_ADVENTURES_COUNT),
            'categoryPerformance' => $this->reports->findCategoryPerformance($period),
            'topCustomers' => $this->reports->findTopCustomers($period),
            'adventuresWithoutBookings' => $this->reports->findAdventuresWithoutBookings($period),
            'regionSummary' => $this->reports->findRegionSummary(),
        ];
    }

    /** GET /api/admin/users?q=dana */
    public function users(Request $request): array
    {
        Auth::requireAdmin();
        $search = (new Validator($request->queryParams()))->optionalText('q', 100);
        return $this->users->findAllWithBookingStats($search);
    }

    /** PATCH /api/admin/users/{id} — make someone an admin or a normal user. */
    public function updateUserRole(Request $request, int $id): array
    {
        $admin = Auth::requireAdmin();
        if ($id === $admin['id']) {
            throw HttpException::badRequest("You can't change your own role — ask another admin");
        }

        $role = (new Validator($request->body()))->oneOf('role', self::ROLES, 'Unknown role');
        if (!$this->users->updateRole($id, $role)) {
            throw HttpException::notFound('User not found');
        }
        return ['id' => $id, 'role' => $role];
    }

    /** DELETE /api/admin/users/{id} — also deletes their bookings and reviews (ON DELETE CASCADE). */
    public function deleteUser(Request $request, int $id): array
    {
        $admin = Auth::requireAdmin();
        if ($id === $admin['id']) {
            throw HttpException::badRequest("You can't delete your own account");
        }
        if (!$this->users->delete($id)) {
            throw HttpException::notFound('User not found');
        }
        return ['ok' => true];
    }

    /** GET /api/admin/messages — messages from the contact form. */
    public function messages(Request $request): array
    {
        Auth::requireAdmin();
        return $this->messages->findAll();
    }

    /** PATCH /api/admin/messages/{id} — { "isRead": true } */
    public function updateMessage(Request $request, int $id): array
    {
        Auth::requireAdmin();
        $isRead = (new Validator($request->body()))->boolean('isRead');

        if (!$this->messages->setRead($id, $isRead)) {
            throw HttpException::notFound('Message not found');
        }
        return ['id' => $id, 'isRead' => $isRead];
    }

    /** DELETE /api/admin/messages/{id} */
    public function deleteMessage(Request $request, int $id): array
    {
        Auth::requireAdmin();
        if (!$this->messages->delete($id)) {
            throw HttpException::notFound('Message not found');
        }
        return ['ok' => true];
    }

    /** POST /api/admin/reset — puts the original test data back (runs database/seed.sql). */
    public function resetDemoData(Request $request): array
    {
        Auth::requireAdmin();
        (new DemoDataRepository())->restore();
        return ['ok' => true];
    }
}
