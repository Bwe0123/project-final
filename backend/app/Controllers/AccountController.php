<?php
/**
 * API of accounts: register, log in / out, "who am I", profile, quiz answers, forgot password.
 *
 * Every controller method follows the same 3 steps:
 *   1. guard   — who may call it (Auth::requireUser / requireAdmin);
 *   2. input   — check the data with a Validator;
 *   3. action  — call a service or a repository and return the result (it becomes JSON).
 */

declare(strict_types=1);

final class AccountController
{
    private AccountService $accounts;
    private UserRepository $users;

    public function __construct()
    {
        $this->accounts = new AccountService();
        $this->users = new UserRepository();
    }

    /** GET /api/me — the logged in user, or null for guests (not an error). */
    public function me(Request $request): ?array
    {
        return Auth::user();
    }

    /** GET /api/csrf-token — for clients that don't load our pages, e.g. the automated tests. */
    public function csrfToken(Request $request): array
    {
        return ['csrfToken' => Csrf::token()];
    }

    /** POST /api/register */
    public function register(Request $request): array
    {
        $form = new Validator($request->body());
        $profile = $this->readProfileForm($form);
        $password = $form->password();

        return $this->accounts->register($profile, $password);
    }

    /** POST /api/login */
    public function logIn(Request $request): array
    {
        $form = new Validator($request->body());
        return $this->accounts->logIn($form->email(), $form->enteredPassword());
    }

    /** POST /api/logout */
    public function logOut(Request $request): array
    {
        Auth::logOut();
        return ['ok' => true];
    }

    /**
     * PATCH /api/me — edit the profile.
     * photo: not sent = keep the old one, "" = remove it, "data:image/..." = new photo.
     * password: empty = keep the old one.
     */
    public function updateProfile(Request $request): array
    {
        $user = Auth::requireUser();
        $form = new Validator($request->body());

        $profile = $this->readProfileForm($form);
        if ($request->input('photo') === null) {
            $profile['photo'] = null;
        }
        $newPassword = $request->input('password', '') === '' ? '' : $form->password();

        return $this->accounts->updateProfile($user, $profile, $newPassword);
    }

    /** PUT /api/me/preferences — answers of the "Find my trip" quiz, shown on the home page later. */
    public function savePreferences(Request $request): array
    {
        $user = Auth::requireUser();
        $form = new Validator($request->body());

        $this->users->savePreferences($user['id'], [
            'interests' => $form->listOf('interests', (new LookupRepository())->findCategoryCodes(), 'Pick at least one activity'),
            'level' => $form->oneOf('level', array_keys(Labels::DIFFICULTY), 'Choose your fitness level'),
            'budget' => $form->integer('budget', 5000, 120000, 'Budget must be from 5 000 to 120 000 ₸'),
            'length' => $form->oneOf('length', Labels::TRIP_LENGTHS, 'Choose how long the trip should be'),
            'month' => $form->integer('month', 1, 12, 'Choose a month'),
            'company' => $form->oneOf('company', array_keys(Labels::GROUP_TYPES), "Tell us who you're going with"),
        ]);
        return $this->users->findById($user['id']);
    }

    /**
     * POST /api/password-reset — step 1 of "Forgot password".
     * There is no mail server in this project: the link is written to the server log,
     * and in development mode it is also sent back so the page can show it.
     */
    public function requestPasswordReset(Request $request): array
    {
        $email = (new Validator($request->body()))->email();
        $link = $this->accounts->createPasswordResetLink($email);

        if ($link !== null) {
            error_log("[Tropa] Password reset link for $email: $link");
        }
        $showLink = $link !== null && !Config::isProduction();

        return ['ok' => true, 'demoResetLink' => $showLink ? $link : null];
    }

    /** POST /api/password-reset/confirm — step 2: set the new password with the link's token. */
    public function resetPassword(Request $request): array
    {
        $form = new Validator($request->body());
        $token = $form->requiredText('token', 'This reset link is wrong or has expired. Ask for a new one.', 64);
        $email = $this->accounts->resetPassword($token, $form->password());

        return ['email' => $email];
    }

    /** Fields shared by the register form and the profile form. */
    private function readProfileForm(Validator $form): array
    {
        return [
            'firstName' => $form->requiredText('firstName', 'Enter your first name', 40),
            'lastName' => $form->requiredText('lastName', 'Enter your last name', 40),
            'email' => $form->email(),
            'phone' => $form->optionalPhone(),
            'birthDate' => $form->optionalBirthDate(),
            'photo' => $form->optionalImage('photo', 500_000),
        ];
    }
}
