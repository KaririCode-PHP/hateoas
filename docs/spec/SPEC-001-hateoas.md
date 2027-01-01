# SPEC-001 — kariricode/hateoas 3.2.1

**Status:** Accepted
**Date:** 2026-12-29
**Specification:** KaririCode Specification 4.11.1, ARFA 1.3 level 1

The normative behaviour of the package. "MUST" and "MUST NOT" are used as in
RFC 2119; each rule names the test class that checks it.

## 1. Scope

The package models what a REST representation carries (state, typed links,
embedded resources, forms), expands URI templates, builds the links of a
page, writes the model in four formats, and reads JSON:API documents back
into it. It follows these editions:

| Document | Edition | Used for |
|---|---|---|
| RFC 8288, Web Linking | October 2017 | relation types, target attributes, the `Link` header |
| RFC 6570, URI Template | March 2012 | templated targets, levels 1 to 4 |
| RFC 8187 | September 2017 | `title*` in the `Link` header |
| RFC 3986 | January 2005 | URI references, percent-encoding |
| draft-kelly-json-hal-11 | October 2023 | HAL (`application/hal+json`) |
| JSON:API | 1.1 | JSON:API documents (`application/vnd.api+json`), written and read |
| HAL-FORMS | working draft, last updated September 2025 | forms (`application/prs.hal-forms+json`) |

HAL has no standard beyond the draft, an individual submission that
expired in April 2024 without IETF standing; the package writes the shapes
of -11. HAL-FORMS is a working draft of its author, with a media type in
the `prs.` tree; the package writes the shapes of the draft at
github.com/rwcbook/hal-forms. The package reads JSON:API documents and no
other format, and does not negotiate media types, send responses or set
headers: it returns arrays for `json_encode()`, the text of a header value,
and resources from the arrays `json_decode()` gives.

## 2. Types

| Type | Tier | Role |
|---|---|---|
| `Core\Link\Link` | `@api` | a relation, a target and its attributes |
| `Core\Link\UriTemplate` | `@api` | a parsed RFC 6570 template: `expand()`, `variables()` |
| `Core\Link\Template\PathOfTemplate` | `@internal` | whether values lead a link out of the path its template wrote |
| `Integration\RouteLinks` | `@api` | links to named routes of kariricode/router |
| `Core\Link\Template\Expression`, `VarSpec`, `Operator`, `Encoder` | `@internal` | the parts of a template |
| `Core\Resource\Resource` | `@api` | state, links, embedded resources, type, id and forms |
| `Core\Resource\ResourceCollection` | `@api` | a relation, its items, and the links and state of the list |
| `Core\Resource\Rules` | `@internal` | the checks a resource and a collection share |
| `Core\Form\Template`, `Property` | `@api` | a form: the request of a transition, and the fields it carries |
| `Core\Pagination\Page`, `PageLinks` | `@api` | where a page stands; its links |
| `Core\Render\HalRenderer`, `Curie` | `@api` | HAL, with its CURIEs |
| `Core\Render\JsonApiRenderer` | `@api` | JSON:API 1.1 |
| `Core\Render\HalFormsRenderer` | `@api` | HAL with its forms, HAL-FORMS |
| `Core\Render\LinkHeader` | `@api` | the value of a `Link` header |
| `Core\Read\JsonApiReader` | `@api` | JSON:API documents as resources |
| `Exception\HateoasCode`, `HateoasException`, the interfaces `InvalidLinkException`, `InvalidResourceException` and `RepresentationException`, and 19 final exceptions | `@api` | §7 |
| `Enum\JsonApiObject` | `@api` | the JSON:API object of a member name, as a failure names it |

Every type but the exceptions is `final readonly`; nothing holds static
state. Values are checked in their constructors (SpecConformanceTest).

- A relation MUST be a registered name by the `reg-rel-type` rule of RFC
  8288 §3.3 (`LOALPHA *( LOALPHA / DIGIT / "." / "-" )`), or an extension:
  a URI or a CURIE, `prefix:reference` (LinkTest).
