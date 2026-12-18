# ADR-008 — Forms on Resources, Written as HAL-FORMS

**Status:** Accepted (3.1.0)
**Date:** 2026-12-18

## Context

A REST client finds what it can do next in the representation it holds
(Fielding 2000 §5.1.5; "REST APIs must be hypertext-driven", 2008). Links
tell it where it can go. They do not tell it how to change a resource:
which method, what content, which fields. HAL has no such control;
HAL-FORMS, an extension by Mike Amundsen, adds `_templates` to a HAL
document: per template the method, a target (the self link when absent),
the content type (`application/json` when absent), a title, and the
properties a client fills in, with core attributes (`name`, `prompt`,
`readOnly`, `regex`, `required`, `templated`, `value`) and additional ones
(`type`, `placeholder`, `min`, `max`, `minLength`, `maxLength`, `step`,
and others). It is a working draft with the media type
`application/prs.hal-forms+json`, implemented by Spring HATEOAS and others.

## Decision

- `Core\Form\Property` and `Core\Form\Template` model a property and a
  template. A property takes the core attributes and the additional ones
  most clients render (`type`, `placeholder`, `min`, `max`, `minLength`,
  `maxLength`, `step`); a template takes the method, the properties, the
  target, the content type and the title. Both are checked when built:
  the method is an HTTP token, each property name once, texts without
  control characters, a range in order; the target, the content type and
  the title follow the rules of a `Link`'s href, type and title, checked
  by building one.
- `Resource` and `ResourceCollection` take their forms, a map of names to
  `Template` (`templates`, a new last constructor parameter, and
  `Resource::withTemplate()`); a name is letters and digits with `.`, `_`,
  `~`, `:` or `-` after the first, and "default" is the one a client takes
  when it takes one.
- `Core\Render\HalFormsRenderer` writes the HAL document `HalRenderer`
  writes, plus `_templates` at the root, each template with the attributes
  that differ from their defaults. HAL-FORMS puts `_templates` at the root
  only, so the forms of embedded resources are not written. It also makes
  `_templates` a required member, and a client ignores a HAL-FORMS
  document without it: without forms the document is plain HAL, and
  `mediaType()` names the media type of what `render()` writes for a
  resource, `application/prs.hal-forms+json` with forms and
  `application/hal+json` without, for the `Content-Type` of the response.
  A state that names `_templates` is refused (4442).
- The mistakes of the code that builds a form are a new code, 4426
  (`InvalidFormException`, Configuration), in the range of a resource
  built wrong.
- `HalRenderer` and `JsonApiRenderer` ignore the forms.

## Consequences

### Positive

- A client of an API that offers HAL-FORMS learns from a response how to
  create, change or remove a resource; rest-api can offer it as one more
  format.

### Negative

- HAL-FORMS is a draft outside the IETF; its `options` (the values a
  property takes) and `cols`/`rows` are not modelled yet.
- A client that asks for HAL-FORMS alone gets HAL for a resource without
  forms; the HTTP layer sets the `Content-Type` that `mediaType()` gives.
- `Resource` gains a constructor parameter. It is the last and optional,
  so positional and named calls of 3.0 keep working.

## Alternatives Considered

- **Forms passed to the renderer, apart from the resource.** Rejected: the
  forms depend on the state of the resource (an order that is paid cannot
  be cancelled), so they belong with it, as its links do.
- **Siren or JSON:API extensions.** Rejected for now: Siren is a format
  of its own, not an addition to HAL, and JSON:API defines no forms.

## References

- M. Amundsen, *The HAL-FORMS Media Type*, working draft
  (https://rwcbook.github.io/hal-forms/), §2, §3.2, §3.3.
- draft-kelly-json-hal-11.
- R. T. Fielding, *Architectural Styles and the Design of Network-based
  Software Architectures*, 2000, §5.1.5; "REST APIs must be
  hypertext-driven", 2008.
- RFC 9110 §9.1.
- ADR-001; ADR-003; ADR-005; ADR-006.
