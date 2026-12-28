<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Core\Rule\Html;

use KaririCode\Sanitizer\Contract\DeclaresParameters;
use KaririCode\Sanitizer\Contract\SanitizationContext;
use KaririCode\Sanitizer\Contract\SanitizationRule;
use KaririCode\Sanitizer\Core\ScriptAndStyle;
use KaririCode\Sanitizer\Exception\InvalidRuleException;

use function is_string;
use function strip_tags;

// ── Rule: StripTagsRule ──────────────────────────────────────────────
// Removes HTML tags, and script and style elements with their content.
// ─────────────────────────────────────────────────────────────────────

/**
 * Removes script and style elements with what they contain, then every
 * tag (and comment) strip_tags() recognizes, except the 'allowed' ones.
 * Allowed tags keep their attributes, so onclick and javascript: URLs
 * survive with them: for untrusted HTML that must keep markup, use an
 * HTML sanitizer; for text, use html_purify. The time grows with the
 * size of the text, whatever it holds.
 *
 * Preconditions: 'allowed', when given, is a string ('<b><i>') or a list of tag names.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['title' => ['strip_tags'], 'note' => [['strip_tags', ['allowed' => ['b', 'i']]]]]
 *
 * References: PHP strip_tags(); OWASP XSS Prevention Cheat Sheet; ADR-005; ADR-011; SPEC-002 §2.
 *
 * @internal
 */
final readonly class StripTagsRule implements SanitizationRule, DeclaresParameters
{
    #[\Override]
    public function sanitize(mixed $value, SanitizationContext $context): mixed
    {
        $allowed = $context->parameter('allowed');

        if ($allowed !== null && !is_string($allowed) && !(is_array($allowed) && array_is_list($allowed) && array_all($allowed, static fn(mixed $tag): bool => is_string($tag)))) {
            throw InvalidRuleException::allowedTagsInvalid(field: $context->field, givenType: get_debug_type($allowed));
        }

        if (!is_string($value)) {
            return $value;
        }

        /** @var list<string>|string|null $allowed the analysers do not narrow a list from array_all() over its items (E-077) */
        return strip_tags(ScriptAndStyle::removedFrom($value), $allowed);
    }

    #[\Override]
    public function name(): string
    {
        return 'html.strip_tags';
    }

    #[\Override]
    public function parameterNames(): array
    {
        return ['allowed'];
    }
}
