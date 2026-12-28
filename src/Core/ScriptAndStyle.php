<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Core;

use function str_contains;
use function strlen;
use function strpos;
use function strspn;
use function strtolower;
use function substr;
use function substr_compare;

// ── Core: ScriptAndStyle ─────────────────────────────────────────────
// Removes the script and style elements of a text with their content.
// ─────────────────────────────────────────────────────────────────────

/**
 * Removes the script and style elements of an HTML text with what they
 * contain, for the rules that remove the other tags next. An element
 * starts at its name in any letter case, not at a longer name; its tag
 * ends at the first ">", and the element at the first end tag of the same
 * name. One that is never closed stays as it is. The scan only moves
 * forward and remembers which name has no end tag left, so its time grows
 * with the size of the text, whatever the text holds, and no limit of
 * PCRE applies.
 *
 * Preconditions: entities that may hold markup are decoded already.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sanitizer\Core\ScriptAndStyle;
 *
 * assert(ScriptAndStyle::removedFrom('a<script>b()</script>c') === 'ac');
 * assert(ScriptAndStyle::removedFrom('a<script>b()') === 'a<script>b()');
 * ```
 *
 * References: ADR-005; ADR-011; SPEC-002 §2.
 *
 * @internal
 */
final class ScriptAndStyle
{
    private const string NAME_CHARACTERS = 'abcdefghijklmnopqrstuvwxyz0123456789_';
    private const string WHITESPACE = " \t\n\v\f\r";

    public static function removedFrom(string $html): string
    {
        $text = strtolower($html);
        $kept = '';
        $copied = 0;
        $tagEnd = 0;
        $neverClosed = [];

        for ($at = strpos($text, '<s'); $at !== false; $at = strpos(haystack: $text, needle: '<s', offset: $next)) {
            $next = $at + 1;
            $name = self::nameAt($text, $next);

            if ($name === null || isset($neverClosed[$name])) {
                continue;
            }

            if ($tagEnd <= $at) {
                $tagEnd = strpos(haystack: $text, needle: '>', offset: $at);
            }

            if ($tagEnd === false) {
                break;
            }

            $end = self::endTagAfter(text: $text, tag: '</' . $name, offset: $tagEnd);

            if ($end === null) {
                $neverClosed[$name] = true;

                continue;
            }

            $kept .= substr(string: $html, offset: $copied, length: $at - $copied);
            $copied = $next = $end + 1;
        }

        return $kept . substr($html, $copied);
    }

    /**
     * @return 'script'|'style'|null
     */
    private static function nameAt(string $text, int $offset): ?string
    {
        $name = match (true) {
            substr_compare(haystack: $text, needle: 'script', offset: $offset, length: 6) === 0 => 'script',
            substr_compare(haystack: $text, needle: 'style', offset: $offset, length: 5) === 0 => 'style',
            default => null,
        };

        return $name === null || str_contains(self::NAME_CHARACTERS, $text[$offset + strlen($name)] ?? '') ? null : $name;
    }

    /**
     * Where the ">" of the first such end tag is, or null when none follows.
     */
    private static function endTagAfter(string $text, string $tag, int $offset): ?int
    {
        for ($at = strpos(haystack: $text, needle: $tag, offset: $offset); $at !== false; $at = strpos(haystack: $text, needle: $tag, offset: $end)) {
            $end = $at + strlen($tag);
            $end += strspn(string: $text, characters: self::WHITESPACE, offset: $end);

            if (($text[$end] ?? '') === '>') {
                return $end;
            }
        }

        return null;
    }
}
