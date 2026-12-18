# ADR-009 — Reading JSON:API Documents into Resources

**Status:** Accepted (3.1.0)
**Date:** 2026-12-18

## Context

The package writes JSON:API documents but did not read them. A server that
takes JSON:API content (a resource object to create or update, with its
relationships as resource identifiers) read the decoded arrays by hand, and
so did a client that consumes a JSON:API API, which also has to match the
identifiers of relationships with the resource objects of `included`.
Both read the same model the renderer writes: type and id, attributes,
relationships, links.

## Decision

- `Core\Read\JsonApiReader` reads a document, as json_decode gives it with
  associative arrays: `resource()` the primary data that is one resource
  object, `resources()` the primary data that is an array of them.
- A resource object becomes a `Resource`: its type and id (the id may be
  absent, as in a document that creates the resource), its attributes as
  state, its links as `Link` (a null link does not exist), and each
  relationship with data as the resources it identifies, embedded under the
  relationship's name; a relationship to nothing, or with links or meta
  only, is left out.
- An identifier whose resource object the document includes becomes that
  resource, with its attributes and links and its own relationships as
  identifiers only: a `Resource` is a tree, and the graph of a compound
  document can have cycles.
- Members the package does not model (`meta`, `lid`, `jsonapi`, the
  `describedby` of a link) are ignored, as JSON:API lets a reader ignore
  what it does not understand.
- A document that does not read is a new code, 4445
  (`MalformedDocumentException`), of the Protocol family: no primary data
  of the shape asked for, a resource object without a type or with members
  out of their rules (attributes named `type`, `id`, `relationships` or
  `links`), linkage that is not resource identifiers, a link that cannot
  be a `Link`. The rules of `Resource` and `Link` decide, and their
  failures are read as the document's: a server answers 400, a client
  treats the response as broken. It is the package's first Protocol
  failure; the conformance suite admits the family.

## Consequences

### Positive

- A server reads JSON:API content into the model it writes responses
  with, and a client reads a compound document without matching
  identifiers by hand.

### Negative

- Relationship names follow the rules of a link relation, as embedded
  resources do: a camel-case name, such as `lineItems`, which JSON:API
  allows, is refused. The renderer has the same rule.
- Attribute values keep the shape json_decode gives them: an empty object
  reads as an empty array.
- An attribute named by digits alone, which JSON:API allows, is refused:
  json_decode turns it into an integer key, and a `Resource` names its
  state with texts.

## Alternatives Considered

- **The reader in kariricode/rest-api.** Rejected: a client of a JSON:API
  API needs it as much as a server, and the format belongs with its
  renderer.
- **Resolving the whole graph of `included`.** Rejected: a cycle has no
  tree, and a resolved graph would need references the model does not
  have.

## References

- JSON:API 1.1 (https://jsonapi.org/format/1.1/): "Top Level", "Resource
  Objects", "Resource Identifier Objects", "Compound Documents", "Links".
- ADR-001; ADR-003; ADR-005; ADR-006.
