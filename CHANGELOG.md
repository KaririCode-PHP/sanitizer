# Changelog

All notable changes to `kariricode/sanitizer` are documented here. The
format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- `kariricode/contract` ^3.0 is required, and 2.x is no longer accepted. This package used none of the types
  that 3.0 removes, so nothing else changes with it. While another package of a project asks for 2.x,
  Composer keeps the release before this one.

### Fixed

- `clamp` keeps every digit of a whole number in text. Past 2^53, text with a point,
  an exponent or a leading zero becomes the int it names, and stays text when it fits
  in no int and no float holds it. Before, `'0009007199254740993'` became
  9007199254740992.0.
- `to_int` converts the last integers below the maximum when they are written with a
  point or an exponent, such as `'9223372036854775807.0'`. Before, they came back as
  text.

### Documentation

- SPEC-001 calls ARFA level 1 by its name in the standard, Core.

## [3.3.0] - 2026-12-28

### Security

- The time that `strip_tags` and `html_purify` take now grows with the size of the
  text, whatever it holds. A long text comes back cleaned; it used to come back as
  the empty string when PCRE gave up on it (ADR-011).
- `normalize_date` leaves text that PHP's date parser refuses with a `ValueError`
  unchanged. The error used to reach the caller.
- A NUL byte in the `timezone` of `timestamp_to_date` throws `InvalidRuleException`
  (SAN_3305), as any other unknown time zone does.

### Fixed

- `to_float` leaves a whole number that a float cannot hold, such as
  `9007199254740993`, unchanged, as the integer or the text it came as. It used
  to become another number.
- `to_int` keeps every digit of text with a point or an exponent:
  `9007199254740993.0` gives 9007199254740993, not 9007199254740992. A fraction
  that a float drops, such as `9007199254740993.5`, leaves the text unchanged.
- Composer requires `ext-mbstring`: the string rules call it, so an installation without
  it failed at run time.

### Changed

- **`kariricode/exception` ^3.0 is required.** 2.x is no longer accepted, because its support ends.
  Exception 3.0 changes no class, family, code or message of the exceptions of this package. Only code that
  uses `InvalidCodeBlockException`, `InvalidErrorCodeTableException` or `InvalidFailureException` of
  `kariricode/exception` may have to change: 3.0 replaces the last two by six classes, and every one is
  built by a named constructor. See its
  [upgrade guide](https://github.com/KaririCode-PHP/exception/blob/main/UPGRADE.md#upgrading-from-2x-to-30).
- The tests that check a refusal form the group `fail-closed`, which
  `composer security` now runs.
- Adopt signed KaririCode DevKit 1.15.0 and its first-party cognitive complexity rule
  (Specification 4.10.1, §13, E-099), replacing the abandoned dependency without
  changing the remaining locked tools or existing quality thresholds.
- The package declares KaririCode Specification 4.11.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md). CI runs the gates with
  KaririCode DevKit 1.15.0, pinned by version and SHA-256.

### Documentation

- The README now opens with what the library is for, its use cases and its
  feature families (Specification 4.11.0 §17.2, E-101).

## [3.2.1] - 2026-12-20

### Documentation

- Route private vulnerability reports to security@kariricode.org and clarify the
  support boundaries in `SECURITY.md`. No runtime changes.

## [3.2.0] - 2026-12-18

### Added

- `SanitizerServiceProvider` is declared under `extra.kariricode.providers` of composer.json,
  so kariricode/framework 6.1 boots it when the package is installed
  (framework ADR-021); an application that builds it with its own
  configuration passes that instance, which takes the place of the
  declared class.

## [3.1.0] — 2026-12-17

Conformance with KaririCode Specification 4.8.1 (ADR-010). Nothing a 3.0
caller uses is removed; codes stay, and no message repeats a rejected value.

### Added

- One named constructor per rule (§8.4, E-073):
  `InvalidRuleException::rulesNotAList()`, `ruleMalformed()`,
  `ruleNameMissing()`, `ruleParametersNotAMap()`,
  `parameterNotAnInteger()`, `parameterNotANumber()`,
  `parameterNotAString()`, `parameterNotABoolean()`,
  `parameterNotAnArray()`, `allowedTagsInvalid()`,
  `encodingUnsupported()`, `searchEmpty()`, `padSideInvalid()`,
  `padEmpty()`, `roundModeInvalid()`, `timezoneInvalid()`,
  `patternInvalid()`, `maxBelowSuffix()`, `purifyKeepsNoTag()`,
  `minAboveMax()` and `parameterNotTaken()`.
- Typed failure data, `public private(set)`, on every exception:
  `$field`, `$parameter`, `$givenType`, `$alias`, `$ruleName`, `$known`,
  `$attribute`, `$names`, `$serviceId`, `$resolvedType`.
- Instruction lane `sanitizer-sanitize`, with OPcache and with JIT, its
  baseline in `tools/quality/devkit-instructions.json` and `composer
  perf-cachegrind` (§13.4); 3.1.0 counts 0.02% fewer instructions than
  3.0.0 on it.
