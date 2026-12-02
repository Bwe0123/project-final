<?php
/**
 * SQL for "password_resets" — one-time "Forgot password" links.
 *
 * Only the SHA-256 hash of a token is stored. Even someone who reads the
 * database can't use the links, because the real token exists only in the link.
 */

declare(strict_types=1);

final class PasswordResetRepository extends Repository
{
    public function create(string $tokenHash, int $userId, DateTimeImmutable $expiresAt): void
    {
        $this->execute(
            'INSERT INTO password_resets (token_hash, user_id, expires_at) VALUES (:tokenHash, :userId, :expiresAt)',
            ['tokenHash' => $tokenHash, 'userId' => $userId, 'expiresAt' => $expiresAt->format(DATE_ATOM)]
        );
    }

    /** A link that exists, was not used yet and has not expired — or null. */
    public function findValid(string $tokenHash): ?array
    {
        $row = $this->fetchOne(
            'SELECT user_id FROM password_resets
             WHERE token_hash = :tokenHash AND used_at IS NULL AND expires_at > now()',
            ['tokenHash' => $tokenHash]
        );
        return $row === null ? null : ['userId' => (int) $row['user_id']];
    }

    /** After a successful reset all links of the user stop working. */
    public function markAllUsed(int $userId): void
    {
        $this->execute(
            'UPDATE password_resets SET used_at = now() WHERE user_id = :userId AND used_at IS NULL',
            ['userId' => $userId]
        );
    }
}
