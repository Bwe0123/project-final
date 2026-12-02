<?php
/**
 * API of reviews: list (everyone), add / edit / delete (the author), delete (admin).
 */

declare(strict_types=1);

final class ReviewController
{
    private ReviewRepository $reviews;
    private ReviewService $reviewService;
    private AdventureRepository $adventures;

    public function __construct()
    {
        $this->reviews = new ReviewRepository();
        $this->reviewService = new ReviewService();
        $this->adventures = new AdventureRepository();
    }

    /** GET /api/adventures/{id}/reviews — the reviews, the summary and what the current user may do. */
    public function index(Request $request, int $adventureId): array
    {
        $this->assertAdventureExists($adventureId);
        $user = Auth::user();

        return [
            'summary' => $this->reviews->findSummary($adventureId),
            'reviews' => $this->reviews->findByAdventure($adventureId),
            'canReview' => $this->reviewService->canReview($user, $adventureId),
            'currentUserId' => $user['id'] ?? null,
            'isAdmin' => Auth::isAdmin(),
        ];
    }

    /** POST /api/adventures/{id}/reviews */
    public function store(Request $request, int $adventureId): array
    {
        $user = Auth::requireUser();
        $this->assertAdventureExists($adventureId);
        [$rating, $comment] = $this->readReviewForm($request);

        return $this->reviewService->add($user, $adventureId, $rating, $comment);
    }

    /** PUT /api/reviews/{id} — only the author. */
    public function update(Request $request, int $id): array
    {
        $user = Auth::requireUser();
        [$rating, $comment] = $this->readReviewForm($request);

        return $this->reviewService->update($user, $id, $rating, $comment);
    }

    /** DELETE /api/reviews/{id} — the author or an admin. */
    public function destroy(Request $request, int $id): array
    {
        $user = Auth::requireUser();
        $this->reviewService->delete($user, $id);
        return ['ok' => true];
    }

    private function readReviewForm(Request $request): array
    {
        $form = new Validator($request->body());
        return [
            $form->integer('rating', 1, 5, 'Choose from 1 to 5 stars'),
            $form->textBetween('comment', 10, 1000, 'Write a few words about the trip', 'Please write at least 10 characters'),
        ];
    }

    private function assertAdventureExists(int $adventureId): void
    {
        if (!$this->adventures->exists($adventureId)) {
            throw HttpException::notFound('Adventure not found');
        }
    }
}
