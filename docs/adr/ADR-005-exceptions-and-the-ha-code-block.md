# ADR-005 — Exceptions and the HA Code Block

**Status:** Accepted
**Date:** 2026-12-16

## Context

kariricode/exception gives every package family bases, whose type says who
must act, and a registry of code blocks, CODE-BLOCKS.md, where each package
claims a block and a prefix before its first coded release (registry rule
3). The mistakes this package refuses are made by the code that builds a
response: a link, a template, a resource or a page out of the rules, a
representation a format cannot carry, and a renderer or page links set up
wrong. Specification E-047 keeps input out of messages that reach logs.

## Decision

- The package throws codes of block 4400–4499 under the prefix HA, which
  kariricode/exception 2.1.8 registers for it. `HateoasCode` is the code
  table, laid out by area:

  | Range | Area |
  |---|---|
  | 4400–4419 | a link or a URI template built wrong |
  | 4420–4439 | a resource, a collection or a page built wrong |
  | 4440–4469 | what a representation cannot carry |
  | 4470–4499 | a renderer or page links set up wrong |

- Four exceptions, final, built only through named constructors, each
  implementing the marker `HateoasException`:

  | Exception | Family | Codes |
  |---|---|---|
  | `InvalidLinkException` | Validation | 4400–4404 |
  | `InvalidResourceException` | Validation | 4420–4424 |
  | `RepresentationException` | Validation | 4440–4444 |
  | `HypermediaConfigurationException` | Configuration | 4470 |

- A message names the rule and, for a template, the offset where it breaks.
  It never repeats a value it was given; a template variable is named only
  after the grammar has accepted its name.

## Consequences

- An API answers all of them with 500: they are the server's mistakes,
  found before a response leaves it, with a code that says which rule.
- Nothing from a request reaches a log through these exceptions.
- `CodeBlockRegistryTest` checks the block and the prefix against the
  registry installed with kariricode/exception, and that every code sits in
  a range of the table above.

## Alternatives Considered

- **One exception for every mistake.** Rejected: a link, a resource and a
  format are fixed in different places, and the type says which.
- **PHP's `InvalidArgumentException`.** Rejected: no code, no family, no
  registry.

## References

- kariricode/exception CODE-BLOCKS.md:
  https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
- KaririCode Specification 4.6.0, E-047.

## Amendment — 3.0.0 (2026-12-18)

ADR-006 gives each code its own final class: the four exceptions of this
record become 17, and `InvalidLinkException`, `InvalidResourceException` and
`RepresentationException` the interfaces of their blocks. Every code moves to
`Configuration`, which an API answers with 500 as the consequences above say,
except the query of a request that page links cannot carry, which takes the
new code HA_4425 `InvalidPageQuery`, a `Validation` failure (4420–4439 keeps
its area: a resource, a collection or a page).

## Amendment — 3.1.0 (2026-12-18)

Two codes join the layout, each in the area it belongs to:
HA_4426 `InvalidForm`, a form built wrong, `Configuration`, in 4420–4439
with the resource that carries it (ADR-008); and HA_4445
`MalformedDocument`, a JSON:API document that does not read, the package's
first `Protocol` failure, which an API answers with 400, in 4440–4469 with
what a representation can or cannot carry (ADR-009). The final exceptions
become 19.
