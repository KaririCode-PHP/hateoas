# ADR-004 — Dependencies and the Router Adapter

**Status:** Accepted
**Date:** 2026-12-16

## Context

Links point at the application's routes, and kariricode/router already
knows them and generates their URLs through `Contract\UrlGenerator`.
Building those URLs again in this package would duplicate the route table
and drift from it. Not every application uses that router, though, and
Specification §31 asks for a runtime with no dependency a user does not
need. URI templates, percent-encoding and the formats need nothing beyond
PHP and ext-mbstring.

## Decision

- The runtime requires PHP ^8.4, ext-mbstring (to count the characters of a
  template prefix) and kariricode/exception ^2.1.8, for the family bases
  and the HA block (ADR-005). Nothing else.
- `RouteLinks` adapts kariricode/router: it takes a `UrlGenerator` and
  builds a `Link` to a named route with its parameters and query. The
  router is suggested, not required, and kariricode/router ^4.2 is the only
  package in `require-dev`, where `RouteLinksTest` runs against its real
  generator.
- Only `Link/RouteLinks.php` imports the router; only the exceptions import
  kariricode/exception. SpecConformanceTest holds the imports there.
- The router's own exceptions, for an unknown route or a parameter that
  breaks its type, pass through.

## Consequences

- An application without kariricode/router installs nothing for it;
  `RouteLinks` is the only type that needs it.
- Links to routes follow the route table, including its parameter types.
- Another router can be adapted the same way in the application: a link is
  a relation and a string.

## Alternatives Considered

- **A URL generator in this package.** Rejected: it would copy the route
  table.
- **Require kariricode/router.** Rejected: Specification §31; most of the
  package needs no router.
- **PSR-7 or kariricode/http for responses.** Rejected: the renderers return
  arrays and strings (ADR-003); the HTTP layer writes them.

## References

- kariricode/router, `Contract\UrlGenerator`: https://github.com/KaririCode-PHP/router
- KaririCode Specification 4.6.0, §31.
