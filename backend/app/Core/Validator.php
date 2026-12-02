<?php
/**
 * Server-side validation of the data a form (or the address bar) sends.
 *
 * The website checks the forms too (js/core/validation.js), but anyone can send
 * a request without our website — from the console, Postman or a bot. So the
 * server checks everything again and never trusts the input.
 *
 * Each method returns the CLEAN value, or throws HttpException 400 with the name
 * of the wrong field, and the page shows the message under that field:
 *
 *     $form  = new Validator($request->body());
 *     $email = $form->email();
 *     $days  = $form->integer('days', 1, 14, 'Days must be a whole number from 1 to 14');
 */

declare(strict_types=1);

final class Validator
{
    private const EMAIL_PATTERN = '/^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i';
    private const PHONE_PATTERN = '/^(\+7|8)7\d{9}$/';          // Kazakhstan mobile: +7 7xx xxx xx xx
    private const PASSWORD_MIN_LENGTH = 8;
    private const MIN_AGE = 14;
    private const MAX_AGE = 110;
    private const MAX_IMAGE_LENGTH = 2_000_000;                 // about 1.5 MB of picture as text

    public function __construct(private readonly array $data)
    {
    }

    public function requiredText(string $field, string $emptyMessage, int $maxLength = 200): string
    {
        $value = $this->text($field);
        if ($value === '') {
            throw HttpException::badRequest($emptyMessage, $field);
        }
        $this->checkMaxLength($field, $value, $maxLength);
        return $value;
    }

    public function optionalText(string $field, int $maxLength, ?string $tooLongMessage = null): string
    {
        $value = $this->text($field);
        $this->checkMaxLength($field, $value, $maxLength, $tooLongMessage);
        return $value;
    }

    /** Required text with a minimum and a maximum length, e.g. a message of 20–1000 characters. */
    public function textBetween(string $field, int $minLength, int $maxLength, string $emptyMessage, string $tooShortMessage): string
    {
        $value = $this->requiredText($field, $emptyMessage, $maxLength);
        if (mb_strlen($value) < $minLength) {
            throw HttpException::badRequest($tooShortMessage, $field);
        }
        return $value;
    }

    /** Also makes the email lower case, so "Dana@Mail.com" and "dana@mail.com" are the same account. */
    public function email(string $field = 'email'): string
    {
        $email = mb_strtolower($this->requiredText($field, 'Enter your email', 254));
        if (!preg_match(self::EMAIL_PATTERN, $email)) {
            throw HttpException::badRequest('Please enter a valid email, like name@mail.com', $field);
        }
        return $email;
    }

    /** At least 8 characters, letters and numbers. The password is not trimmed: spaces count. */
    public function password(string $field = 'password'): string
    {
        $password = $this->rawText($field);
        if (mb_strlen($password) < self::PASSWORD_MIN_LENGTH) {
            throw HttpException::badRequest('Password is too short — use at least 8 characters', $field);
        }
        if (!preg_match('/[a-z]/i', $password) || !preg_match('/\d/', $password)) {
            throw HttpException::badRequest('Use both letters and numbers in the password', $field);
        }
        return $password;
    }

    /** Login form: any non-empty password (the strength rules are checked only when one is created). */
    public function enteredPassword(string $field = 'password'): string
    {
        $password = $this->rawText($field);
        if ($password === '') {
            throw HttpException::badRequest('Enter your password', $field);
        }
        return $password;
    }

    /** Empty is allowed. Spaces, dashes and brackets are ignored: "+7 (701) 123-45-67" is fine. */
    public function optionalPhone(string $field = 'phone'): string
    {
        $phone = $this->text($field);
        $digits = preg_replace('/[\s\-()]/', '', $phone);
        if ($phone !== '' && !preg_match(self::PHONE_PATTERN, $digits)) {
            throw HttpException::badRequest('Phone should look like +7 701 123 45 67', $field);
        }
        return $phone;
    }

    public function requiredPhone(string $field, string $emptyMessage): string
    {
        $this->requiredText($field, $emptyMessage, 20);
        return $this->optionalPhone($field);
    }

    /** Empty → null. Otherwise a real date that makes the person 14–110 years old. */
    public function optionalBirthDate(string $field = 'birthDate'): ?string
    {
        if ($this->text($field) === '') {
            return null;
        }
        $birthDate = $this->parseDate($field, 'Enter a real date of birth');
        $age = $birthDate->diff(new DateTimeImmutable('today'))->y;
        $isInFuture = $birthDate > new DateTimeImmutable('today');

        if ($isInFuture || $age < self::MIN_AGE || $age > self::MAX_AGE) {
            throw HttpException::badRequest('Enter a real date of birth (you must be at least 14)', $field);
        }
        return $birthDate->format('Y-m-d');
    }

