<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Exception\ErrorCode;

// ── Exception: InvalidRuleException ──────────────────────────────────
// A rule is defined, registered or configured wrongly (codes 3301–3307).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a mistake in how rules are written down: an alias registered
 * twice or never registered, a rule definition that is neither an alias,
 * a SanitizationRule nor [rule, parameters], a parameter a rule needs and
 * did not get or got with the wrong type, a parameter name the rule does
 * not read, named arguments on #[Sanitize]. Sanitization never fails
 * because of the input, so every exception here is the application's
 * mistake.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sanitizer\Core\SanitizerEngine;
 * use KaririCode\Sanitizer\Exception\InvalidRuleException;
 * use KaririCode\Sanitizer\Exception\SanitizerCode;
 *
 * try {
 *     new SanitizerEngine()->sanitize(['name' => ' Ana '], ['name' => ['trimm']]);
 * } catch (InvalidRuleException $refused) {
 *     assert($refused->errorCode === SanitizerCode::UnknownRuleAlias);
 *     assert($refused->alias === 'trimm');
 * }
 *
 * assert(isset($refused));
 * ```
 *
 * References: ADR-004; SPEC-001 §5.
 *
 * @api
 */
final class InvalidRuleException extends ConfigurationBase implements SanitizerException
{
    /** The alias of a rule that is registered twice or not at all. */
    public private(set) ?string $alias = null;

    /** The field whose rule is wrong. */
    public private(set) ?string $field = null;

    /** The rule parameter that is missing or wrong. */
    public private(set) ?string $parameter = null;

    /** The debug type of the value the parameter was given. */
    public private(set) ?string $givenType = null;

    /** The name of a rule given a parameter it does not take. */
    public private(set) ?string $ruleName = null;

    /** @var list<string> The parameters that rule takes. */
    public private(set) array $known = [];

    /** The attribute that was given named arguments. */
    public private(set) ?string $attribute = null;

    /** @var list<string> The named arguments the attribute does not take. */
    public private(set) array $names = [];

    /**
     * @deprecated 3.1.0 Private in 4.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-010).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function duplicateAlias(string $alias): self
    {
        $duplicate = new self(SanitizerCode::DuplicateRuleAlias, 'A rule is already registered under the alias ' . self::quote($alias) . '.');
        $duplicate->alias = $alias;

        return $duplicate;
    }

    public static function unknownAlias(string $alias): self
    {
        $unknown = new self(SanitizerCode::UnknownRuleAlias, 'No rule is registered under the alias ' . self::quote($alias) . '.');
        $unknown->alias = $alias;

        return $unknown;
    }

    public static function emptyAlias(): self
    {
        return new self(SanitizerCode::InvalidRuleDefinition, 'A rule alias must not be empty.');
    }

    public static function rulesNotAList(string $field): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the rules of a field are a list.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleMalformed(string $field): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': a rule is an alias, a SanitizationRule, or [alias or rule, parameters].');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleNameMissing(string $field): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the first item names the rule, by alias or as a SanitizationRule.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleParametersNotAMap(string $field): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the parameters of a rule are a map of names to values.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function missingParameter(string $field, string $parameter): self
    {
        $missing = new self(SanitizerCode::MissingRuleParameter, 'A rule on field ' . self::quote($field) . ' needs the parameter ' . self::quote($parameter) . '.');
        $missing->field = $field;
        $missing->parameter = $parameter;

        return $missing;
    }

    public static function missingBounds(string $field): self
    {
        $missing = new self(SanitizerCode::MissingRuleParameter, 'A rule on field ' . self::quote($field) . ' needs the parameter "min", "max" or both.');
        $missing->field = $field;

        return $missing;
    }

    public static function parameterNotAnInteger(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an integer, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotANumber(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a finite number, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotAString(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a string, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotABoolean(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a boolean, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotAnArray(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an array, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function allowedTagsInvalid(string $field, string $givenType): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter "allowed" of a rule on field ' . self::quote($field) . " must be a string or a list of tag names, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = 'allowed';
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function encodingUnsupported(string $field): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter "encoding" of a rule on field ' . self::quote($field) . ' must be a charset htmlspecialchars() supports.');
        $invalid->field = $field;
        $invalid->parameter = 'encoding';

        return $invalid;
    }

    public static function searchEmpty(string $field): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter "search" of a rule on field ' . self::quote($field) . ' must be a non-empty string.');
        $invalid->field = $field;
        $invalid->parameter = 'search';

        return $invalid;
    }

    public static function padSideInvalid(string $field): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter "side" of a rule on field ' . self::quote($field) . ' must be left, right or both.');
        $invalid->field = $field;
        $invalid->parameter = 'side';

        return $invalid;
    }

    public static function padEmpty(string $field): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter "pad" of a rule on field ' . self::quote($field) . ' must be a non-empty string.');
        $invalid->field = $field;
        $invalid->parameter = 'pad';

        return $invalid;
    }

    public static function roundModeInvalid(string $field): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter "mode" of a rule on field ' . self::quote($field) . ' must be round, ceil or floor.');
        $invalid->field = $field;
        $invalid->parameter = 'mode';

        return $invalid;
    }

    public static function timezoneInvalid(string $field): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter "timezone" of a rule on field ' . self::quote($field) . ' must be a time zone identifier.');
        $invalid->field = $field;
        $invalid->parameter = 'timezone';

        return $invalid;
    }

    public static function patternInvalid(string $field): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter "pattern" of a rule on field ' . self::quote($field) . ' must be a regular expression that compiles.');
        $invalid->field = $field;
        $invalid->parameter = 'pattern';

        return $invalid;
    }

    public static function maxBelowSuffix(string $field): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter "max" of a rule on field ' . self::quote($field) . ' must be at least the length of the suffix.');
        $invalid->field = $field;
        $invalid->parameter = 'max';

        return $invalid;
    }

    public static function purifyKeepsNoTag(string $field): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter "allowed" of a rule on field ' . self::quote($field) . ' must be absent: html_purify keeps no tag; use strip_tags to keep some.');
        $invalid->field = $field;
        $invalid->parameter = 'allowed';

        return $invalid;
    }

    public static function minAboveMax(string $field): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter "min" of a rule on field ' . self::quote($field) . ' must be at most "max".');
        $invalid->field = $field;
        $invalid->parameter = 'min';

        return $invalid;
    }

    /**
     * @param list<string> $known the parameter names the rule reads
     */
    public static function parameterNotTaken(string $field, string $ruleName, array $known): self
    {
        $accepted = $known === [] ? 'no parameters' : implode(', ', array_map(self::quote(...), $known));

        $unknown = new self(SanitizerCode::UnknownRuleParameter, 'The rule ' . self::quote($ruleName) . ' on field ' . self::quote($field) . " was given a parameter it does not take; it takes {$accepted}.");
        $unknown->field = $field;
        $unknown->ruleName = $ruleName;
        $unknown->known = $known;

        return $unknown;
    }

    /**
     * @param list<string> $names
     */
    public static function namedArguments(string $attribute, array $names): self
    {
        $invalid = new self(SanitizerCode::NamedAttributeArguments, "#[{$attribute}] takes no named arguments (" . implode(', ', $names) . "); pass parameters as ['alias', ['parameter' => value]].");
        $invalid->attribute = $attribute;
        $invalid->names = $names;

        return $invalid;
    }

    /**
     * @deprecated 3.1.0 Removed in 4.0.0: use the named constructor of the rule, such as rulesNotAList() (Specification 4.8.1 §8.4; ADR-010).
     */
    public static function invalidDefinition(string $field, string $reason): self
    {
        $invalid = new self(SanitizerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ": {$reason}.");
        $invalid->field = $field;

        return $invalid;
    }

    /**
     * @deprecated 3.1.0 Removed in 4.0.0: use the named constructor of the rule, such as parameterNotAnInteger(), which does not repeat the rejected value (E-047) (Specification 4.8.1 §8.4; ADR-010).
     */
    public static function invalidParameter(string $field, string $parameter, string $expected, string $given = ''): self
    {
        $given = $given === '' ? '' : ", {$given} given";

        $invalid = new self(SanitizerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be {$expected}{$given}.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;

        return $invalid;
    }

    /**
     * @deprecated 3.1.0 Removed in 4.0.0: use parameterNotTaken(), which does not repeat the rejected parameter (Specification 4.8.1 §8.4, E-047; ADR-010).
     *
     * @param list<string> $known the parameter names the rule reads
     */
    public static function unknownParameter(string $field, string $rule, string $parameter, array $known): self
    {
        $accepted = $known === [] ? 'no parameters' : implode(', ', array_map(self::quote(...), $known));

        $unknown = new self(SanitizerCode::UnknownRuleParameter, 'The rule ' . self::quote($rule) . ' on field ' . self::quote($field) . ' has no parameter ' . self::quote($parameter) . "; it takes {$accepted}.");
        $unknown->field = $field;
        $unknown->ruleName = $rule;
        $unknown->parameter = $parameter;
        $unknown->known = $known;

        return $unknown;
    }
}
