<?php
/**
 * Saving adventures from the admin form.
 *
 * One adventure is stored in four tables (adventures, adventure_months,
 * adventure_group_types, adventure_includes). A TRANSACTION makes sure they
 * are always saved together: if the last insert fails, the first ones are
 * rolled back, so there is never a trip without its months.
 */

declare(strict_types=1);

final class AdventureService
{
    private AdventureRepository $adventures;

    public function __construct()
    {
        $this->adventures = new AdventureRepository();
    }

    /** $adventure is the checked form (see AdventureController::readAdventureForm). */
    public function create(array $adventure): array
    {
        $id = Database::transaction(function () use ($adventure): int {
            $id = $this->adventures->create($adventure);
            $this->saveLists($id, $adventure);
            return $id;
        });
        return $this->adventures->findById($id);
    }

    public function update(int $id, array $adventure): array
    {
        Database::transaction(function () use ($id, $adventure): void {
            if (!$this->adventures->update($id, $adventure)) {
                throw HttpException::notFound('Adventure not found');
            }
            $this->saveLists($id, $adventure);
        });
        return $this->adventures->findById($id);
    }

    /** Bookings of a deleted trip stay in the history: their adventure_id becomes NULL. */
    public function delete(int $id): void
    {
        if (!$this->adventures->delete($id)) {
            throw HttpException::notFound('Adventure not found');
        }
    }

    private function saveLists(int $id, array $adventure): void
    {
        $this->adventures->replaceMonths($id, $adventure['months']);
        $this->adventures->replaceGroupTypes($id, $adventure['groupTypes']);
        $this->adventures->replaceIncludes($id, $adventure['includes']);
    }
}
