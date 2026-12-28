# ADR-011: Script and Style Elements Are Removed by a Forward Scan, Not by a Pattern

## Status

Accepted — the release after V3.2.1; amends ADR-004 (decision 5) and ADR-005 (decision 6) for `strip_tags` and `html_purify`

## Date

2026-12-28

## Context

`strip_tags` and `html_purify` removed `script` and `style` elements with
one regular expression. For an element that is never closed, the
expression read the text to its end and began again at the next element,
so its work grew with the square of the size of the text. On a long text
it reached PCRE's backtracking limit, and the rule returned the empty
string even when the text around the elements was harmless.

## Decision

1. `Core\ScriptAndStyle` (internal) removes the elements for both rules. It
   moves forward only, goes on after the end tag of an element that it
   removes, and remembers which name has no end tag left, so it reads each
   part of the text a fixed number of times.
2. It removes what the expression removed: from a start tag, in any letter
   case, to the first end tag of the same name. An element that is never
   closed stays, and `strip_tags()` then removes its tag only.
3. It uses no pattern, so no limit of PCRE applies: a long text comes back
   cleaned, no longer as the empty string. `regex_replace`, whose pattern the
   application writes, still returns the empty string when PCRE gives up.

## Consequences

- The time of both rules grows with the size of the text, whatever it holds.
  `ScriptAndStyleTest` checks it with texts of a few megabytes that a scan
  with repeated work would not finish.
- A sanitization of one short HTML field costs a few thousand instructions
  more than with the expression, because PHP code does the work of compiled
  PCRE code. The rules of the lane `sanitizer-sanitize` import the PHP
  functions they call, which lets the compiler resolve them and keeps the lane
  within its tolerance (`composer perf-cachegrind`).

## Alternatives Considered

- **Atomic groups or possessive quantifiers in the expression:** they stop the
  backtracking inside one element, not the new search that each element
  starts.
- **A lower size limit for the input:** the rule would refuse text that it can
  clean, and the application already bounds the size of a request.
- **Drop the content of an element that is never closed, as a browser hides
  it:** it would lose text that the rules keep today, which a patch release
  does not do.

## References

- ADR-004; ADR-005; SPEC-002 §2; SECURITY.md, *Threat Model*.