- `ExceptionShapeTest` in the conformance suite; the exception test checks
  each rule's code, message and data.

### Changed

- Every call site throws the named constructor of its rule;
  `RuleContext::invalid()`, which built the exception its callers threw,
  goes, so each exception reports the line that found the fault (E-074).
- A rule's message no longer repeats the rejected charset, time zone or
  `max`, and SAN_3307 no longer repeats the parameter name it was given;
  it still lists the names the rule takes (E-047). Messages are not part
  of the compatibility promise (§32.3).
- Sixteen inline overrides name the analyser limitation beside them; one
  that changed nothing goes (E-077).
- The PER-CS rule set takes its canonical name, `@PER-CS3x0`; a test drops
  its `test` prefix (§19.8).
- CI runs KaririCode Devkit 1.9.0 from its release PHAR, checked by
  SHA-256; `composer.json` declares Specification 4.8.1.

### Deprecated

- `InvalidRuleException::invalidDefinition()` and `invalidParameter()`,
  which take a text, and `unknownParameter()`, which repeats the name
  given: use the named constructor of the rule. All three go in 4.0.0.
- The public constructors of `ConfigurationException`,
  `InvalidRuleException` and `UnsupportedInputException`, inherited from
  their `kariricode/exception` base: each class now declares it with
  `@deprecated 3.1.0 Private in 4.0.0`.

## [3.0.0] — 2026-12-16

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 2.x | 3.0 |
  |---|---|
  | `KaririCode\Sanitizer\Result\` | `KaririCode\Sanitizer\Core\Result\` |
  | `KaririCode\Sanitizer\Rule\` | `KaririCode\Sanitizer\Core\Rule\` |

- The tests mirror the new folders.
- The lock moves to kariricode/contract 2.16.0 and kariricode/exception
  2.1.10.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [2.2.0] — 2026-12-12

Implements the result contract of kariricode/contract 2.13.0 (its
ADR-010). Nothing is removed or renamed.

### Added

- `SanitizationResult` implements `KaririCode\Contract\Result\SanitizationResult`, whose
  `$sanitized` it already holds.

### Changed

- Requires kariricode/contract ^2.13.

## [2.1.0] — 2026-12-08

Upgrading changes only rule maps and `#[Sanitize]` attributes that
name a parameter their rule does not read: they now throw SAN_3307,
where 2.0.0 ignored the name.

### Added

- `Contract\DeclaresParameters`: a rule lists the parameter names it
  reads in `parameterNames()`. All 33 built-in rules implement it. A
  custom rule that implements it is checked like a built-in one; one
  that does not receives its parameters unchecked, as before (ADR-009).
- `SanitizerCode::UnknownRuleParameter` (3307) and
  `InvalidRuleException::unknownParameter()`.

### Fixed

