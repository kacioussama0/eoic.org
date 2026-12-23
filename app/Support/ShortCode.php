<?php

namespace App\Support;

/**
 * Five-letter codes for shared links, such as eoic.org/YY8nJ. One code holds the page and its language,
 * so every language has its own link. Like LinkCode it depends on link_key, which must never change.
 */
class ShortCode
{
    // No vowels, so a code never equals a page name such as "posts"; no 0, 1 or l, which look alike.
    private const LETTERS = '23456789bcdfghjkmnpqrstvwxyzBCDFGHJKLMNPQRSTVWXYZ';
    private const LENGTH = 5;
    private const HALF = 14; // bits; both halves together fit in 5 letters
    private const SECTIONS = ['posts', 'books'];
    private const LOCALES = ['ar', 'en', 'fr'];

    public const PATTERN = '[' . self::LETTERS . ']{' . self::LENGTH . '}';

    public static function encode(int $id, string $section, string $locale): string
    {
        $number = $id * 6 + array_search($section, self::SECTIONS, true) * 3 + array_search($locale, self::LOCALES, true);
        [$left, $right] = [$number >> self::HALF, $number & self::mask()];
        foreach ([0, 1, 2, 3] as $round) {
            [$left, $right] = [$right, $left ^ self::mix($right, $round)];
        }

        $number = ($left << self::HALF) | $right;
        for ($code = '', $i = 0; $i < self::LENGTH; $i++) {
            $code = self::LETTERS[$number % 49] . $code;
            $number = intdiv($number, 49);
        }

        return $code;
    }

    /** [id, section, language], or null when the text is not a code. */
    public static function decode(string $code): ?array
    {
        if (! preg_match('/^' . self::PATTERN . '$/D', $code)) {
            return null;
        }

        $number = 0;
        foreach (str_split($code) as $letter) {
            $number = $number * 49 + strpos(self::LETTERS, $letter);
        }
        if ($number >= 1 << (2 * self::HALF)) {
            return null;
        }

        [$left, $right] = [$number >> self::HALF, $number & self::mask()];
        foreach ([3, 2, 1, 0] as $round) {
            [$left, $right] = [$right ^ self::mix($left, $round), $left];
        }
        $number = ($left << self::HALF) | $right;
        $id = intdiv($number, 6);

        return $id > 0 ? [$id, self::SECTIONS[intdiv($number % 6, 3)], self::LOCALES[$number % 3]] : null;
    }

    private static function mix(int $half, int $round): int
    {
        return hexdec(substr(hash_hmac('sha256', "short:$round:$half", config('seo.link_key')), 0, 8)) & self::mask();
    }

    private static function mask(): int
    {
        return (1 << self::HALF) - 1;
    }
}
