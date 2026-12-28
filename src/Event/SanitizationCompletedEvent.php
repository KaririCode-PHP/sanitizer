<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Event;

use KaririCode\Sanitizer\Core\Result\SanitizationResult;

// ── Event: SanitizationCompletedEvent ────────────────────────────────
// Reports a finished sanitization and how long it took.
// ─────────────────────────────────────────────────────────────────────

/**
 * Gives the observer the result of a sanitization and its duration in
 * milliseconds, measured with the monotonic clock. The result holds the
 * input and its sanitized copy: log names and counts, not the result
 * itself, where the input may not go.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sanitizer\Core\SanitizerEngine;
 * use KaririCode\Sanitizer\Event\SanitizationCompletedEvent;
 *
 * $changed = [];
 * $observer = static function (object $event) use (&$changed): void {
 *     if ($event instanceof SanitizationCompletedEvent) {
 *         // names only: the result also holds the values
 *         $changed = $event->result->modifiedFields();
 *     }
 * };
 *
 * new SanitizerEngine(observer: $observer)->sanitize(['name' => ' Ana '], ['name' => ['trim']]);
 *
 * assert($changed === ['name']);
 * ```
 *
 * References: ADR-006; ARFA 1.3 P5.
 *
 * @api
 */
final readonly class SanitizationCompletedEvent
{
    public function __construct(
        public SanitizationResult $result,
        public float $durationMs,
    ) {}
}
