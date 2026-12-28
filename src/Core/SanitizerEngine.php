<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Core;

use Closure;
use KaririCode\Sanitizer\Configuration\SanitizerConfiguration;
use KaririCode\Sanitizer\Contract\DeclaresParameters;
use KaririCode\Sanitizer\Contract\RuleRegistry;
use KaririCode\Sanitizer\Contract\SanitizationRule;
use KaririCode\Sanitizer\Event\SanitizationCompletedEvent;
use KaririCode\Sanitizer\Event\SanitizationStartedEvent;
use KaririCode\Sanitizer\Exception\InvalidRuleException;
use KaririCode\Sanitizer\Core\Result\FieldModification;
use KaririCode\Sanitizer\Core\Result\SanitizationResult;

// ── Core: SanitizerEngine ────────────────────────────────────────────
// Runs the rules of each field in order and keeps a record of what changed.
// ─────────────────────────────────────────────────────────────────────

/**
 * Brings the fields of a form, a request or an import to one clean form
 * before they are validated and stored. For each field of the rule map present
 * in the input, it reads the value by its dotted path, passes it through
 * the field's rules in order (each rule receives the previous one's
 * output) and writes the result back at the same path of a copy. Fields
 * the input does not have are left out, so sanitizing adds no keys. With
 * tracking on, every change a rule made is recorded. The observer
 * receives a SanitizationStartedEvent and a SanitizationCompletedEvent
 * per call.
 *
 * Preconditions: a rule definition is an alias, a SanitizationRule, or a
 * list [alias or rule, parameters]; anything else is an
 * InvalidRuleException, as is an unknown alias, a missing parameter, or a
 * parameter name a rule that implements DeclaresParameters does not read.
 *
 * Thread-safety: immutable; the registry is read, never written.
 *
 * Side effects: none without an observer. With one, it is called when a
 * sanitization starts and again when it completes; a refused rule map
 * sends only the first event.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sanitizer\Core\SanitizerEngine;
 *
 * $result = new SanitizerEngine()->sanitize(
 *     ['email' => ' Ana@Example.com ', 'bio' => '<b>Hi</b>'],
 *     ['email' => ['trim', 'lower_case'], 'bio' => ['html_purify'], 'phone' => ['digits_only']],
 * );
 *
 * // phone is not in the input, so the output has no such key
 * assert($result->sanitized === ['email' => 'ana@example.com', 'bio' => 'Hi']);
 * ```
 *
 * References: ADR-001; ADR-002; ADR-006; ADR-009; SPEC-001.
 *
 * @api
 */
final readonly class SanitizerEngine
{
    public RuleRegistry $registry;

    public SanitizerConfiguration $configuration;

    private ?Closure $observer;

    public function __construct(
        ?RuleRegistry $registry = null,
        ?SanitizerConfiguration $configuration = null,
        ?Closure $observer = null,
    ) {
        $this->registry = $registry ?? InMemoryRuleRegistry::withDefaults();
        $this->configuration = $configuration ?? new SanitizerConfiguration();
        $this->observer = $observer;
    }

    /**
     * @param array<array-key, mixed> $data       the fields to sanitize
     * @param array<array-key, mixed> $fieldRules field path => list of rule definitions
     */
    public function sanitize(array $data, array $fieldRules): SanitizationResult
    {
        $startedAt = hrtime(true);
        $this->emit(new SanitizationStartedEvent(fields: array_map(strval(...), array_keys($fieldRules)), timestamp: microtime(true)));
        $context = new RuleContext(data: $data);
        $sanitized = $data;
        $modifications = [];

        /** @var mixed $rules Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($fieldRules as $field => $rules) {
            $field = (string) $field;
            $definitions = $this->definitions($field, $rules);

            if (!DataPath::exists($data, $field)) {
                continue;
            }

            $cleaned = $this->sanitizeField($context->withField($field), $definitions);
            $sanitized = DataPath::with(data: $sanitized, path: $field, value: $cleaned[0]);
            array_push($modifications, ...$cleaned[1]);
        }

        $result = new SanitizationResult(original: $data, sanitized: $sanitized, modifications: $modifications);
        $this->emit(new SanitizationCompletedEvent(result: $result, durationMs: (hrtime(true) - $startedAt) / 1_000_000));

        return $result;
    }

    /**
     * @param list<array{SanitizationRule, array<string, mixed>}> $definitions
     *
     * @return array{mixed, list<FieldModification>}
     */
    private function sanitizeField(RuleContext $context, array $definitions): array
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $context->fieldValue($context->field);
        $changes = [];

        foreach ($definitions as [$rule, $parameters]) {
            /** @var mixed $before Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
            $before = $value;
            /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
            $value = $rule->sanitize($value, $context->withParameters($parameters));

            if ($this->configuration->trackModifications && $before !== $value) {
                $changes[] = new FieldModification(field: $context->field, ruleName: $rule->name(), before: $before, after: $value);
            }
        }

        return [$value, $changes];
    }

    /**
     * @return list<array{SanitizationRule, array<string, mixed>}>
     */
    private function definitions(string $field, mixed $rules): array
    {
        if (!is_array($rules) || !array_is_list($rules)) {
            throw InvalidRuleException::rulesNotAList($field);
        }

        return array_map(fn(mixed $definition): array => $this->definition($field, $definition), $rules);
    }

    /**
     * @return array{SanitizationRule, array<string, mixed>}
     */
    private function definition(string $field, mixed $definition): array
    {
        if ($definition instanceof SanitizationRule) {
            return [$definition, []];
        }

        if (is_string($definition)) {
            return [$this->registry->resolve($definition), []];
        }

        if (!is_array($definition) || !array_is_list($definition) || count($definition) > 2) {
            throw InvalidRuleException::ruleMalformed($field);
        }

        $rule = $this->rule($field, $definition[0] ?? null);
        $parameters = $this->parameters($field, $definition[1] ?? []);
        $this->refuseUnknownParameters(field: $field, rule: $rule, parameters: $parameters);

        return [$rule, $parameters];
    }

    private function rule(string $field, mixed $rule): SanitizationRule
    {
        if (is_string($rule)) {
            return $this->registry->resolve($rule);
        }

        return $rule instanceof SanitizationRule ? $rule : throw InvalidRuleException::ruleNameMissing($field);
    }

    /**
     * @return array<string, mixed>
     */
    private function parameters(string $field, mixed $parameters): array
    {
        if (!is_array($parameters) || array_filter(array_keys($parameters), is_int(...)) !== []) {
            throw InvalidRuleException::ruleParametersNotAMap($field);
        }

        /** @var array<string, mixed> $parameters the analysers do not narrow the keys of an array from a filter of its keys (E-077) */
        return $parameters;
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function refuseUnknownParameters(string $field, SanitizationRule $rule, array $parameters): void
    {
        if (!$rule instanceof DeclaresParameters) {
            return;
        }

        $known = $rule->parameterNames();

        foreach (array_keys($parameters) as $name) {
            if (!in_array(needle: $name, haystack: $known, strict: true)) {
                throw InvalidRuleException::parameterNotTaken(field: $field, ruleName: $rule->name(), known: $known);
            }
        }
    }

    private function emit(SanitizationStartedEvent|SanitizationCompletedEvent $event): void
    {
        if ($this->observer !== null) {
            ($this->observer)($event);
        }
    }
}
