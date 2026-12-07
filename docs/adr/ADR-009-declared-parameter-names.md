# ADR-009: Rules Declare the Parameter Names They Read; the Engine Refuses Any Other

## Status

Accepted — V2.1.0

## Date

2026-12-07

## Context

ADR-001 checks a rule map before the data is read: a misspelled alias,
a malformed definition, a parameter of the wrong type and a missing
required parameter all throw. Parameter *names* were left out. Rules
read their parameters by name through the context's typed readers, each
with a default for absence, and nothing looked at the names a rule never
asked for. `['truncate', ['maxLength' => 10]]` cut at the default 255
and reported nothing (issue #16): the silent no-op ADR-001 set out to
remove, behind a README that promises strict parameters.

The engine cannot tell which names a rule reads. They are string
literals inside `sanitize()`, so the list has to come from the rule.

### Prior Art

- Symfony OptionsResolver: options are declared up front, and an
  undefined one throws, listing the defined ones.
- kariricode/transformer ADR-009 and kariricode/validator ADR-009: the
  same decision for transformation and validation rules.

## Decision

1. A new contract, `DeclaresParameters`, has one method,
   `parameterNames(): list<string>`: every name the rule reads, an
   empty list when it reads none.
2. All 33 built-in rules implement it. A unit test runs each rule on a
   recording context and requires the names it asks for to equal the
   names it declares, so the list cannot drift from `sanitize()`.
3. While it resolves a definition `[alias or rule, parameters]`, the
   engine checks each parameter name against the list of a rule that
   implements `DeclaresParameters`. Any other name throws
   `InvalidRuleException::unknownParameter()` (SAN_3307, Configuration
   family), naming the rule, the field, the parameter and the names the
   rule takes. Like an unknown alias, it throws before the data is read,
   whether or not the input has the field. `#[Sanitize]` attributes
   reach the engine as rule maps and are checked the same way.
4. A rule that does not implement the interface receives its parameters
   unchecked, as in 2.0.0. `SanitizationRule` does not change.
5. SAN_3307 extends ADR-004's table: `InvalidRuleException` covers
   3301–3307.
6. `html_purify` declares `allowed`, the one parameter it refuses
   (SAN_3305), so its message still points to `strip_tags`.

## Consequences

### Positive

- `[SAN_3307] The rule "string.truncate" on field "bio" has no
  parameter "maxLength"; it takes "max", "suffix".` names the mistake
  and the fix.
- Custom rules keep working unchanged and opt in with one method.

### Negative

- A rule map that gave a built-in rule a parameter it does not read,
  which 2.0.0 ignored, now throws. That map never did what it said; the
  exception shows where.
- Custom rules that do not implement the interface stay unchecked.
- A custom rule's author keeps `parameterNames()` in step with
  `sanitize()`; only the built-in rules have a test that enforces it.

## Alternatives Considered

- **Add `parameterNames()` to `SanitizationRule`:** checks every rule,
  and breaks every custom rule; a major release for one method.
- **Record the names a rule reads while it runs, then refuse the
  rest:** needs no declaration, but a rule runs only on a field the
  input has, so a typo would wait for the input that has the field,
  which ADR-001 decision 4 rules out.
- **Declare the names in an attribute on the rule class:** reading it
  takes reflection on every resolution, or a cache in static state,
  which the conformance suite forbids (`noTypeKeepsMutableStaticState`).

## References

- Issue KaririCode-PHP/sanitizer#16.
- ADR-001 (definitions checked up front); ADR-004 (codes).
- SPEC-001 §3, §5; SPEC-002.
- kariricode/transformer ADR-009; kariricode/validator ADR-009.
