<?php
/**
 * "Reset demo data" in the admin panel: runs database/seed.sql again.
 * The file empties every table and inserts the original test data inside
 * its own BEGIN ... COMMIT, so the reset is all-or-nothing.
 */

declare(strict_types=1);

final class DemoDataRepository
{
    private const SEED_FILE = BASE_PATH . '/database/seed.sql';

    public function restore(): void
    {
        Database::connection()->exec(file_get_contents(self::SEED_FILE));
    }
}
