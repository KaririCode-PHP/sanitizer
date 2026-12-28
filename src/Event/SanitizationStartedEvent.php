<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Event;

// ── Event: SanitizationStartedEvent ──────────────────────────────────
// Announces a sanitization before its first rule runs.
// ─────────────────────────────────────────────────────────────────────

/**
 * Tells the observer which fields are about to be sanitized and when
 * (Unix time in seconds, with microseconds). It carries field names only,
 * never values.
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
 * use KaririCode\Sanitizer\Event\SanitizationStartedEvent;
 *
 * $fields = [];
 * $observer = static function (object $event) use (&$fields): void {
 *     if ($event instanceof SanitizationStartedEvent) {
 *         $fields = $event->fields;
 *     }
 * };
 *
 * new SanitizerEngine(observer: $observer)->sanitize(['name' => ' Ana '], ['name' => ['trim']]);
 *
 * assert($fields === ['name']);
 * ```
 *
 * References: ADR-006; ARFA 1.3 P5.
 *
 * @api
 */
final readonly class SanitizationStartedEvent
{
    /**
     * @param list<string> $fields
     */
    public function __construct(
        public array $fields,
        public float $timestamp,
    ) {}
}
