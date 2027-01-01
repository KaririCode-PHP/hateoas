# KaririCode Hateoas

[![CI](https://github.com/KaririCode-PHP/hateoas/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/hateoas/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/hateoas)](https://packagist.org/packages/kariricode/hateoas)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%201-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.11.1-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.11.1)

Hypermedia for REST APIs: links, URI templates, pages and forms, written as HAL, HAL-FORMS, JSON:API or a Link header.

A client that builds its own URLs breaks when the API changes them. A
response that carries its links lets the client follow the API instead: the
order points at its invoice, the page at the next one, the search at the
template to fill, and a form says how to change the order. With this library
you add those links to an API you already have, page through collections
without losing the filters, offer the same resource in several formats, or
read the JSON:API documents of a client or of another API.

It works in plain PHP: your handler builds a value, a renderer gives an array
or a header value, and any framework or HTTP library sends it. No service is
needed, and your entities need no annotations.

## Contents

- [Overview](#overview)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Links and URI templates](#links-and-uri-templates)
- [Resources and collections](#resources-and-collections)
- [Pages](#pages)
- [Representations](#representations)
- [Reading JSON:API](#reading-jsonapi)
- [Routes](#routes)
- [Limits](#limits)
- [Architecture](#architecture)
- [Ecosystem](#ecosystem)
- [Errors](#errors)
- [Upgrading from 2.x](#upgrading-from-2x)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

You describe what a response says once, as a `Resource` or a
`ResourceCollection`: its data, its links, the resources it embeds and its
forms. The format is chosen afterwards, by the renderer. A link, a template
or a page out of its rules is refused when you build it, in the handler that
has the mistake.

| You want to … | Use | See |
|---|---|---|
| add links and related resources to a JSON response | a resource and the HAL renderer | [Usage](#usage) |
| page through a list and keep its filter and sort | the page links | [Pages](#pages) |
| tell a client which fields to send to change a resource | forms, written as HAL-FORMS | [HAL-FORMS](#hal-forms) |
| serve or read JSON:API | the JSON:API renderer and reader | [JSON:API](#jsonapi), [Reading JSON:API](#reading-jsonapi) |
| offer navigation without changing the body | the `Link` header | [Link header](#link-header) |
| give a client a search URL to fill | a URI template | [Links and URI templates](#links-and-uri-templates) |
| keep links right when a route changes | links to named routes | [Routes](#routes) |

What stays in your application: which links a user may see, the choice of the
format from the `Accept` header, the queries behind a page, and the response
itself. [kariricode/rest-api](https://github.com/KaririCode-PHP/rest-api)
adds that HTTP layer on top of this package: content negotiation, status
codes, ETags and patches.

| | HAL | HAL-FORMS | JSON:API 1.1 | `Link` header |
|---|---|---|---|---|
| Data of the resource | yes | yes | yes | no |
| Links | yes | yes | one per relation | yes |
| URI templates in links | yes | yes | refused | refused |
| Embedded resources | yes | yes | in `included` | no |
| Forms | left out | of the top resource | left out | no |
| Needs a type and an id | no | no | yes | no |
| Read back into a resource | no | no | yes | no |

## Features

- **Links.** A relation, a target and the attributes of HAL and RFC 8288,
  checked when built; a target with the `javascript:`, `vbscript:` or `data:`
  scheme is refused ([Links and URI templates](#links-and-uri-templates),
  [ADR-002](docs/adr/ADR-002-links-are-checked-when-built.md)).
- **URI templates.** Every operator of RFC 6570, levels 1 to 4, with
  prefixes and explosion; the values are encoded as each operator asks
  ([Links and URI templates](#links-and-uri-templates)).
- **Resources and collections.** Immutable values with data, links, embedded
  resources, forms and an optional type and id
  ([Resources and collections](#resources-and-collections),
  [ADR-001](docs/adr/ADR-001-representations-are-immutable-values.md)).
- **Pages.** `self`, `first`, `prev`, `next` and `last` for pages by number
  and size, with or without a known total, under the parameter names you
  choose ([Pages](#pages)).
- **Four formats.** HAL with CURIEs, HAL-FORMS, JSON:API 1.1 documents and
  the `Link` header, from the same values
  ([Representations](#representations),
  [ADR-003](docs/adr/ADR-003-one-model-three-representations.md)).
- **Forms.** The method, the target, the content type and the fields of a
  change, with the limits a client can check
  ([HAL-FORMS](#hal-forms),
  [ADR-008](docs/adr/ADR-008-forms-and-hal-forms.md)).
- **JSON:API reader.** One resource or a list, with the included resources in
  place, from a request or from another API's response
  ([Reading JSON:API](#reading-jsonapi),
  [ADR-009](docs/adr/ADR-009-reading-json-api-documents.md)).
- **Named routes.** Links from the route table of kariricode/router, an
  optional package ([Routes](#routes),
  [ADR-004](docs/adr/ADR-004-dependencies-and-the-router-adapter.md)).
- **Typed errors.** One exception class and one stable code per kind of
  mistake; what a client caused is apart from what the application did wrong
  ([Errors](#errors)).

## Requirements

- PHP ^8.4 with ext-mbstring
- `kariricode/exception` ^3.0, which Composer installs
- `kariricode/router` ^6.0, optional, for `RouteLinks`

## Installation

```bash
composer require kariricode/hateoas
```

## Usage

An order with its links and its customer, written as HAL. The same
`Resource` renders as JSON:API or feeds a `Link` header
([Representations](#representations)).

```php
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Render\HalRenderer;
use KaririCode\Hateoas\Core\Resource\Resource;

$customer = new Resource(['name' => 'Ana Souza'], [new Link('self', '/customers/3')], type: 'customers', id: '3');
$order = new Resource(
    ['total' => 120.5, 'status' => 'paid'],
    [
        new Link('self', '/orders/7'),
        new Link('invoice', '/orders/7/invoice', type: 'application/pdf'),
        new Link('find', '/orders{?status}', templated: true),
    ],
    ['customer' => $customer],
    type: 'orders',
    id: '7',
);

$document = (new HalRenderer())->render($order);

assert($document['_links']['invoice']['href'] === '/orders/7/invoice');
assert($document['_embedded']['customer']['name'] === 'Ana Souza');
echo json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";
// Content-Type: application/hal+json (HalRenderer::MEDIA_TYPE)
```

It prints this document (`json_encode()` puts each member on its own line):

```json
{
    "total": 120.5,
    "status": "paid",
    "_links": {
        "self": { "href": "/orders/7" },
        "invoice": { "href": "/orders/7/invoice", "type": "application/pdf" },
        "find": { "href": "/orders{?status}", "templated": true }
    },
    "_embedded": {
        "customer": {
            "name": "Ana Souza",
            "_links": { "self": { "href": "/customers/3" } }
        }
    }
}
```

## Links and URI templates

A relation is a registered name in lowercase (`self`, `next`,
`edit-form`) or an extension: a URI (`https://rels.acme.example/refund`)
or, for HAL, a CURIE (`acme:refund`). A target is a URI reference, with no
whitespace, ASCII control character, quote, brace or `<>\^`|`, and never of the
`javascript:`, `vbscript:` or `data:` scheme. `type`, `title`, `hreflang`,
`name`, `profile` and `deprecation` are checked too. A templated link keeps
its template and expands into a plain link with the same attributes:

```php
use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Link\UriTemplate;

$template = new UriTemplate('/orders{?status,page*}{#section}');

echo $template->expand(['status' => 'paid', 'page' => ['number' => 2, 'size' => 20], 'section' => 'items']), "\n";
// /orders?status=paid&number=2&size=20#items
echo $template->expand(['status' => 'em análise']), "\n";
// /orders?status=em%20an%C3%A1lise
echo implode(', ', $template->variables()), "\n";
// status, page, section

$find = new Link('find', '/orders{?status}', templated: true);
echo $find->expand(['status' => 'paid'])->href, "\n";
// /orders?status=paid
```

Values are UTF-8 texts, integers, finite numbers, or lists and maps of
them; `null` is undefined and skipped. Every operator of RFC 6570 is there:
`{x}`, `{+x}`, `{#x}`, `{.x}`, `{/x}`, `{;x}`, `{?x}` and `{&x}`, with
prefixes (`{x:3}`) and explosion (`{x*}`). `{+x}` and `{#x}` keep reserved
characters such as `/`, `?` and `&`, so use them only for values the
application controls.

## Resources and collections

`Resource` takes its state (property names to JSON values: null, booleans,
integers, finite numbers, UTF-8 texts and arrays of them, at most 64
levels deep), a list of `Link`, embedded resources by relation (one
`Resource` or a list), and an optional `type` and `id`, which JSON:API
needs, and its forms by name. `withLink()`, `withEmbedded()` and
`withTemplate()` return a copy; `linksTo('item')` lists the links of one
relation. `ResourceCollection` takes the relation of its items, the items,
the links and state of the list and its forms; `withLinks()` adds links to
a copy.

## Pages

`Page` says where a page stands: its number and size, and its total, or,
when the total is unknown, whether more pages follow. `PageLinks` writes
the links of the page on a path, keeping the query of the request:

```php
use KaririCode\Hateoas\Core\Pagination\Page;
use KaririCode\Hateoas\Core\Pagination\PageLinks;

$links = (new PageLinks())->links('/orders', ['filter' => ['status' => 'paid']], new Page(number: 2, size: 20, total: 45));

foreach ($links as $link) {
    echo $link->rel, ' ', rawurldecode($link->href), "\n";
}
// self /orders?filter[status]=paid&page[number]=2&page[size]=20
// first /orders?filter[status]=paid&page[number]=1&page[size]=20
// prev /orders?filter[status]=paid&page[number]=1&page[size]=20
// next /orders?filter[status]=paid&page[number]=3&page[size]=20
// last /orders?filter[status]=paid&page[number]=3&page[size]=20
```

The parameters default to `page[number]` and `page[size]`, as the
JSON:API pagination examples and kariricode/query-filter use; `new
PageLinks('page', 'per_page')` names others. `prev` is left out on the
first page, `next` on the last, and `last` when the total is unknown; a
page past the end points `prev` at the last page.

## Representations

### HAL

`HalRenderer` writes the state as properties, the links in `_links` by
relation (one link as an object, several as an array) and the embedded
resources in `_embedded`. Its CURIEs go in `curies` at the top:

```php
use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Render\Curie;
use KaririCode\Hateoas\Core\Render\HalRenderer;
use KaririCode\Hateoas\Core\Resource\Resource;

$renderer = new HalRenderer([new Curie('acme', 'https://docs.acme.example/rels/{rel}')]);
$order = new Resource(['total' => 120.5], [new Link('self', '/orders/7'), new Link('acme:refund', '/orders/7/refund')]);

echo json_encode($renderer->render($order), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";
// {"total":120.5,"_links":{"self":{"href":"/orders/7"},"acme:refund":{"href":"/orders/7/refund"},"curies":[{"name":"acme","href":"https://docs.acme.example/rels/{rel}","templated":true}]}}
```

### HAL-FORMS

A link tells a client where it can go; a form tells it how to change the
resource. `Template` holds the method, the target, the content type, a
title and the `Property` list a client fills in; `withTemplate()` adds one
to a resource by name; `HalFormsRenderer` writes the HAL document with the
forms in `_templates`:

```php
use KaririCode\Hateoas\Core\Form\Property;
use KaririCode\Hateoas\Core\Form\Template;
use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Render\HalFormsRenderer;
use KaririCode\Hateoas\Core\Resource\Resource;

$order = (new Resource(['status' => 'open', 'total' => 120.5], [new Link('self', '/orders/7')]))
    ->withTemplate('default', new Template('PATCH', [
        new Property('status', prompt: 'Status', required: true, regex: '^(open|paid|cancelled)$'),
        new Property('note', prompt: 'Note', maxLength: 500),
    ], contentType: 'application/merge-patch+json', title: 'Change the order'))
    ->withTemplate('cancel', new Template('DELETE', title: 'Cancel the order'));

$renderer = new HalFormsRenderer();
echo json_encode($renderer->render($order), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";
echo $renderer->mediaType($order), "\n";
// application/prs.hal-forms+json
```

```json
{
    "status": "open",
    "total": 120.5,
    "_links": { "self": { "href": "/orders/7" } },
    "_templates": {
        "default": {
            "title": "Change the order",
            "method": "PATCH",
            "contentType": "application/merge-patch+json",
            "properties": [
                { "name": "status", "prompt": "Status", "required": true, "regex": "^(open|paid|cancelled)$" },
                { "name": "note", "prompt": "Note", "maxLength": 500 }
            ]
        },
        "cancel": { "title": "Cancel the order", "method": "DELETE", "properties": [] }
    }
}
```

A client takes the form named `default` when it takes one, the self link
when a form has no `target`, and `application/json` when it has no
`contentType`. HAL-FORMS places `_templates` at the root, so the forms of
embedded resources are not written, and requires it: a resource without
forms is written as HAL, and `mediaType()` gives `application/hal+json`
for it, the `Content-Type` to send.

### JSON:API

`JsonApiRenderer` writes a JSON:API 1.1 document: each resource as a
resource object (`type`, `id`, `attributes`, `relationships`, `links`), each
embedded resource as a relationship and, once per type and id, in
`included`; a collection's links become the document's `links` and its
state its `meta`.

```php
use KaririCode\Hateoas\Core\Pagination\Page;
use KaririCode\Hateoas\Core\Pagination\PageLinks;
use KaririCode\Hateoas\Core\Render\JsonApiRenderer;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Core\Resource\ResourceCollection;

$ana = new Resource(['name' => 'Ana Souza'], type: 'customers', id: '3');
$orders = new ResourceCollection(
    'orders',
    [
        new Resource(['total' => 120.5], embedded: ['customer' => $ana], type: 'orders', id: '7'),
        new Resource(['total' => 15.9], embedded: ['customer' => $ana], type: 'orders', id: '8'),
    ],
    (new PageLinks())->links('/orders', [], new Page(number: 1, size: 2, total: 3)),
    ['total' => 3],
);

$document = (new JsonApiRenderer())->render($orders);
echo json_encode($document['included'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";
// [{"type":"customers","id":"3","attributes":{"name":"Ana Souza"}}]
echo json_encode($document['meta'], JSON_THROW_ON_ERROR), "\n";
// {"total":3}
// Content-Type: application/vnd.api+json (JsonApiRenderer::MEDIA_TYPE)
```

Every resource needs a type and an id; member names follow the rules of
JSON:API, inside attribute values too; a links object takes one link per
relation and no template.

### Link header

`LinkHeader` writes the value of an HTTP `Link` header, with each
parameter quoted, a target beyond ASCII percent-encoded and a title beyond
ASCII as `title*` (RFC 8187):

```php
use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Render\LinkHeader;

echo 'Link: ', (new LinkHeader())->render([
    new Link('next', '/orders?page=3'),
    new Link('help', '/ajuda', title: 'Ajuda — pedidos'),
]), "\n";
// Link: </orders?page=3>; rel="next", </ajuda>; rel="help"; title*=UTF-8''Ajuda%20%E2%80%94%20pedidos
```

## Reading JSON:API

`JsonApiReader` reads a JSON:API document, as `json_decode()` gives it with
associative arrays, into the `Resource` the renderers write: a server reads
the content of a request with it, a client the response of a JSON:API API.
`resource()` reads primary data that is one resource object, `resources()`
an array of them. The attributes become the state, the links `Link`, and
each relationship the resources it identifies, those of `included` with
their attributes and links:

```php
use KaririCode\Hateoas\Core\Read\JsonApiReader;
use KaririCode\Hateoas\Core\Resource\Resource;

$content = <<<'JSON'
    {
        "data": {
            "type": "orders",
            "id": "7",
            "attributes": {"total": 120.5, "status": "paid"},
            "relationships": {"customer": {"data": {"type": "customers", "id": "3"}}},
            "links": {"self": "/orders/7"}
        },
        "included": [{"type": "customers", "id": "3", "attributes": {"name": "Ana Souza"}}]
    }
    JSON;

$order = (new JsonApiReader())->resource(json_decode($content, true, 64, JSON_THROW_ON_ERROR));
echo $order->state['status'], "\n";                  // paid
$customer = $order->embedded['customer'];
echo $customer instanceof Resource ? $customer->state['name'] : '', "\n";   // Ana Souza
echo $order->linksTo('self')[0]->href, "\n";        // /orders/7
```

A document out of the rules (no resource object, an attribute named `id`,
linkage that is no resource identifier, a link that cannot be a `Link`) is
refused with HA_4445, a `Protocol` failure that kariricode/http's
ProblemDetails answers with 400. `meta`, `lid` and the `jsonapi` object are
ignored, as JSON:API lets a reader ignore what it does not understand.

## Routes

`RouteLinks` asks kariricode/router for the URL of a named route, so a
link follows the route table instead of a copy of it:

```php
use KaririCode\Hateoas\Integration\RouteLinks;
use KaririCode\Router\Core\Generator\RouteUrlGenerator;
use KaririCode\Router\Core\RouteRegistry;

$router = new RouteRegistry();
$router->get('/orders', 'OrderIndex', 'orders.index');
$router->get('/orders/{id:int}', 'OrderShow', 'orders.show');

$links = new RouteLinks(new RouteUrlGenerator($router));

echo $links->link('self', 'orders.show', ['id' => 7])->href, "\n";
// /orders/7
echo $links->link('collection', 'orders.index', query: ['status' => 'paid'])->href, "\n";
// /orders?status=paid
```

An unknown route or a parameter that breaks its type comes back as the
router's own exception.

## Limits

- The renderers return arrays for `json_encode()`. HAL writes a resource as
  an object, and an empty PHP array encodes as `[]`, so a HAL resource with
  no property, link or embedded resource is refused (HA_4444).
- Forms are written by `HalFormsRenderer` only: the other renderers leave them
  out without an error.
- JSON:API: relationships carry their data only (no relationship links or
  meta), a link relation must also be a member name (a CURIE or a URI is
  refused), and HAL's `name`, `profile` and `deprecation` are left out.
  An `@`-member in the state is refused (HA_4442). JSON:API error
  documents are not written or read.
- An `id` or `type` in the state must hold the identity of the resource
  when it is rendered as JSON:API; it is set aside from the attributes.
- A `Link` header carries `rel`, `type`, `hreflang` and `title`; `anchor`,
  `media` and the other parameters of RFC 8288 are not written, and HAL's
  `name`, `profile` and `deprecation` are left out.
- The package checks the form of a target, not where it leads: an absolute
  link to another host is allowed. A link to an action tells the client that
  the action exists, so the handler decides which links to add
  ([SECURITY.md](SECURITY.md)).
- A value that leads out of the path of its template or named route is refused
  (HA_4400): a segment `.` or `..`, which a client resolves, and a `//` at the
  start, which names a host. An empty value further on leaves an empty segment,
  as in `/a//b`. Give `PageLinks` the path of your route, not the path of the
  request; one that starts with `//` is refused
  ([ADR-002](docs/adr/ADR-002-links-are-checked-when-built.md)).
- `PageLinks` writes offset pages (number and size); cursor pages are
  links you build with `Link`.
- HAL-FORMS: only the forms of the top resource or collection are written,
  at the root where HAL-FORMS places them; a property has no `options`
  (the values to pick from), `cols` or `rows`.
- Reading JSON:API: a relationship name must also be a link relation, as
  when it is written (a camel-case name such as `lineItems` is refused), and
  an attribute named by digits alone is refused, since `json_decode()` turns
  it into an integer key. Included resources are matched by type and id,
  one level deep; two of the same type and id are refused, and one that no
  relationship names is not checked further. An empty object reads as an
  empty array. The reader sets no limit to the size of a document: limit the
  content before `json_decode()`
  ([ADR-009](docs/adr/ADR-009-reading-json-api-documents.md)).
- Do not send back a resource that was read from a client's document. Rendering
  it can take far more time than reading it, and as HAL it can be far larger than
  the document. Build the response from your own data.

[SPEC-001 §6](docs/spec/SPEC-001-hateoas.md#6-known-limits) lists them with
their reasons.

## Architecture

| Path | Files | Role |
|---|---|---|
| `src/Core/Link` | 2 | `Link`, `UriTemplate` |
| `src/Core/Link/Template` | 4 | the parts of a URI template: `Expression`, `VarSpec`, `Operator`, `Encoder` (`@internal`) |
| `src/Core/Resource` | 3 | `Resource`, `ResourceCollection`, and the `Rules` they share (`@internal`) |
| `src/Core/Form` | 2 | `Template`, `Property` |
| `src/Core/Pagination` | 2 | `Page`, `PageLinks` |
| `src/Core/Render` | 5 | `HalRenderer` with `Curie`, `HalFormsRenderer`, `JsonApiRenderer`, `LinkHeader` |
| `src/Core/Read` | 1 | `JsonApiReader` |
| `src/Exception` | 24 | `HateoasCode`, `HateoasException`, three interfaces of blocks and 19 final exceptions, one per code |
| `src/Enum` | 1 | `JsonApiObject`, the object of a JSON:API member name |
| `src/Integration` | 1 | `RouteLinks`, the adapter to kariricode/router |
| `tests` | 21 | Unit (the uritemplate-test suite among its fixtures), Conformance |

Details: [docs/README.md](docs/README.md). Quality gates and measured
results: [QD-V4111](docs/quality/QD-V4111-COMPLIANCE.md). Working on the
package: [CONTRIBUTING.md](CONTRIBUTING.md). Security policy:
[SECURITY.md](SECURITY.md).

## Ecosystem

```text
handler ─▶ Resource / ResourceCollection ─┬─ HalRenderer      ─▶ application/hal+json
             ▲          ▲         ▲       ├─ HalFormsRenderer ─▶ application/prs.hal-forms+json
             │          │         │       ├─ JsonApiRenderer  ─▶ application/vnd.api+json
   Link ─────┘    PageLinks(Page) │       └─ LinkHeader       ─▶ Link: header value
     ▲                  Template(Property)
     └── RouteLinks ─▶ kariricode/router UrlGenerator
application/vnd.api+json ─▶ JsonApiReader ─▶ Resource
kariricode/exception ^3.0   family bases · HA 4400–4499
```

The package builds on kariricode/exception and links to kariricode/router
without requiring it. A handler builds the representation; the HTTP layer,
such as kariricode/http, encodes it and sets `Content-Type` and `Link`;
kariricode/query-filter reads the `filter`, `sort` and `page` the page
links carry forward.

## Errors

Codes come from block 4400–4499, which CODE-BLOCKS.md of
`kariricode/exception` registers for kariricode/hateoas under the prefix
HA. `$e->errorCode` is the `HateoasCode` case and `getCode()` its integer;
messages start with `[HA_44xx]`, name the rule, and never repeat a value
they were given (Specification E-047): what varies is typed data on the
failure, such as `$offset`, `$variable`, `$member` or `$setting`. Each code
has its own final class, built only by its named constructors, one per rule;
`InvalidLinkException`, `InvalidResourceException` and
`RepresentationException` are the interfaces of their blocks, and every
exception implements `HateoasException`
([ADR-006](docs/adr/ADR-006-one-class-per-failure.md)). All but two are
mistakes of the code that builds the response, `Configuration` failures an
API answers with 500. Two come from the client: a query of the request
that page links cannot carry, a `Validation` failure answered with 422, and
a JSON:API document that does not read, a `Protocol` failure a server
answers with 400.

| Code | Class | Interface | Family | Named constructors |
|---|---|---|---|---|
| HA_4400 | `InvalidHrefException` | `InvalidLinkException` | Configuration | `activeScheme()`, `emptyTemplate()`, `notAUriReference()`, `notAPagePath()` |
| HA_4401 | `InvalidRelationException` | `InvalidLinkException` | Configuration | `notARelation()` |
| HA_4402 | `InvalidAttributeException` | `InvalidLinkException` | Configuration | `notAMediaType()`, `notATitle()`, `notALanguageTag()`, `notAName()`, `profileNotAbsolute()`, `deprecationNotAbsolute()` |
| HA_4403 | `InvalidTemplateException` | `InvalidLinkException` | Configuration | `notUtf8()`, `unclosedExpression()`, `braceInExpression()`, `invalidLiteral()`, `invalidVariable()`, `reservedOperator()`, `emptyExpression()` |
| HA_4404 | `InvalidTemplateValueException` | `InvalidLinkException` | Configuration | `prefixOnComposite()`, `notExpandable()` |
| HA_4420 | `InvalidStateException` | `InvalidResourceException` | Configuration | `invalidPropertyName()`, `nestedTooDeep()`, `memberNameNotUtf8()`, `notAJsonValue()` |
| HA_4421 | `InvalidEmbeddedException` | `InvalidResourceException` | Configuration | `notRelationsToResources()`, `itemsNotResources()` |
| HA_4422 | `InvalidIdentityException` | `InvalidResourceException` | Configuration | `invalidType()`, `invalidId()`, `idWithoutType()` |
| HA_4423 | `InvalidPageException` | `InvalidResourceException` | Configuration | `numberBelowOne()`, `sizeBelowOne()`, `totalBelowZero()`, `extentAmbiguous()` |
| HA_4424 | `InvalidLinksException` | `InvalidResourceException` | Configuration | `notALinkList()` |
| HA_4425 | `InvalidPageQueryException` | `InvalidResourceException` | Validation | `nestedTooDeep()`, `notAQueryValue()` |
| HA_4426 | `InvalidFormException` | `InvalidResourceException` | Configuration | `methodNotAToken()`, `propertiesNotProperties()`, `propertyNameOutOfRules()`, `propertyTextOutOfRules()`, `rangeOutOfOrder()`, `templatesNotTemplates()` |
| HA_4440 | `UnrenderableLinkException` | `RepresentationException` | Configuration | `templateInLinkHeader()`, `templateInJsonApi()`, `relationRepeatedInJsonApi()`, `curiesRelationInHal()` |
| HA_4441 | `MissingIdentityException` | `RepresentationException` | Configuration | `inJsonApi()` |
| HA_4442 | `InvalidMemberNameException` | `RepresentationException` | Configuration | `notAMemberName()`, `relationNotAMemberName()`, `sharedNamespace()`, `identityAttribute()`, `reservedByHal()`, `reservedByHalForms()` |
| HA_4443 | `ConflictingResourceException` | `RepresentationException` | Configuration | `sameTypeAndId()` |
| HA_4444 | `UnrenderableResourceException` | `RepresentationException` | Configuration | `emptyInHal()` |
| HA_4445 | `MalformedDocumentException` | — | Protocol | `noResourceObject()`, `noResourceObjects()`, `resourceObjectOutOfRules()`, `linkageOutOfRules()`, `linkOutOfRules()` |
| HA_4470 | `HypermediaConfigurationException` | — | Configuration | `notAParameterName()`, `pageParametersOverlap()`, `curiesNotAList()`, `notACurie()`, `curieNamedTwice()`, `curieName()`, `curieTemplate()`, `curieWithoutRel()` |

```php
use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Render\LinkHeader;
use KaririCode\Hateoas\Exception\HateoasCode;
use KaririCode\Hateoas\Exception\RepresentationException;

try {
    (new LinkHeader())->render([new Link('find', '/orders{?status}', templated: true)]);
} catch (RepresentationException $e) {
    var_dump($e->errorCode === HateoasCode::UnrenderableLink);   // bool(true)
    echo $e->getMessage(), "\n";   // [HA_4440] A Link header takes no URI template.
}
```

## Upgrading from 3.x

4.0.0 (unreleased) refuses four things that 3.x accepted:

- an expansion, or a parameter of a named route, that leads out of its path: a
  segment `.` or `..`, or a `//` at the start (HA_4400). Code that built such a
  link on purpose writes the segment in the template;
- a path of `PageLinks` that starts with `//` (HA_4400);
- a CURIE of the scheme `javascript`, `vbscript` or `data` (HA_4470);
- a JSON:API document with two included objects of one type and id, or with an
  attribute and a relationship of one name (HA_4445).

## Upgrading from 2.x

3.0.0 gives each failure its own final class (ADR-006). The codes keep
their values; HA_4425 is new.

| 2.x | 3.0 |
|---|---|
| `InvalidLinkException::invalidHref($rule)` | `InvalidHrefException::activeScheme()`, `emptyTemplate()`, `notAUriReference()`, `notAPagePath()` |
| `InvalidLinkException::invalidRelation($rule)` | `InvalidRelationException::notARelation()` |
| `InvalidLinkException::invalidAttribute($attribute, $rule)` | `InvalidAttributeException::notAMediaType()`, `notATitle()`, `notALanguageTag()`, `notAName()`, `profileNotAbsolute()`, `deprecationNotAbsolute()` |
| `InvalidLinkException::invalidTemplate($offset, $rule)` | the seven rules of `InvalidTemplateException`, such as `unclosedExpression($offset)` |
| `InvalidLinkException::invalidTemplateValue($variable, $rule)` | `InvalidTemplateValueException::prefixOnComposite($variable)`, `notExpandable($variable)` |
| `InvalidResourceException::invalidState($rule)` | `InvalidStateException::invalidPropertyName()`, `nestedTooDeep()`, `memberNameNotUtf8()`, `notAJsonValue()` |
| `InvalidResourceException::invalidEmbedded($rule)` | `InvalidEmbeddedException::notRelationsToResources()`, `itemsNotResources()` |
| `InvalidResourceException::invalidIdentity($rule)` | `InvalidIdentityException::invalidType()`, `invalidId()`, `idWithoutType()` |
| `InvalidResourceException::invalidPage($rule)` | `InvalidPageException::numberBelowOne($number)`, `sizeBelowOne($size)`, `totalBelowZero($total)`, `extentAmbiguous()`; a query: `InvalidPageQueryException::nestedTooDeep()`, `notAQueryValue()` (HA_4425) |
| `InvalidResourceException::invalidLinks($rule)` | `InvalidLinksException::notALinkList()` |
| `RepresentationException::unrenderableLink($format, $rule)` | `UnrenderableLinkException::templateInLinkHeader()`, `templateInJsonApi()`, `relationRepeatedInJsonApi($relation)`, `curiesRelationInHal()` |
| `RepresentationException::missingIdentity($format)` | `MissingIdentityException::inJsonApi()` |
| `RepresentationException::invalidMemberName($where, $rule)` | `InvalidMemberNameException::notAMemberName(JsonApiObject $object, $member)`, `relationNotAMemberName()`, `sharedNamespace($member)`, `identityAttribute($member)`, `reservedByHal($member)` |
| `RepresentationException::conflictingResource()` | `ConflictingResourceException::sameTypeAndId()` |
| `RepresentationException::unrenderableResource($format, $rule)` | `UnrenderableResourceException::emptyInHal()` |
| `HypermediaConfigurationException::invalidSetting($setting, $rule, $previous)` | its eight rules, such as `curieTemplate($previous)` and `notAParameterName($setting)` |

- `InvalidLinkException`, `InvalidResourceException` and
  `RepresentationException` are interfaces now: a `catch` of them keeps
  working.
- The families move: every code is `Configuration`, which kariricode/http's
  ProblemDetails answers with 500 instead of 422, but HA_4425, a query of the
  request nested deeper than 8 levels or holding something else than texts,
  numbers, booleans and null, which stays `Validation`. A query that 2.x
  refused with HA_4423 is refused with HA_4425.

## Conformance

This revision declares KaririCode Specification 4.11.1, ARFA 1.3 level 1 and ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`). Its quality record is [QD-V4111-COMPLIANCE](docs/quality/QD-V4111-COMPLIANCE.md).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.11.1 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 1 |
| Error codes | HA 4400–4499 |

The formats it writes, and the editions it follows: RFC 8288 (Web
Linking), RFC 6570 (URI Template), RFC 8187 (header parameter encoding),
draft-kelly-json-hal-11 (HAL), the HAL-FORMS working draft and JSON:API 1.1,
which it also reads
([SPEC-001 §1](docs/spec/SPEC-001-hateoas.md#1-scope)). The ASVS 5.0
requirements the package touches, with the tests behind them:
[SECURITY.md](SECURITY.md#asvs-50-requirement-map).

## Compatibility

The 40 `@api` types are covered: within 3.x, a release does not remove or
rename a type, a public method, a public property, a constant or an enum
case, and does not change a signature in a way that breaks a caller
(KaririCode Specification 4.11.1 §32.3). The promise also covers the codes of
`HateoasCode`, the expansion of every URI template and the shape of each
representation. Message texts are not part of it; `Core\Link\Template\Encoder`,
`Expression`, `Operator`, `VarSpec` and `Core\Resource\Rules` are `@internal`.

## Development

The tools come from [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit)
(`kcode`): `devkit.php` pins them, `devkit.lock` locks what they install,
and they run the configs committed at the root; `require-dev` holds only
kariricode/router, which `RouteLinks` is tested against. Install once the
`kcode` release that `.github/workflows/ci.yml` pins by version and SHA-256,
then:

```bash
composer install    # the runtime and the router, from composer.lock
kcode init          # the toolchain pinned in devkit.php, into .kcode/
composer check      # every gate CI runs, in order
composer security   # validate, audit of both locks, secret scan, fail-closed tests
composer sbom       # CycloneDX 1.5 to sbom.cdx.json
```

| Composer script | Runs | Checks |
|---|---|---|
| `cs-check`, `cs-fix` | `kcode cs:fix --check`, `kcode cs:fix` | PER Coding Style 3.0 |
| `phpstan` | `kcode run phpstan analyse` | PHPStan at level max, no baseline |
| `psalm` | `kcode run psalm` | Psalm at error level 1, no baseline |
| `complexity` | `kcode complexity` | the budgets of Spec §13 |
| `perf-audit` | `kcode perf:audit` | the loops of Spec §13.3 |
| `perf-cachegrind` | `kcode perf:cachegrind` | the instruction lanes `hateoas-hal` and `hateoas-jsonapi` within 1% of their baseline (Spec §13.4, [ADR-007](docs/adr/ADR-007-instruction-lanes.md); needs Valgrind) |
| `test`, `test-unit`, `test-conformance` | `kcode test` | every suite, or one |
| `mutation` | `kcode run infection` | MSI and covered MSI of at least 80%, over the unit suite |
| `check` | the scripts above, in CI order | every gate |
| `security` | `composer validate`, `composer audit` of both locks, `kcode secret:scan`, `kcode test --group=fail-closed` | the manifest, advisories, secrets and the refusals |
| `sbom` | `kcode sbom` | a CycloneDX 1.5 SBOM |
| `assure` | `kcode assure` | the gates of `check` and the dependency audit, as one decision |

`kcode spec:check` checks `composer.json` and the root configs against the
Specification, `kcode docs:examples:run` runs the PHP examples of this
README, and `kcode docs:verify`, `docs:lint` and `docs:references` check the
documentation, its links and their anchors.

## Documentation

- [SPEC-001: kariricode/hateoas 3.2.1](docs/spec/SPEC-001-hateoas.md)
- [Architecture decision records](docs/adr) (9)
- [QD-V4111-COMPLIANCE: kariricode/hateoas 3.2.1](docs/quality/QD-V4111-COMPLIANCE.md)
- [QD-V4110-COMPLIANCE: kariricode/hateoas 3.2.0](docs/quality/QD-V4110-COMPLIANCE.md)
- [QD-V480-COMPLIANCE: kariricode/hateoas](docs/quality/QD-V480-COMPLIANCE.md)
- [QD-V460-COMPLIANCE: kariricode/hateoas](docs/quality/QD-V460-COMPLIANCE.md)
- [KaririCode\Hateoas — Documentation](docs/README.md)

## Security

A link often carries values that came from a request: a search term, a
filter, an identifier. Page links, and every template operator but `{+x}` and
`{#x}`, encode the reserved characters of a value, so a text cannot add a path
segment, a parameter or a fragment. Those two operators keep such characters,
as RFC 6570 defines them: give them no value from a request. `.`, `..` and an
empty value stay as they are ([Limits](#limits)). Links with a
target of the `javascript:`, `vbscript:` and `data:` schemes are refused, and
the `Link` header quotes and encodes what it writes, so no value can change
the structure of the header (ASVS 5.0 V1.2.1, V1.2.2). The renderers build arrays for `json_encode()`, never
JSON text by hand (V1.2.3). See [SECURITY.md](SECURITY.md) for the threat
model.

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/hateoas/issues); pull
requests must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
