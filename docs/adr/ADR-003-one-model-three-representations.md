# ADR-003 — One Model, Three Representations

**Status:** Accepted
**Date:** 2026-12-16

## Context

APIs that carry links choose among a few formats: HAL, which PHP
hypermedia libraries such as willdurand/hateoas and mezzio-hal write; JSON:API, which also fixes the shape of
resources, relationships and compound documents; and the `Link` header,
which carries links beside any body, as RFC 8288 defines and as GitHub's
API pages its results. The formats overlap but are not equal: HAL takes
templates and CURIEs, JSON:API needs a type and an id on every resource and
one link per relation, a header takes no template. A library that drops
what a format cannot carry produces a response that silently differs from
what the handler built.

## Decision

- One model, `Resource` and `ResourceCollection` (ADR-001), and three
  renderers over it:
  - `HalRenderer` writes draft-kelly-json-hal-11: properties, `_links`,
    `_embedded`, and the renderer's `Curie`s at the top;
  - `JsonApiRenderer` writes a JSON:API 1.1 document: resource objects,
    relationships by identifier, `included` once per type and id, a
    collection's links and meta;
  - `LinkHeader` writes the value of an RFC 8288 `Link` header, quoted, with
    IRIs converted to URIs and non-ASCII titles as `title*` (RFC 8187).
- What a format cannot carry is refused with a coded
  `RepresentationException`, never dropped: a template in a header or in a
  JSON:API links object, two links of one relation in a links object, a
  resource without identity in a JSON:API document, a member name the
  format forbids or reserves, two different resources with one identity, a
  HAL resource with nothing to write.
- Renderers return arrays for `json_encode()`, and strings for headers;
  they do not encode JSON, set headers or negotiate media types. Each
  exposes its media type as a constant.

## Consequences

- A handler builds once and chooses the format per request; tests compare
  arrays.
- A response either holds what the handler built or fails with a code; the
  limits are listed in SPEC-001 §6.
- The HTTP layer owns encoding and headers, so the package stays free of
  PSR-7 and of any HTTP library (ADR-004).

## Alternatives Considered

- **HAL only.** Rejected: JSON:API is the other format clients expect, and
  the `Link` header serves bodies that are not hypermedia, such as files.
- **Drop what a format cannot carry.** Rejected: silent loss.
- **Write JSON text.** Rejected: arrays compose with the application's
  encoder and its flags, and JSON built by hand invites injection (ASVS 5.0
  V1.2.3).

## References

- draft-kelly-json-hal-11, JSON Hypertext Application Language: https://datatracker.ietf.org/doc/html/draft-kelly-json-hal-11
- JSON:API 1.1: https://jsonapi.org/format/1.1/
- RFC 8288 §3, the Link header field: https://www.rfc-editor.org/rfc/rfc8288#section-3
- RFC 8187: https://www.rfc-editor.org/rfc/rfc8187

## Amendment — 2026-12-28

"Never dropped" above is too broad. The renderers leave these out without an
error, and a handler that needs them chooses a format that writes them:

- **Forms.** Only `HalFormsRenderer` writes them (ADR-008), and only the forms
  of the top resource or collection. `HalRenderer` and `JsonApiRenderer` leave
  every form out.
- **Three link attributes.** `name`, `profile` and `deprecation` are HAL's.
  `JsonApiRenderer` and `LinkHeader` leave them out and write the link.

Neither changes the state, the target or the relation a client reads. The rest
of the decision stands: a template, a repeated relation, a name or an identity
that a format cannot carry is refused.
