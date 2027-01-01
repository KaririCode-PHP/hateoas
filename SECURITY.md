# Security Policy

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Supported versions

| Version | Supported |
|---|---|
| 3.x | yes |
| < 3.0 | no |

## Reporting a vulnerability

Report it privately through GitHub's
[security advisories](https://github.com/KaririCode-PHP/hateoas/security/advisories/new),
or by e-mail to [security@kariricode.org](mailto:security@kariricode.org). Please do not open a public
issue.

## Risk-based remediation targets

For supported releases, a confirmed vulnerability in this package, in a runtime
dependency or in the tools that build a release is corrected within these
calendar days, counted from the day its severity is confirmed (ASVS 5.0 V15.1.1):

| Priority | Remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

They are targets, not guarantees. Specification §24.6 applies as well: a report is
acknowledged within 7 days and triaged within 14, in private, and disclosure is
coordinated. A stricter deadline of another policy comes first. An exception
records its reason, the mitigation, an owner and an expiry date.

## Threat model

The handler builds a representation, and some of what it holds comes from
the request: an identifier in a path, a search term in a template, the
filters a page link carries forward. The package writes URIs, JSON values
and a header value from them, and encodes each value for the place it
lands in. It defends these things:

| Threat | Defence |
|---|---|
| A value that changes a URI: `?status=paid&admin=1` as a search term, `../` in a path | template expansion encodes the reserved characters of a value, except for `{+x}` and `{#x}`, which keep them by RFC 6570, so the handler gives those two no value from a request; page links encode the query by RFC 3986 (SPEC-001 §3, §4). A value that leads out of the path, a segment `.` or `..` or a `//` at the start, is refused, in a template, a named route and the path of page links (HA_4400) |
| A target a client would run: `javascript:`, `vbscript:`, `data:` | refused in any letter case, in a target, a template, an expansion, a `profile` or a `deprecation` (HA_4400, HA_4402), and in the `href` of a CURIE (HA_4470) |
| Header injection through a link: a line break, a quote or `>` in a target, a title or a type | targets hold no ASCII control character, quote or `<>`, and attributes no ASCII control character; header parameters are quoted with `"` and `\` escaped, non-ASCII targets and relations percent-encoded and non-ASCII titles written by RFC 8187 (SPEC-001 §5.3) |
| A template that hides an expression in a literal, or a value that is not text | the grammar is checked when the template is parsed, with the offset of the mistake; values are texts, integers, finite numbers, lists and maps (HA_4403, HA_4404) |
| JSON built by hand, or values JSON cannot encode as they are | the renderers return arrays for `json_encode()`; state holds only JSON values, valid UTF-8, at most 64 levels deep (HA_4420) |
| A response that differs from what the handler built | a template, a name or a repeated relation that a format cannot carry is refused (ADR-003); left out without an error are forms outside HAL-FORMS, the forms of embedded resources and items, and, in JSON:API and the `Link` header, a link's `name`, `profile` and `deprecation` |
| A JSON:API document a client sends that is malformed or hostile: members of the wrong type, an attribute named `id`, linkage that is no identifier, a `javascript:` link | `JsonApiReader` checks every member it reads and builds only `Resource` and `Link`, whose rules apply; anything else is refused with HA_4445, a `Protocol` failure answered with 400 (SPEC-001 §5.5) |
| A compound document whose relationships form a cycle, or name one resource many times | included resources are resolved one level deep and each is built once, so the work of the reader grows with the size of the document, whatever its graph (SPEC-001 §5.5); the application limits that size, and builds its response from its own data: rendering the resource it read can cost far more (SPEC-001 §6) |
| Input in logs through an exception | messages name the rule and never repeat a value (E-047) |

Out of scope, by design:

- Which links a user may see: the handler decides which links to add;
  a link to an action the user may not take tells them it exists.
- The response: `Content-Type`, the `Link` header and the body are written
  by the HTTP layer, with the media type constants of the renderers.
- What a client does with a link it follows: the package checks the
  target's form and scheme, not where it leads; an absolute target to
  another host is allowed.

## ASVS 5.0 requirement map

The target is level 1; ASVS verifies applications, so each row names what
the package does and what stays with the application. The requirement text
is summarized here; the authoritative wording is in
[OWASP ASVS 5.0.0](https://github.com/OWASP/ASVS/tree/v5.0.0), chapters V1
and V2.

| Requirement | Level | What the package does | Left to the application | Evidence |
|---|---|---|---|---|
| V1.2.1 output encoding for an HTTP response is relevant for the context, such as HTTP header fields | 1 | the `Link` header value is quoted and escaped, targets and relations beyond ASCII percent-encoded, titles beyond ASCII by RFC 8187; no link holds an ASCII control character | write the value as the header, with the HTTP layer | `LinkHeaderTest`, `LinkTest::aTargetOutOfTheRulesIsRefused` |
| V1.2.2 untrusted data in a URL built dynamically is encoded for its context, and only safe protocols are allowed | 1 | values are encoded by RFC 6570 in templates and by RFC 3986 in page links; `javascript:`, `vbscript:` and `data:` targets are refused | build links with templates or `PageLinks` rather than by concatenation, with no value from a request in `{+x}` or `{#x}`, and refuse `.`, `..` and an empty value in a path | `UriTemplateTest`, `PageLinksTest`, `LinkTest::aTargetOfASchemeAClientWouldRunIsRefused` |
| V1.2.3 output encoding or escaping is used when building JSON | 1 | the renderers build arrays, never JSON text; the state holds only values JSON can encode as they are | encode with `json_encode()` and `JSON_THROW_ON_ERROR` | `ResourceTest`, `HalRendererTest`, `HalFormsRendererTest`, `JsonApiRendererTest` |
| V2.2.1 input is validated against an expected structure and logical limits | 1 | `JsonApiReader` reads a JSON:API document by its structure: one resource object or an array of them, typed members, resource identifiers, links that are `Link`; what breaks it is refused with HA_4445 | limit the size of the content; decode with `json_decode()`, a depth limit and `JSON_THROW_ON_ERROR`; check the attributes against the rules of the domain | `JsonApiReaderTest` |

## Supply chain

- Runtime dependencies: `kariricode/exception`, the family bases and the
  code table, which needs `kariricode/contract`; and `ext-mbstring`.
- `composer.lock` is committed. `composer security` validates the manifest,
  audits the runtime lock and the toolchain lock (`.kcode/composer.lock`)
  for advisories, scans the tree for secrets and runs the fail-closed tests.
- `composer sbom` writes a CycloneDX document; CI keeps it as a build
  artifact.
- The uritemplate-test suite in `tests/Fixture/UriTemplate` is data, read
  by the tests and never run; it keeps its Apache 2.0 licence there.
- CI installs kcode with a verified checksum, pins every action by its full
  commit SHA, and runs the dependency review on pull requests.
- Release tags are created and signed by the maintainer (Specification 4.11.1
  §32.2).
