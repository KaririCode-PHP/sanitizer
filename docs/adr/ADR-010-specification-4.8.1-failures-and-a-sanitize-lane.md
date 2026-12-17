# ADR-010: Specification 4.8.1: One Rule per Named Constructor, Typed Failure Data, a Sanitize Lane

## Status

Accepted — V3.1.0; amends ADR-004 and ADR-009 (codes and families stay as they set them)

## Date

2026-12-17

## Context

KaririCode Specification 4.8.1 gives a failure class its shape (§8.4,
E-073, E-074): one named constructor per rule, none taking a part of its
text from its caller; what a handler needs in typed properties; a private
constructor, or, where a class inherited the public constructor of its
`kariricode/exception` base, one declared `@deprecated <version> Private in
<next major>` in the next minor release (`kariricode/exception` ADR-006);
the exception built at the line that finds the fault, never by a helper
that returns it; and a message that never repeats a rejected value
(E-047). An inline override of an analyser names the tool limitation
beside it (E-077), and a component on the request path declares
instruction lanes that read what they produce (§13.4, E-078, E-094).

3.0.0 had two named constructors that took a text:
`InvalidRuleException::invalidDefinition($field, $reason)`, called for four
rules, and `invalidParameter($field, $parameter, $expected, $given)`, for
sixteen, three of which put the rejected value in `$given`: a charset such
as `'latin9'`, a time zone such as `'Mars/Olympus'` and the `max` of
`truncate`. `unknownParameter()` (ADR-009) repeated the misspelled
parameter name. `RuleContext::invalid()` built the exception that the five
typed readers threw, so the exception reported the helper's line. The
three classes inherited the public constructor of their base, and none
carried typed data. Of seventeen inline overrides, none gave a reason and
one changed nothing. Sanitizing, which an application does on the input of
the requests it serves, had no lane.

## Decision

1. **One rule per named constructor.** `InvalidRuleException` gains
   `rulesNotAList()`, `ruleMalformed()`, `ruleNameMissing()` and
   `ruleParametersNotAMap()`; one per parameter type
   (`parameterNotAnInteger()`, `parameterNotANumber()`,
   `parameterNotAString()`, `parameterNotABoolean()`,
   `parameterNotAnArray()`); and one per rule of a parameter:
   `allowedTagsInvalid()`, `encodingUnsupported()`, `searchEmpty()`,
   `padSideInvalid()`, `padEmpty()`, `roundModeInvalid()`,
   `timezoneInvalid()`, `patternInvalid()`, `maxBelowSuffix()`,
   `purifyKeepsNoTag()` and `minAboveMax()`. `parameterNotTaken()`
   replaces `unknownParameter()`. Every call site throws them, and
   `RuleContext::invalid()` goes, so each exception reports the line that
   found the fault (E-074). The three replaced constructors are
   deprecated until 4.0.0 and keep their 3.0.0 behaviour.
2. **No rejected value in a message (E-047).** A rule's message names the
   field and the parameter, and for a wrong type the type given, but no
   longer the rejected charset, time zone or `max`; SAN_3307 names the rule
   and the parameters it takes, but no longer the name it was given. With
   the two time-zone messages now equal, `TimestampToDateRule` throws from
   one place.
3. **Typed failure data**, `public private(set)`, set after `new self`:
   `InvalidRuleException::$alias`, `$field`, `$parameter`, `$givenType`,
   `$ruleName`, `$known`, `$attribute`, `$names`;
   `ConfigurationException::$serviceId`, `$resolvedType`;
   `UnsupportedInputException::$givenType`.
4. **Constructors.** The three classes declare the constructor they
   inherited, with `@deprecated 3.1.0 Private in 4.0.0`.
5. **Inline overrides.** Removing all seventeen was tried: without the
   first `@var mixed $allowed` of `StripTagsRule` nothing changes, so it
   goes; each of the other sixteen still hides a Psalm or PHPStan error
   and names the limitation: `MixedAssignment` for any mixed value, even
   one narrowed next (fourteen); an array's keys, which neither analyser
   narrows from a filter of its keys; and a list, which neither narrows
   from `array_all()` over its items.
6. **A sanitize lane.** `sanitizer-sanitize` sanitizes the README's input
   1,000 times per pass with its rule map (an e-mail address, whitespace
   and capitals, HTML with an encoded script, a CNPJ, an integer and a
   nested CEP), reads the fields, disables the cycle collector and fails
   when the count of sanitized fields differs from the expected one.
   Instructions per steady pass on PHP 8.4.28,
   `tools/quality/devkit-instructions.json`:

   | Mode | 3.1.0 (baseline) | 3.0.0, same lane |
   |---|---|---|
   | opcache | 181,465,092 | 181,494,092 |
   | jit | 150,899,424 | 150,934,424 |

   The runs set `opcache.file_update_protection=0` through
   `PHP_INI_SCAN_DIR`: with its default of 2 seconds, Devkit 1.9.0 can count
   about 240,000 more instructions in the first lane of a run.
7. **What waits for 4.0.0.** A class for each failure (`ExceptionShapeTest`
   lists `InvalidRuleException`, which carries seven codes), the private
   constructors and the removal of the deprecated named constructors.

## Consequences

- A handler reads the field, the parameter, the type given, the rule and
  the parameters it takes from typed properties; messages are not part of
  the compatibility promise (§32.3).
- A 3.0 caller of `new` on the three classes and of the deprecated named
  constructors keeps working until 4.0.0.
- A misspelled parameter is found by the parameters the rule takes, which
  the message lists, not by its own name.
- `composer perf-cachegrind` gates the cost of a sanitization, where
  Valgrind is installed.

## Alternatives Considered

1. **One named constructor that takes the expected type from an enum** —
   rejected: one constructor would state many rules, and §8.4 asks for one
   rule each.
2. **Keep `RuleContext::invalid()`, returning the exception** — rejected:
   the exception would report the helper's line (E-074), and §8.4 allows no
   method outside an exception that returns one.
3. **Keep the misspelled name in the SAN_3307 message** — rejected: it is
   a value the definition gave and the rule refused (E-047); the list of
   the names the rule takes points at the fix.
4. **Private constructors in 3.1.0** — rejected: `new` on the three classes
   would break inside 3.x (§32.3).

## References

- KaririCode Specification 4.8.1 §8.4, §13.3, §13.4, §29.2, §32.3; errata
  E-047, E-073, E-074, E-077, E-078, E-094
- `kariricode/exception` SPEC-001 §2.3 and §4; its ADR-006
- ADR-001, ADR-004, ADR-007, ADR-009
