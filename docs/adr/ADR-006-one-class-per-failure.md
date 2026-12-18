# ADR-006 — One Final Class per Failure

**Status:** Accepted
**Date:** 2026-12-18

## Context

KaririCode Specification 4.8.1 §8.4 (errata E-073 to E-076) settles the
shape of a failure: each failure a component raises is a `final` class on
the base of its family; its private constructor fixes the code; each public
static named constructor states one rule and takes no text from its caller;
what a handler needs is typed data. The family follows who can fix the
failure: input that breaks a rule is `Validation`, a definition, a setting
or a call that breaks the component's API is `Configuration` (E-075, E-076).

Hateoas 2.0.0 kept four classes (ADR-005) for 16 codes, and every named
constructor but two took the rule as text: `invalidHref($rule)`,
`invalidState($rule)`, `invalidSetting($setting, $rule)`,
`unrenderableLink($format, $rule)`. A rule had as many wordings as call
sites, and a handler could not tell two failures of one code apart without
reading text. Three classes were `Validation`, which kariricode/http's
ProblemDetails answers with 422, while ADR-005 says these are mistakes of the
code that builds a response, which an API answers with 500. One rule was the
client's: page links keep the query of the request, and a client can send a
query nested deeper than they accept.

## Decision

- **One final class per code.** Each `HateoasCode` case has its own final
  class whose private constructor fixes the code, built only by its named
  constructors: 17 classes and 56 named constructors (the README lists them).
  `InvalidLinkException`, `InvalidResourceException` and
  `RepresentationException` become the interfaces of their blocks, so a
  `catch` of them keeps working; `HypermediaConfigurationException` stays the
  class of HA_4470.
- **No text from callers.** Each rule is a named constructor:
  `InvalidHrefException::activeScheme()`,
  `InvalidTemplateException::unclosedExpression($offset)`,
  `InvalidPageException::numberBelowOne($number)`,
  `HypermediaConfigurationException::curieTemplate($previous)`. The object of
  a JSON:API member name is an enum, `JsonApiObject`. Rules that were joined
  in one text are two: a type and an id of a resource, a template and a
  repeated relation in a JSON:API links object, a list of CURIEs and a CURIE
  named twice.
- **Families by who fixes the failure.** Every code is `Configuration` but
  one: the mistakes of the code that builds a response, which an API answers
  with 500, as ADR-005 says. The query of the request that page links cannot
  carry moves to a code of its own, HA_4425 `InvalidPageQuery`, a
  `Validation` failure an API answers with 422, since the client sent it.
- **Messages state the rule.** What varies is typed data on the failure: the
  attribute of a link, the offset of a template, the name of a template
  variable, the number, size or total of a page, the relation that repeats,
  the JSON:API object and member, the setting and the name of a CURIE. A
  member name and a CURIE name stay out of the message (E-047).

## Consequences

- One rule has one wording, written once in its class; a handler reads the
  class and its typed data.
- A major release: the named constructors, the families of 15 codes and the
  code of a deep query change. The README's "Upgrading from 2.x" maps them.
- A query a client nests too deep is answered with 422, not with the 500 of
  a mistake of the server.

## Alternatives Considered

- **Keep the classes with several codes.** Rejected: §8.4 gives each code
  its class.
- **Keep `Validation` for the mistakes of the code that builds a response.**
  Rejected: the client cannot fix them, and a 422 would tell it to.
- **Leave the deep query under HA_4423.** Rejected: one code would hold a
  failure of the server and one of the client, in one family.

## References

- KaririCode Specification 4.8.1 §8.4; errata E-047, E-073 to E-076.
- kariricode/exception CODE-BLOCKS.md:
  https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
- ADR-005.