- A parameter name a rule does not read is refused with
  `InvalidRuleException` (SAN_3307) while the rule map is resolved,
  before the data is read, for rule maps and `#[Sanitize]` alike. 2.0.0
  ignored it and the rule fell back to its default:
  `['truncate', ['maxLength' => 10]]` cut at 255. A rule map that
  relied on that silence now throws
  ([#16](https://github.com/KaririCode-PHP/sanitizer/issues/16)).

## [2.0.0] — 2026-12-07

A new line, built from the September 2026 component tarball (33 rules,
ARFA 1.3; it labelled itself 3.1.0 and was never published) and brought
to KaririCode Specification V4.3.3. It replaces the 1.x line (last
1.2.3, March 2026, on kariricode/property-inspector 2). Read the
upgrade notes below before updating from either.

### Spec V4.3.3 conformance (2026-11-28)

**Breaking**

- PHP 8.4. Requires `kariricode/contract` ^2.12 and `kariricode/exception`
  ^2.0.3; `kariricode/property-inspector` ^3.0 is a suggestion for
  attribute sanitization, no longer a requirement (ADR-003).
- `SanitizationRule::getName()` is `name()` (ADR-001).
- `SanitizationContext`: the properties `$field`, `$data` and
  `$parameters` replace `getFieldName()`, `getRootData()` and
  `getParameters()`; `parameter()` replaces `getParameter()`; typed
  readers `intParameter()`, `numberParameter()`, `stringParameter()`,
  `boolParameter()`, `arrayParameter()`, and `hasField()`/`fieldValue()`
  by dotted path. `SanitizationContextImpl` is `Core\RuleContext`.
- `SanitizerEngine`: all constructor arguments are optional
  (`new SanitizerEngine()` uses the 33 built-in aliases); `registry` and
  `configuration` are public properties (`getConfiguration()` is gone);
  an `observer` closure receives events.
- `SanitizationResult` is immutable: `original`, `sanitized` and
  `modifications` are properties (`getOriginalData()`,
  `getSanitizedData()`, `getModifications()`, `addModification()`,
  `setSanitizedValue()` and `merge()` are gone) (ADR-002).
- `SanitizerConfiguration::$preserveOriginal` is removed; the original
  is always in the result.
- `AttributeSanitizer` takes a contract `PropertyInspector` and
  `PropertyChangeApplier` and returns a `SanitizedObject` (the object,
  or a sanitized copy, and the result) instead of modifying the object
  and returning the result (ADR-003).
- `ProcessorBridge` is replaced by `Integration\SanitizationProcessor`
  (contract `Processor` and `Sanitizer`); `SanitizerServiceProvider`
  implements the contract `ServiceProvider` instead of offering
  `createRegistry()`, `createEngine()` and `createAttributeSanitizer()`
  (ADR-006). `SanitizationCompletedEvent` has no `$timestamp`.
- Exceptions carry SAN codes 3300–3399 on the kariricode/exception
  families (ADR-004): `InvalidRuleException` (Configuration),
  `ConfigurationException` and `UnsupportedInputException` (new);
  `SanitizationException`, never thrown, is removed.
- Misconfiguration throws instead of passing silently: malformed rule
  definitions; `pad` without `length` or with an empty `pad` or an
  unknown `side`; `truncate` with a `max` shorter than its suffix;
  `replace` with an empty `search`; `regex_replace` without a pattern or
  with one that does not compile; `clamp` without bounds or with `min`
  above `max`; `round` with an unknown `mode`; an unknown charset for
  `html_encode` and `html_decode`; an unknown time zone; any parameter
  of the wrong type (ADR-001, ADR-004).
- `html_purify` refuses an `allowed` parameter: it keeps no tag
  (ADR-005).
- `to_int` converts only without loss: "12.9" and values beyond the
  integer range stay as they were (ADR-008).
- Fields the input lacks are no longer created (ADR-002).

**Added**

- Alphanumeric CNPJ in `format_cnpj` (IN RFB nº 2.229/2024) (ADR-008).
- `SanitizedObject`; sanitization of readonly DTOs into copies.
- `RuleContext::boolParameter()`; `SanitizationResult` value semantics.
- Events emitted to an optional observer (the 1.x line declared them
  and never emitted them).
- The quality gates through KaririCode Devkit, CI, SBOM, security
  checks (ADR-007); a conformance suite of 30 checks.

**Changed**

- Every definition of a rule map is resolved before the data is read,
  so a misspelled alias shows even when the input lacks the field.
- Rules see the data as given, whatever the order of fields in the map.
- `strip_non_printable` also removes C1 controls, zero-width spaces,
  the byte order mark and the bidirectional marks, embeddings,
  overrides and isolates (Trojan Source, CVE-2021-42574); it keeps the
  zero-width joiner.
- `pad`, `truncate` and the case rules count UTF-8 characters.
- `timestamp_to_date` keeps a fraction as microseconds and accepts the
  years 1 to 9999.
- `email_filter` no longer trims separately: FILTER_SANITIZE_EMAIL
  removes whitespace anywhere.
- `clamp` returns the bound as given (an int value clamped to 9.5
  returns 9.5, not 9).
- `alpha_only`, `alphanumeric_only`, `normalize_whitespace` and
  `strip_non_printable` replace invalid UTF-8 before matching.

**Fixed**

- `html_purify` decoded entities after removing tags, so
  `&lt;script&gt;alert(1)&lt;/script&gt;` came out as
  `<script>alert(1)</script>`. It now decodes first, removes `script`
  and `style` elements with their content, then every tag (ADR-005).
- `strip_tags` left the content of `script` and `style` elements in the
  text.
- Nested fields were read by dotted path but written back as a flat
  key (`$sanitized['user.email']`), leaving the nested value
  unsanitized.
- `normalize_date` accepted dates PHP rolls over (31/02/2026 became
  2026-03-03) and took the current time for fields its format did not
  name.
- `regex_replace` and `strip_non_printable` returned the unsanitized
  input when PCRE failed; they now return the empty string.
- `to_bool` turned INF into true; `to_int` truncated fractions.
- `format_cnpj` dropped the letters of an alphanumeric CNPJ.
- `#[Sanitize]` on readonly properties threw `Error: Cannot modify
  readonly property`.

## [1.2.3] — 2026-03-05

The March 2026 rewrite on PHP 8.4 and kariricode/property-inspector 2.
1.0.0 to 1.2.2 (October 2024) ran on PHP 8.3 with
kariricode/processor-pipeline 1 and kariricode/property-inspector 1.
See the git history.

## Upgrading from 1.x or the tarball

1. Rename `getName()` to `name()` in custom rules; read parameters with
   the typed readers and the context's properties.
2. Build the engine with `new SanitizerEngine()` (or pass your
   registry); bind the provider to a container instead of calling its
   factory methods.
3. Build an `AttributeSanitizer` with a `PropertyInspector` and a
   `PropertyChangeApplier`
   (`composer require kariricode/property-inspector`), and use
   `$sanitized->object`: the original object is no longer modified.
4. Read `$result->sanitized` instead of `getSanitizedData()`; drop
   `preserveOriginal`.
5. Give `pad` a `length`; check rule maps that relied on silent
   defaults; round before `to_int` where truncation was intended.
6. Catch `SanitizerException` or a family instead of SPL exceptions.
7. Expect missing fields to stay missing.
