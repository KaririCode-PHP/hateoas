# ADR-002 — Links Are Checked When Built

**Status:** Accepted
**Date:** 2026-12-16

## Context

A link is a relation type, a target and target attributes (RFC 8288 §2).
Each format writes it differently: HAL as a link object, JSON:API as a
member of a links object, the `Link` header as text between `<` and `>`
followed by parameters. A target with a quote, a space or a line break
breaks the header and can inject a parameter or another header; a
`javascript:` target runs in a client that renders it as an anchor; a
template that does not parse fails in the client that expands it. Targets
often carry values from the request: an identifier, a search term, a
filter.

## Decision

- `Link` checks every field in its constructor and refuses a mistake with
  a coded `InvalidLinkException`:
  - the relation by the `reg-rel-type` rule of RFC 8288 §3.3, or an
    extension, a URI or a CURIE;
  - the target as a URI or IRI reference without whitespace, control
    characters, quotes, braces or `<>\^`|`, and not of the `javascript`,
    `vbscript` or `data` scheme;
  - a templated target as an RFC 6570 template that parses;
  - `type`, `title`, `hreflang`, `name`, `profile` and `deprecation` by
    their own rules.
- `UriTemplate` parses a template once and expands it at all four levels of
  RFC 6570, encoding every value for its place; a template out of the
  grammar is refused with the offset where it breaks.
- `Link::expand()` returns a plain link with the same attributes, checked
  again, so an expansion that is no target, or that yields a scheme a client
  would run, is refused too.
- The uritemplate-test suite, kept with its licence among the fixtures, is
  the reference of the expansion.

## Consequences

- Every renderer receives links it can write; the checks a format needs on
  top, such as no template in a header, are the renderer's (ADR-003).
- Values from a request cannot change the structure of a URI or a header
  (ASVS 5.0 V1.2.1, V1.2.2; SECURITY.md).
- A link costs a few regular expressions to build; a template, one parse.

## Alternatives Considered

- **Accept any string and escape at render time.** Rejected: each renderer
  would need its own escaping, and a bad target would surface only in the
  format that cannot carry it.
- **A URI library.** Rejected: the checks are a few patterns, and the
  runtime stays at kariricode/exception (ADR-004).
- **Expand templates with a third-party implementation.** Rejected for the
  same reason; the suite that implementations share holds this one to the
  RFC.

## References

- RFC 8288, Web Linking: https://www.rfc-editor.org/rfc/rfc8288
- RFC 6570, URI Template: https://www.rfc-editor.org/rfc/rfc6570
- RFC 3986, URI Generic Syntax: https://www.rfc-editor.org/rfc/rfc3986
- uritemplate-test: https://github.com/uri-templates/uritemplate-test
- OWASP ASVS 5.0, V1.2.1 and V1.2.2: https://github.com/OWASP/ASVS/tree/v5.0.0

## Amendment — 2026-12-28

"Cannot change the structure of a URI" above is too broad. It holds for the
header, and for the reserved characters of a value. Three things reach a URI as
they are, so the handler checks them before it builds the link:

- **A value for `{+x}` or `{#x}`.** RFC 6570 keeps its reserved characters.
- **`.`, `..` and an empty value in a path.** No encoding changes what they mean:
  a client resolves a segment `.` or `..`, and an empty value at the start of a
  path leaves `//`, so the next value is read as a host.
- **The path given to `PageLinks`.** It may start with `//`, which names a host.

SPEC-001 says so in §3 and §6. The rest of the decision stands.
