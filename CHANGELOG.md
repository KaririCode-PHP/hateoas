# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] — 2026-12-16

First release, rebuilt for KaririCode Specification 4.6.0 from the 2025
design.

### Added

- `Link\Link`: a relation by RFC 8288, a target and the target attributes
  of HAL and RFC 8288, checked when built; targets of the `javascript`,
  `vbscript` and `data` schemes are refused.
- `Link\UriTemplate`: RFC 6570 at levels 1 to 4, every operator, prefix and
  explode modifiers; the uritemplate-test suite passes.
- `Link\RouteLinks`: links to the named routes of kariricode/router.
- `Resource\Resource` and `Resource\ResourceCollection`: state, links,
  embedded resources, type and id, as immutable values.
- `Pagination\Page` and `Pagination\PageLinks`: the `self`, `first`,
  `prev`, `next` and `last` links of a page, keeping the query.
- `Render\HalRenderer` with `Render\Curie`, `Render\JsonApiRenderer` for
  JSON:API 1.1, and `Render\LinkHeader` for the RFC 8288 `Link` header, each
  refusing what its format cannot carry.
- `Exception\HateoasCode` and four exceptions on the family bases of
  kariricode/exception, block 4400–4499 under the prefix HA.

[1.0.0]: https://github.com/KaririCode-PHP/hateoas/releases/tag/v1.0.0