    public function date(string $field, string $emptyMessage): DateTimeImmutable
    {
        if ($this->text($field) === '') {
            throw HttpException::badRequest($emptyMessage, $field);
        }
        return $this->parseDate($field, 'Enter a valid date');
    }

    /** A whole number between $min and $max. "12" and 12 are fine, "12.5" and "12abc" are not. */
    public function integer(string $field, int $min, int $max, string $message): int
    {
        $number = filter_var($this->data[$field] ?? null, FILTER_VALIDATE_INT);
        if ($number === false || $number < $min || $number > $max) {
            throw HttpException::badRequest($message, $field);
        }
        return $number;
    }

    /** Like integer(), but a missing or empty value gives $default. */
    public function optionalInteger(string $field, int $min, int $max, int $default, string $message): int
    {
        $value = $this->data[$field] ?? '';
        return $value === '' || $value === null ? $default : $this->integer($field, $min, $max, $message);
    }

    /** The value must be one of the allowed ones (e.g. a difficulty). */
    public function oneOf(string $field, array $allowed, string $message): string
    {
        $value = $this->text($field);
        if (!in_array($value, $allowed, true)) {
            throw HttpException::badRequest($message, $field);
        }
        return $value;
    }

    /** Like oneOf(), but an empty value gives $default. */
    public function optionalOneOf(string $field, array $allowed, string $default, string $message): string
    {
        return $this->text($field) === '' ? $default : $this->oneOf($field, $allowed, $message);
    }

    /** A non-empty list where every item is allowed, e.g. months [5, 6, 7]. Duplicates are removed. */
    public function listOf(string $field, array $allowed, string $message): array
    {
        $list = $this->data[$field] ?? null;
        if (!is_array($list) || $list === []) {
            throw HttpException::badRequest($message, $field);
        }
        foreach ($list as $item) {
            if (!in_array($item, $allowed, true)) {
                throw HttpException::badRequest($message, $field);
            }
        }
        return array_values(array_unique($list));
    }

    /** Checkboxes: only a real JSON true counts as "ticked". */
    public function boolean(string $field): bool
    {
        return ($this->data[$field] ?? false) === true;
    }

    /**
     * Photos are sent as "data:image/jpeg;base64,..." text (the browser makes them small first),
     * or as a link: "images/adventures/charyn.jpg" or "https://...".
     */
    public function optionalImage(string $field, int $maxLength = self::MAX_IMAGE_LENGTH): string
    {
        $value = $this->text($field);
        // the whole value is checked, so nothing like '" onerror="...' can hide after the prefix
        $isDataImage = preg_match('#^data:image/(jpeg|png|webp|gif);base64,[A-Za-z0-9+/]+={0,2}$#', $value) === 1;
        $isLink = preg_match('#^(https?://|images/)[^\s"\'<>]+$#', $value) === 1;

        if ($value !== '' && !$isDataImage && !$isLink) {
            throw HttpException::badRequest('The photo must be an image (JPG, PNG or WEBP) or a link to one', $field);
        }
        $this->checkMaxLength($field, $value, $maxLength, 'The photo is too big — try a smaller one');
        return $value;
    }

    public function requiredImage(string $field, string $emptyMessage): string
    {
        if ($this->text($field) === '') {
            throw HttpException::badRequest($emptyMessage, $field);
        }
        return $this->optionalImage($field);
    }

    /** The value exactly as typed (passwords: spaces are part of them). */
    private function rawText(string $field): string
    {
        $value = $this->data[$field] ?? '';
        return is_string($value) ? $value : '';
    }

    /** The value without spaces around it; numbers are accepted as text too. */
    private function text(string $field): string
    {
        $value = $this->data[$field] ?? '';
        return is_string($value) || is_int($value) ? trim((string) $value) : '';
    }

    private function checkMaxLength(string $field, string $value, int $maxLength, ?string $message = null): void
    {
        if (mb_strlen($value) > $maxLength) {
            throw HttpException::badRequest($message ?? "Must be $maxLength characters or less", $field);
        }
    }

    /** Accepts only real calendar dates in the format 2026-12-31 (2026-02-30 is rejected). */
    private function parseDate(string $field, string $message): DateTimeImmutable
    {
        $value = $this->text($field);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw HttpException::badRequest($message, $field);
        }
        return $date;
    }
}
