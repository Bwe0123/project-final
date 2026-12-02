<?php
/**
 * Business rules of reviews:
 *  - you can review a trip only after you COMPLETED it (honest reviews);
 *  - one review per trip; you can edit or delete your own review;
 *  - an administrator can delete any review (moderation), but not edit it.
 */

declare(strict_types=1);

final class ReviewService
{
    private ReviewRepository $reviews;
    private BookingRepository $bookings;

    public function __construct()
    {
        $this->reviews = new ReviewRepository();
        $this->bookings = new BookingRepository();
    }

    /** Whether the review form should be shown to this user on this trip. */
    public function canReview(?array $user, int $adventureId): bool
    {
        return $user !== null
            && $this->bookings->hasCompletedTrip($user['id'], $adventureId)
            && $this->reviews->findByUserAndAdventure($user['id'], $adventureId) === null;
    }

    public function add(array $user, int $adventureId, int $rating, string $comment): array
    {
        if (!$this->bookings->hasCompletedTrip($user['id'], $adventureId)) {
            throw HttpException::forbidden('You can review a trip only after you have been on it');
        }
        if ($this->reviews->findByUserAndAdventure($user['id'], $adventureId) !== null) {
            throw HttpException::conflict('You have already reviewed this trip — edit your review instead');
        }

        $reviewId = $this->reviews->create($user['id'], $adventureId, $rating, $comment);
        return $this->reviews->findById($reviewId);
    }

    public function update(array $user, int $reviewId, int $rating, string $comment): array
    {
        $review = $this->findOwnReview($user, $reviewId);
        $this->reviews->update($review['id'], $rating, $comment);
        return $this->reviews->findById($review['id']);
    }

    public function delete(array $user, int $reviewId): void
    {
        $review = $this->reviews->findById($reviewId);
        $isAllowed = $review !== null && ($review['userId'] === $user['id'] || $user['role'] === 'admin');

        if (!$isAllowed) {
            throw HttpException::notFound('Review not found');
        }
        $this->reviews->delete($reviewId);
    }

    /** Someone else's review looks like a missing one (404), so ids can't be probed. */
    private function findOwnReview(array $user, int $reviewId): array
    {
        $review = $this->reviews->findById($reviewId);
        if ($review === null || $review['userId'] !== $user['id']) {
            throw HttpException::notFound('Review not found');
        }
        return $review;
    }
}
