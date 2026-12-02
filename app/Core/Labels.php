<?php
/**
 * Fixed lists of allowed values and the text shown for them.
 * The keys are what the database stores; the values are what people see.
 * (The website has the same lists in js/data/constants.js.)
 */

declare(strict_types=1);

final class Labels
{
    public const DIFFICULTY = [
        'easy' => 'Easy',
        'moderate' => 'Moderate',
        'hard' => 'Hard',
    ];

    public const GROUP_TYPES = [
        'solo' => 'Solo',
        'couple' => 'Couple',
        'friends' => 'Friends',
        'family' => 'Family with kids',
    ];

    /** Answers to "How long?" in the quiz. */
    public const TRIP_LENGTHS = ['day', 'weekend', 'long'];

    public const MONTHS = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December',
    ];

    public const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
}