- A target MUST be a non-empty URI or IRI reference without whitespace,
  control characters, `"`, `<`, `>`, `\`, `^`, `` ` ``, `{`, `|` or `}`;
  a templated target MUST parse as §3 says and MUST NOT be empty (LinkTest).
- A target, templated or not, and a `profile` or `deprecation` MUST NOT
  be of the `javascript`, `vbscript` or `data` scheme, in any letter case;
  an expansion that yields one is refused too (LinkTest).
- An expansion MUST stay in the path of its template: it does not start with
  `//`, and has no more segments `.` or `..` than the template wrote itself,
  encoded ones included, else HA_4400. The same holds for a parameter of a
  named route (LinkTest, RouteLinksTest).
- `type` is a media type, `title` 1 to 512 characters of UTF-8 without
  control characters, `hreflang` a language tag, `name` 1 to 128 of
  `A–Z a–z 0–9 . _ ~ : -`, and `profile` and `deprecation` absolute URIs
  (LinkTest).
- State MUST name each property with a non-empty UTF-8 text that is not an
  integer, and hold only null, booleans, integers, finite floats, UTF-8
  texts and arrays of them, at most 64 levels deep counting the state
  itself (ResourceTest).
- Links MUST be a list of `Link`; embedded resources MUST map relations to
  one `Resource` or a list of them; a collection's items MUST be a list of
  `Resource` under a relation (ResourceTest, ResourceCollectionTest).
- A `type` is 1 to 128 letters, digits, `-` and `_`, starting and ending
  with a letter or digit; an `id` is 1 to 1024 characters without control
  characters, and MUST come with a type (ResourceTest).
- Forms MUST map names, a letter or digit followed by up to 127 of
  `A–Z a–z 0–9 . _ ~ : -`, to `Template` (ResourceTest,
  ResourceCollectionTest).
- `withLink()`, `withEmbedded()`, `withTemplate()` and `withLinks()` return
  a copy that keeps what it does not change; adding a relation again to
  `withEmbedded()` replaces its resources, and a name again to
  `withTemplate()` its form (ResourceTest, ResourceCollectionTest).
- A template's method MUST be an HTTP token (RFC 9110 §5.6.2); its
  properties a list of `Property`, each name once; its target, content type
  and title follow the rules of a link's target, `type` and `title`. A
  property's name MUST be 1 to 256 characters of UTF-8 without control
  characters, its prompt, placeholder, regex and value UTF-8 without control
  characters, its type a lower-case word with `-`, such as `email` or
  `datetime-local`; `min` MUST NOT exceed `max`, lengths are 0 or more with
  `minLength` not above `maxLength`, `step` is above 0, and numbers are
  finite (FormTest).

## 3. URI templates

`UriTemplate` implements the four levels of RFC 6570 and every operator of
its Appendix A: simple, `+`, `#`, `.`, `/`, `;`, `?` and `&`, with prefix
(`:n`, 1 to 9999 characters, counted in Unicode characters) and explode
(`*`) modifiers.

- Every example and test of the uritemplate-test suite MUST pass: the
  examples by level and by section, the extended tests, and the negative
  tests, which MUST be refused. The suite is kept in
  `tests/Fixture/UriTemplate` with its Apache 2.0 licence (UriTemplateTest).
- A template that breaks the grammar MUST be refused with the character
  offset where it breaks: an unclosed or nested expression, an empty one, a
  literal with a space, a control character, `"`, `<`, `>`, `\`, `^`,
  `` ` ``, `|` or `}`, or `%` outside a percent-encoded triplet, and the
  operators RFC 6570 reserves, `=`, `,`, `!`, `@` and `|` (UriTemplateTest).
- A value MUST be a UTF-8 text, an integer, a finite float, or a list or
  map of them; `null` is undefined and skipped, in lists and maps too. A
  prefix MUST NOT apply to a list or a map. Anything else is refused,
  naming the variable (UriTemplateTest).
