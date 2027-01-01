<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Core;

use function abs;
use function explode;
use function filter_var;
use function implode;
use function is_float;
use function ltrim;
use function rtrim;
use function sprintf;
use function str_repeat;
use function str_starts_with;
use function strlen;
use function strspn;
use function strtolower;
use function substr;
use function trim;

use const FILTER_NULL_ON_FAILURE;
use const FILTER_VALIDATE_INT;

// ── Core: NumericText ────────────────────────────────────────────────
// The digits of numeric text, which a float may drop past 2^53.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads the number in numeric text by its digits, for the rules that must
 * not turn one whole number into another.
 *
 * Preconditions: the text is numeric for PHP (is_numeric()), and the float
 * next to it is the one PHP reads it as.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sanitizer\Core\NumericText;
 *
 * assert(NumericText::integer('9007199254740993.0') === 9007199254740993);
 * assert(NumericText::integer('12.5') === null);
 * assert(NumericText::exact('0009007199254740993', 9007199254740992.0) === 9007199254740993);
 * assert(NumericText::exact('9223372036854775809', 9223372036854775808.0) === null);
 * ```
 *
 * References: ADR-008; SPEC-002 §3.
 *
 * @internal
 */
final class NumericText
{
    /** 2^53: a float holds every whole number below it, and not every one above. */
    private const float EXACT_BELOW = 9007199254740992.0;

    private const string WHITESPACE = " \t\n\v\f\r";

    /**
     * The integer that the text names, or null when it names a fraction or a
     * number beyond the integers.
     */
    public static function integer(string $text): ?int
    {
        $scientific = explode('e', strtolower(trim($text, self::WHITESPACE)));
        $decimal = explode('.', ltrim($scientific[0], '+-'));
        $digits = ltrim(implode('', $decimal), '0');

        if ($digits === '') {
            return 0;
        }

        $significant = rtrim($digits, '0');
        $zeros = (int) ($scientific[1] ?? '0') - strlen($decimal[1] ?? '') + strlen($digits) - strlen($significant);
        $sign = str_starts_with($scientific[0], '-') ? '-' : '';

        // More than 18 zeros after a digit never fit in an int, and the exponent is
        // the caller's: without the bound it says how much memory to ask for.
        return $zeros < 0 || $zeros > 18
            ? null
            : filter_var(value: $sign . $significant . str_repeat('0', $zeros), filter: FILTER_VALIDATE_INT, options: FILTER_NULL_ON_FAILURE);
    }

    /**
     * The number in the text without another digit: the float when it holds the
     * number, the integer when only an int does, null when neither does.
     */
    public static function exact(string $text, float $nearest): int|float|null
    {
        $integer = self::integer($text);

        if ($integer === null) {
            return self::isHeldBy($nearest, $text) ? $nearest : null;
        }

        return abs($nearest) < self::EXACT_BELOW || sprintf('%.0F', $nearest) === (string) $integer ? $nearest : $integer;
    }

    /**
     * Whether the float is the number that was given. A fraction and an exponent
     * take the nearest float, so only the digits of a whole number count.
     */
    public static function isHeldBy(float $float, int|float|string $given): bool
    {
        if (abs($float) < self::EXACT_BELOW || is_float($given)) {
            return true;
        }

        $text = rtrim(ltrim((string) $given, self::WHITESPACE . '+-0'), self::WHITESPACE);
        $whole = substr(string: $text, offset: 0, length: strspn($text, '0123456789'));

        return ($text !== $whole && rtrim($text, '0') !== $whole . '.') || sprintf('%.0F', abs($float)) === $whole;
    }
}
