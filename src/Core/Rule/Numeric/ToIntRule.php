<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Core\Rule\Numeric;

use KaririCode\Sanitizer\Contract\DeclaresParameters;
use KaririCode\Sanitizer\Contract\SanitizationContext;
use KaririCode\Sanitizer\Contract\SanitizationRule;
use KaririCode\Sanitizer\Core\NumericValue;

// ── Rule: ToIntRule ──────────────────────────────────────────────────
// Converts a number to an integer when nothing is lost.
// ─────────────────────────────────────────────────────────────────────

/**
 * Converts integral numbers ("42", 42.0, "1e3") to int; text keeps every
 * digit, past 2^53 too ("9007199254740993.0"). Fractions ("12.5"), values
 * beyond the integer range and non-numbers are returned unchanged, so a
 * validation rule can still reject them instead of the sanitizer rounding
 * them silently.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['quantity' => ['trim', 'to_int']]
 *
 * References: ADR-008; SPEC-002 §3.
 *
 * @internal
 */
final readonly class ToIntRule implements SanitizationRule, DeclaresParameters
{
    private const string WHITESPACE = " \t\n\v\f\r";

    #[\Override]
    public function sanitize(mixed $value, SanitizationContext $context): mixed
    {
        $number = NumericValue::of($value);

        if (is_float($number) && fmod($number, 1.0) === 0.0 && $number >= -9.2233720368547758E18 && $number < 9.2233720368547758E18) {
            return is_string($value) ? self::integerIn($value) ?? $value : (int) $number;
        }

        return is_int($number) ? $number : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'numeric.to_int';
    }

    #[\Override]
    public function parameterNames(): array
    {
        return [];
    }

    /**
     * The integer that text with a point or an exponent names, or null when it
     * names none. It reads the digits, because a float rounds past 2^53.
     */
    private static function integerIn(string $text): ?int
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
}