- Unreserved characters pass; for `+` and `#`, and in literals, reserved
  characters and percent-encoded triplets pass too; every other byte is
  percent-encoded as UTF-8 (UriTemplateTest).
- `variables()` lists the names in the order they first appear, once each
  (UriTemplateTest).

## 4. Pages

- A `Page` MUST have a number and a size of 1 or more, and either a total
  of 0 or more or whether more pages follow, not both (PageTest).
- With a total, the last page is `max(1, ceil(total / size))`; `next`
  exists below the last page, `prev` above the first, and a page past the
  end points `prev` at the last page. Without a total, `next` exists when
  more pages follow and there is no `last` (PageTest).
- `PageLinks` writes `self`, `first`, `prev`, `next` and `last`, in that
  order, leaving out the ones that do not exist. Each keeps the query it is
  given and sets the number and size parameters, `page[number]` and
  `page[size]` unless others are named, replacing what the query held
  there (PageLinksTest).
- A parameter name MUST be a name with up to three bracketed keys, and the
  size parameter MUST NOT be the number parameter or a key inside it or
  around it (PageLinksTest).
- The path MUST hold no query or fragment; the query MUST hold only texts,
  numbers, booleans, null and arrays of them, at most 8 levels deep. The
  query is encoded by RFC 3986: `true` becomes `1`, `false` `0`, and `null`
  is left out (PageLinksTest).

## 5. Representations

The renderers return arrays meant for `json_encode()`, or a string for the
header; they keep the order of state, links, resources and forms as given.
The reader goes the other way, from the arrays of `json_decode()` (§5.5).

### 5.1. HAL

- The state is written as properties; `_links` holds the links by relation,
  one link as an object and several as an array; `_embedded` holds the
  embedded resources by relation, a `Resource` as an object and a list as an
  array, even of one or none (HalRendererTest).
- A link object carries `href` and, when set, `templated: true`, `type`,
  `deprecation`, `name`, `profile`, `title` and `hreflang` (HalRendererTest).
- The renderer's CURIEs MUST be written once, as the array `curies` in the
  `_links` of the top-level resource or collection, each with `name`,
  `href` and `templated: true`. A CURIE's `href` MUST be a template whose
  only variable is `rel`; names are unique (CurieTest, HalRendererTest).
- A collection is written as its state and links, with its items in
  `_embedded` under its relation (HalRendererTest).
- A property `_links` or `_embedded` in the state, a link of the relation
  `curies`, and a resource with no property, link or embedded resource MUST
  be refused (HalRendererTest).

### 5.2. JSON:API

- The document holds `jsonapi: {version: "1.1"}` and `data`: the resource
  object, or the list of the collection's items (JsonApiRendererTest).
- A resource object holds `type`, `id`, `attributes` (the state),
  `relationships` (each embedded relation as `{data: identifier}` or
  `{data: [identifiers]}`) and `links`, each left out when empty. An `id`
  or `type` in the state is set aside when it holds the identity, as text
  or integer, and refused otherwise (JsonApiRendererTest).
- Every embedded resource, at any depth, is written once in `included`,
  breadth first; a resource already in `data` is not repeated, and two
  different resource objects with one type and id MUST be refused, as
  JSON:API allows one per pair (JsonApiRendererTest).
- A collection's links become the document's `links`, and its state its
  `meta` (JsonApiRendererTest).
- Every resource MUST have a type and an id. Member names of attributes, at
  any depth, of relationships, of meta and of links objects MUST be letters,
  digits and characters beyond ASCII, with `-`, `_` or a space allowed
  inside; an attribute and a relationship MUST NOT share a name, nor a
  relationship be named `type` or `id` (JsonApiRendererTest).
- A links object takes one link per relation and no template. A link with
  `title`, `type` or `hreflang` is a link object with `href`; otherwise its
  `href` as a string (JsonApiRendererTest).

