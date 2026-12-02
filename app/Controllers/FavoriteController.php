<?php
/**
 * API of "saved trips" (the heart button on the details page).
 */

declare(strict_types=1);

final class FavoriteController
{
    private FavoriteRepository $favorites;
    private AdventureRepository $adventures;

    public function __construct()
    {
        $this->favorites = new FavoriteRepository();
        $this->adventures = new AdventureRepository();
    }

    /** GET /api/favorites — my saved trips. */
    public function index(Request $request): array
    {
        $user = Auth::requireUser();
        return $this->favorites->findAdventuresOfUser($user['id']);
    }

    /** POST /api/favorites/{adventureId} — save a trip. */
    public function store(Request $request, int $adventureId): array
    {
        $user = Auth::requireUser();
        if (!$this->adventures->exists($adventureId)) {
            throw HttpException::notFound('Adventure not found');
        }

        $this->favorites->add($user['id'], $adventureId);
        return ['adventureId' => $adventureId, 'isFavorite' => true];
    }

    /** DELETE /api/favorites/{adventureId} — remove it from the saved trips. */
    public function destroy(Request $request, int $adventureId): array
    {
        $user = Auth::requireUser();
        $this->favorites->remove($user['id'], $adventureId);
        return ['adventureId' => $adventureId, 'isFavorite' => false];
    }
}
