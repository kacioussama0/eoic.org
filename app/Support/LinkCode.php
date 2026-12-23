<?php

namespace App\Support;

/**
 * Turns record numbers into codes such as "k7m2x9q" for public addresses, and back.
 * The code gives away neither the number nor how many records exist. It is not a password:
 * whether a page may be read is decided by the page itself.
 */
class LinkCode
{
    // No vowels, so codes never spell words; no 0 or 1, so they are easy to read out.
    private const LETTERS = '23456789bcdfghjklmnpqrstvwxyz';
    private const LENGTH = 7;
    private const HALF = 17; // bits; both halves together fit in 7 letters

    public static function encode(int $id, string $section): string
    {
        [$left, $right] = [$id >> self::HALF, $id & self::mask()];
        foreach ([0, 1, 2, 3] as $round) {
            [$left, $right] = [$right, $left ^ self::mix($right, $round, $section)];
        }

        $number = ($left << self::HALF) | $right;
        for ($code = '', $i = 0; $i < self::LENGTH; $i++) {
            $code = self::LETTERS[$number % 29] . $code;
            $number = intdiv($number, 29);
        }

        return $code;
    }

    /** Null when the text is not a code. */
    public static function decode(string $code, string $section): ?int
    {
        if (! preg_match('/^[' . self::LETTERS . ']{' . self::LENGTH . '}$/D', $code)) {
            return null;
        }

        $number = 0;
        foreach (str_split($code) as $letter) {
            $number = $number * 29 + strpos(self::LETTERS, $letter);
        }

        [$left, $right] = [$number >> self::HALF, $number & self::mask()];
        foreach ([3, 2, 1, 0] as $round) {
            [$left, $right] = [$right ^ self::mix($left, $round, $section), $left];
        }
        $id = ($left << self::HALF) | $right;

        return $id > 0 && $id < 2 ** 31 && self::encode($id, $section) === $code ? $id : null;
    }

    private static function mix(int $half, int $round, string $section): int
    {
        return hexdec(substr(hash_hmac('sha256', "$section:$round:$half", config('seo.link_key')), 0, 8)) & self::mask();
    }

    private static function mask(): int
    {
        return (1 << self::HALF) - 1;
    }
}