JSON:API 1.0 reserved `links` and `relationships` inside attribute values;
1.1, the version written, does not, and the renderer keeps them.

### 5.3. Link header

- Links are joined with `, `; each is `<target>; rel="…"`, followed by
  `type`, `hreflang` and `title` when set, quoted with `"` and `\` escaped
  (LinkHeaderTest).
- Bytes of the target beyond ASCII MUST be percent-encoded, converting an
  IRI to a URI as RFC 8288 §3.1 asks, and so MUST those of a relation (§3.3).
  A title of printable ASCII is written
  as `title`; any other as `title*=UTF-8''…` by RFC 8187 (LinkHeaderTest).
- A templated link MUST be refused, and so must anything but a list of
  `Link`; an empty list gives an empty value (LinkHeaderTest).

### 5.4. HAL-FORMS

- The document is the HAL document of §5.1, with the forms of the resource
  or collection written in `_templates` at the root, by name, when it has
  any; without forms the document is the HAL one (HalFormsRendererTest).
- HAL-FORMS makes `_templates` a required member, so `mediaType()` MUST
  give `application/prs.hal-forms+json` for a resource or collection with
  forms and `application/hal+json` for one without (HalFormsRendererTest).
- A template object holds `method` and `properties` (an array, even empty),
  and `title`, `contentType` and `target` when set; a client takes
  `application/json` for no `contentType` and the self link for no
  `target`, as HAL-FORMS §3.2 says (HalFormsRendererTest).
- A property object holds `name`, and each attribute that differs from its
  default: `prompt`, `required`, `readOnly`, `regex`, `templated`, `value`,
  `type`, `placeholder`, `min`, `max`, `minLength`, `maxLength` and `step`;
  `false` is left out (HalFormsRendererTest).
- A property `_templates` in the state MUST be refused, besides what §5.1
  refuses (HalFormsRendererTest).

### 5.5. Reading JSON:API

- `resource()` reads primary data that is one resource object;
  `resources()` an array of them, in order. Anything else as `data` MUST be
  refused (JsonApiReaderTest).
- A resource object becomes a `Resource`: its `type`, its `id` when it has
  one (a document that creates a resource may leave it out), its
  `attributes` as state, its `links` as `Link`, and each relationship with
  `data` as the resources it identifies, under the relationship's name; a
  relationship whose `data` is null or absent, and a link that is null, are
  left out (JsonApiReaderTest).
- An identifier of a resource object in `included` becomes that resource,
  with its attributes and links and its own relationships as identifiers;
  any other identifier becomes a resource with its type and id alone. So
  the result is a tree even when the document's graph has cycles
  (JsonApiReaderTest).
- Each resource object in `included` MUST be built once and shared by the
  identifiers that name it, so the work grows with the size of the document
  (JsonApiReaderTest).
- A link is a URI, or an object with `href` and, as `Link` takes them,
  `type`, `title` and `hreflang` (JsonApiReaderTest).
- A `type` that is no string, an `id` that is neither a string nor absent,
  `attributes` or `relationships` that are no object, an attribute named
  `type`, `id`, `relationships` or `links`, an identifier without a string
  `type` and `id`, a relationship or link name that is no link relation,
  and a value the rules of `Resource` and `Link` refuse MUST be refused with
  HA_4445, a Protocol failure (JsonApiReaderTest).
- `meta`, `lid`, the `jsonapi` object and the members of a link object
  besides those above are ignored, as JSON:API lets a reader ignore what it
  does not understand (JsonApiReaderTest).

## 6. Known limits

- **Empty HAL resources.** `json_encode([])` writes `[]`, not `{}`, so a
  HAL resource with nothing to write is refused (4444) rather than written
  as an array.
- **JSON:API relationships** carry `data` only: no relationship `links` or
  `meta`. Top-level `links` and `meta` come from a collection; a single
  resource carries its links in its resource object.
- **JSON:API link names.** A relation that is no member name (a CURIE or a
  URI) is refused: a links object names a link by its relation. Link objects
  carry no `rel`, `describedby` or `meta`; HAL's `name`, `profile` and
  `deprecation` are left out.
- **@-members.** Member names starting with `@` are refused: JSON:API
  processors ignore @-members, so state named that way would not reach the
  client as an attribute.
- **Empty arrays** in state encode as JSON arrays, as `json_encode()`
  writes them.
- **The Link header** writes `rel`, `type`, `hreflang` and `title`; not
  `anchor`, `media`, `rev` or extension parameters. One relation per link.
- **Pages** are offset pages, by number and size; a cursor page is a set of
  links built with `Link`. A path that starts with `//`, which names a host, is
  refused (4400).
