# ADR-001 — Representations Are Immutable Values

**Status:** Accepted
**Date:** 2026-12-16

## Context

A hypermedia response is built in a handler from data the application
already has, and written once. A common PHP approach, the one of
willdurand/hateoas, puts attributes or mapping files on the application's
entities to name the relations, and lets a serializer walk the entities by
reflection to add `_links` and `_embedded`. That couples the representation
to the entity classes, to a serializer and to reflection at request time,
and it leaves the shape of a response to configuration read far from the
handler. Specification 4.6.0 asks for immutable values checked
in their constructors (ARFA P1).

## Decision

- A representation is a value the handler builds: `Resource` holds state
  (property names to JSON values), a list of `Link`, embedded resources by
  relation, and an optional `type` and `id`; `ResourceCollection` holds a
  relation, a list of `Resource`, and the links and state of the list.
- Both are `final readonly` and check every field in the constructor:
  state JSON can encode as it is (null, booleans, integers, finite floats,
  UTF-8 texts and arrays of them, 64 levels at most), links that are `Link`,
  embedded values that are `Resource`, an identity in the rules.
  `Resource\Rules`, `@internal`, holds the checks both share.
- `withLink()`, `withEmbedded()` and `withLinks()` return copies; there are
  no setters and no getters beyond the public readonly properties.
- The package never inspects application objects: the handler maps its
  data to state.

## Consequences

- A representation is plain data: it can be built in a test, compared,
  logged, and rendered by any of the renderers (ADR-003) without setup.
- A mistake in the data (an object in the state, `INF`, a text that is
  not UTF-8) is found where it is made, with a code, instead of failing in
  `json_encode()` later.
- Mapping an entity to state is the handler's code. A helper that maps by
  attributes could sit on top of this package, in the application or in
  another package, without changing it.

## Alternatives Considered

- **Attributes on entities and a serializer that adds links.** Rejected:
  it ties responses to entity classes and to reflection, and spreads the
  shape of a response over configuration.
- **Arrays with conventions (`_links` keys) built by hand.** Rejected: no
  checks, and the array would be one format, HAL, not a model that renders
  as three.
- **Mutable builders.** Rejected: ARFA P1; a copy per change costs little
  for the size of a response.

## References

- ARFA 1.3, P1 Immutable State.
- RFC 8259, The JSON Data Interchange Format: https://www.rfc-editor.org/rfc/rfc8259
- KaririCode Specification 4.6.0, §12 and §18.
