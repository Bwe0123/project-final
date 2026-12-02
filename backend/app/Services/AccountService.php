<?php
/**
 * Business rules of accounts: registration, login, profile, password reset.
 *
 * Pattern: SERVICE LAYER — the rules live here, not in the controller.
 * The controller has already checked the format of the input (Validator);
 * the service checks the rules that need the database ("is the email free?")
 * and decides what happens.
 */

declare(strict_types=1);

final class AccountService
{
    private const MAX_FAILED_LOGINS = 5;
    private const LOGIN_LOCK_SECONDS = 5 * 60;
    private const RESET_LINK_LIFETIME = '+1 hour';

    private UserRepository $users;
    private PasswordResetRepository $passwordResets;

    public function __construct()
    {
        $this->users = new UserRepository();
        $this->passwordResets = new PasswordResetRepository();
    }

    /** Creates the account. password_hash() makes a bcrypt hash with a random salt. */
    public function register(array $profile, string $password): array
    {
        $this->assertEmailIsFree($profile['email']);

        $userId = $this->users->create($profile + ['passwordHash' => password_hash($password, PASSWORD_DEFAULT)]);
        return $this->users->findById($userId);
    }

    /**
     * Checks email + password and starts the session.
     * The same message for "no such email" and "wrong password", so nobody can
     * find out which emails are registered. After 5 failed tries — a 5 minute pause.
     */
    public function logIn(string $email, string $password): array
    {
        $this->assertNotLockedOut();

        $user = $this->users->findByEmailWithPasswordHash($email);
        if ($user === null || !password_verify($password, $user['passwordHash'])) {
            $this->rememberFailedLogin();
            throw HttpException::unauthorized('The email or the password is wrong', 'password');
        }

        $this->forgetFailedLogins();
        Auth::logIn($user['id']);
        return $this->users->findById($user['id']);
    }

    /**
     * Saves the edited profile. An empty $newPassword keeps the old one.
     * $profile['photo'] === null means "keep the old photo".
     */
    public function updateProfile(array $user, array $profile, string $newPassword): array
    {
        $this->assertEmailIsFree($profile['email'], $user['id']);

        $profile['photo'] ??= $user['photo'];
        $this->users->updateProfile($user['id'], $profile);

        if ($newPassword !== '') {
            $this->users->updatePasswordHash($user['id'], password_hash($newPassword, PASSWORD_DEFAULT));
        }
        return $this->users->findById($user['id']);
    }

    /**
     * Step 1 of "Forgot password": creates a one-time link valid for 1 hour.
     * Returns the link, or null if the email is not registered
     * (the browser gets the same answer in both cases).
     */
    public function createPasswordResetLink(string $email): ?string
    {
        $user = $this->users->findByEmailWithPasswordHash($email);
        if ($user === null) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $this->passwordResets->create(hash('sha256', $token), $user['id'], new DateTimeImmutable(self::RESET_LINK_LIFETIME));
        return frontend_url('forgot.html?token=' . $token);
    }

    /**
     * Step 2: the link is opened, the user sets a new password.
     * One transaction: the new password and "link used" are saved together.
     * Returns the email, so the login form can be filled in.
     */
    public function resetPassword(string $token, string $newPassword): string
    {
        return Database::transaction(function () use ($token, $newPassword): string {
            $reset = $this->passwordResets->findValid(hash('sha256', $token))
                ?? throw HttpException::badRequest('This reset link is wrong or has expired. Ask for a new one.');

            $this->users->updatePasswordHash($reset['userId'], password_hash($newPassword, PASSWORD_DEFAULT));
            $this->passwordResets->markAllUsed($reset['userId']);
            return $this->users->findById($reset['userId'])['email'];
        });
    }

    private function assertEmailIsFree(string $email, int $exceptUserId = 0): void
    {
        if ($this->users->isEmailTaken($email, $exceptUserId)) {
            throw HttpException::conflict('An account with this email already exists', 'email');
        }
    }

    /* ---------- protection against password guessing ---------- */

    private function assertNotLockedOut(): void
    {
        $lockedUntil = Session::get('login_locked_until', 0);
        if ($lockedUntil > time()) {
            $minutes = (int) ceil(($lockedUntil - time()) / 60);
            throw new HttpException(429, "Too many failed attempts. Try again in $minutes min.");
        }
    }

    private function rememberFailedLogin(): void
    {
        $failedLogins = Session::get('failed_logins', 0) + 1;
        Session::set('failed_logins', $failedLogins);

        if ($failedLogins >= self::MAX_FAILED_LOGINS) {
            Session::set('login_locked_until', time() + self::LOGIN_LOCK_SECONDS);
            Session::set('failed_logins', 0);
        }
    }

    private function forgetFailedLogins(): void
    {
        Session::forget('failed_logins');
        Session::forget('login_locked_until');
    }
}