- **Values in a path.** RFC 6570 encodes neither `.` nor an empty value. What
  leaves the path of the template is refused (§3); an empty value further on
  leaves an empty segment, as in `/a//b`.
- **Control characters** in this document are the ASCII ones, U+0000 to U+001F
  and U+007F. U+0080 to U+009F are accepted, and percent-encoded in the `Link`
  header.
- **CURIEs** are the renderer's, written at the top; a resource cannot
  declare its own.
- **HAL-FORMS** forms are written at the root, where HAL-FORMS places
  `_templates`: the forms of embedded resources and of a collection's
  items are not written. A property has no `options` (the values to pick
  from, inline or by link), `cols` or `rows`; the media type is the
  provisional `application/prs.hal-forms+json` of the draft.
- **Reading JSON:API.** Relationship names follow the rules of a link
  relation, as when they are written: a camel-case name such as
  `lineItems`, which JSON:API allows, is refused. An attribute named by
  digits alone is refused too: `json_decode()` turns it into an integer
  key, and a resource names its state with texts. Attribute values keep
  the shape `json_decode()` gives them, so an empty object reads as an
  empty array. Resources in `included` are matched by type and id, not by
  `lid`, one level deep; two of the same type and id are refused, and one that
  no identifier names is not checked further. The size of a document
  has no limit here.
- **Rendering what was read.** The identifiers of a document share an included
  resource, but a renderer visits it at every place that holds it. So the time,
  and in HAL the size of the result, can be far above those of the document. A
  response is built from the application's own data.

## 7. Errors

Codes of block 4400–4499, prefix HA, as CODE-BLOCKS.md of
kariricode/exception registers them; see the table in the README,
[ADR-005](../adr/ADR-005-exceptions-and-the-ha-code-block.md) and
[ADR-006](../adr/ADR-006-one-class-per-failure.md). Each code has its own
final class, built only by its named constructors, one per rule, which take
no text. Every failure is `Configuration`, a mistake of the code that builds
the response, but HA_4425, a query of the request that page links cannot
carry, which is `Validation`, and HA_4445, a JSON:API document that does not
read, which is `Protocol`: a server answers it with 400. A message names the rule and, for a template,
the offset; it never repeats a value it was given: a variable name is
repeated only after the template grammar has accepted it, and what varies is
typed data on the failure (NamedConstructorsTest, ExceptionShapeTest,
CodeBlockRegistryTest).

## 8. Conformance

SpecConformanceTest checks src/ against Specification 4.11.1: one type per
file in its namespace, tiers, `final readonly`, no static state, typed
constants, backed enums only with an outside contract (E-003), patterns
anchored with `\z`, named arguments in calls of three or more, exceptions
built by named constructors on a family base, imports where they belong,
the five comment criteria, ADR and SPEC references, and the pinned supply
chain. The quality record of a revision is
[QD-V4111-COMPLIANCE](../quality/QD-V4111-COMPLIANCE.md). The lanes
`hateoas-hal` and `hateoas-jsonapi` keep the speed of the representations
within 1% of their baseline (§13.4,
[ADR-007](../adr/ADR-007-instruction-lanes.md)).
