<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Core\Read;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Link\Template\Encoder;
use KaririCode\Hateoas\Core\Link\Template\Expression;
use KaririCode\Hateoas\Core\Link\Template\Operator;
use KaririCode\Hateoas\Core\Link\Template\VarSpec;
use KaririCode\Hateoas\Core\Link\UriTemplate;
use KaririCode\Hateoas\Core\Read\JsonApiReader;
use KaririCode\Hateoas\Core\Render\JsonApiRenderer;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Core\Resource\ResourceCollection;
use KaririCode\Hateoas\Core\Resource\Rules;
use KaririCode\Hateoas\Exception\InvalidEmbeddedException;
use KaririCode\Hateoas\Exception\InvalidHrefException;
use KaririCode\Hateoas\Exception\InvalidIdentityException;
use KaririCode\Hateoas\Exception\InvalidStateException;
use KaririCode\Hateoas\Exception\MalformedDocumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(JsonApiReader::class)]
#[CoversClass(MalformedDocumentException::class)]
#[UsesClass(JsonApiRenderer::class)]
#[UsesClass(Link::class)]
#[UsesClass(Resource::class)]
#[UsesClass(ResourceCollection::class)]
#[UsesClass(Rules::class)]
#[UsesClass(UriTemplate::class)]
#[UsesClass(Expression::class)]
#[UsesClass(Operator::class)]
#[UsesClass(VarSpec::class)]
#[UsesClass(Encoder::class)]
#[UsesClass(InvalidStateException::class)]
#[UsesClass(InvalidIdentityException::class)]
#[UsesClass(InvalidEmbeddedException::class)]
#[UsesClass(InvalidHrefException::class)]
final class JsonApiReaderTest extends TestCase
{
    /** @return array<array-key, mixed> */
    private static function json(string $document): array
    {
        $decoded = json_decode($document, true, 64, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    #[Test]
    public function aRequestDocumentReadsAsAResource(): void
    {
        $order = (new JsonApiReader())->resource(self::json('{
            "data": {
                "type": "orders",
                "attributes": {"total": 120.5, "lines": [{"sku": "A-1"}]},
                "relationships": {
                    "customer": {"data": {"type": "people", "id": "9"}},
                    "tags": {"data": [{"type": "tags", "id": "1"}, {"type": "tags", "id": "2"}]},
                    "coupon": {"data": null},
                    "invoice": {"links": {"related": "/orders/7/invoice"}}
                }
            }
        }'));

        self::assertSame('orders', $order->type);
        self::assertNull($order->id);
        self::assertSame(['total' => 120.5, 'lines' => [['sku' => 'A-1']]], $order->state);
        self::assertSame(['customer', 'tags'], array_keys($order->embedded));
        $customer = $order->embedded['customer'];
        self::assertInstanceOf(Resource::class, $customer);
        self::assertSame(['people', '9', []], [$customer->type, $customer->id, $customer->state]);
        self::assertIsArray($order->embedded['tags']);
        self::assertSame(['1', '2'], array_map(static fn(Resource $tag): ?string => $tag->id, $order->embedded['tags']));
    }

    #[Test]
    public function aDocumentTheRendererWroteReadsBack(): void
    {
        $customer = new Resource(['name' => 'Ana'], [new Link('self', '/people/9')], type: 'people', id: '9');
        $order = new Resource(['total' => 10.0], [new Link('self', '/orders/7')], ['customer' => $customer], type: 'orders', id: '7');
        $document = json_decode((string) json_encode((new JsonApiRenderer())->render($order), JSON_PRESERVE_ZERO_FRACTION), true);
        self::assertIsArray($document);

        $read = (new JsonApiReader())->resource($document);

        self::assertSame(['orders', '7', ['total' => 10.0]], [$read->type, $read->id, $read->state]);
        self::assertSame([['self', '/orders/7']], array_map(static fn(Link $link): array => [$link->rel, $link->href], $read->links));
        $included = $read->embedded['customer'];
        self::assertInstanceOf(Resource::class, $included);
        self::assertSame(['people', '9', ['name' => 'Ana'], '/people/9'], [$included->type, $included->id, $included->state, $included->links[0]->href]);
    }

    #[Test]
    public function includedResourcesKeepTheirOwnRelationshipsAsIdentifiers(): void
    {
        $order = (new JsonApiReader())->resource(self::json('{
            "data": {"type": "orders", "id": "7", "relationships": {"customer": {"data": {"type": "people", "id": "9"}}}},
            "included": [
                {"type": "people", "id": "9", "attributes": {"name": "Ana"}, "relationships": {"orders": {"data": [{"type": "orders", "id": "7"}, {"type": "orders", "id": "8"}]}}},
                {"type": "orders", "id": "8", "attributes": {"total": 5}}
            ]
        }'));
        $customer = $order->embedded['customer'];
        self::assertInstanceOf(Resource::class, $customer);
        self::assertSame(['name' => 'Ana'], $customer->state);
        self::assertIsArray($customer->embedded['orders']);
        self::assertSame([[], '7'], [$customer->embedded['orders'][0]->state, $customer->embedded['orders'][0]->id], 'the cycle stops at an identifier');
        self::assertSame([[], '8'], [$customer->embedded['orders'][1]->state, $customer->embedded['orders'][1]->id], 'an included resource is resolved one level deep');
    }

    #[Test]
    public function theItemsOfACollectionResolveTheIncludedResources(): void
    {
        $orders = (new JsonApiReader())->resources(self::json('{
            "data": [
                {"type": "orders", "id": "1", "relationships": {"customer": {"data": {"type": "people", "id": "9"}}}},
                {"type": "orders", "id": "2", "relationships": {"customer": {"data": {"type": "people", "id": "10"}}}}
            ],
            "included": [
                {"type": "people", "id": "9", "attributes": {"name": "Ana"}},
                {"type": "people", "id": "10", "attributes": {"name": "Bia"}}
            ]
        }'));
        $names = array_map(static fn(Resource $order): mixed => $order->embedded['customer'] instanceof Resource ? ($order->embedded['customer']->state['name'] ?? null) : null, $orders);

        self::assertSame(['Ana', 'Bia'], $names);
    }

    #[Test]
    #[Group('fail-closed')]
    public function anIncludedResourceIsBuiltOnceHoweverManyIdentifiersNameIt(): void
    {
        $orders = (new JsonApiReader())->resources(self::json('{
            "data": [
                {"type": "orders", "id": "1", "relationships": {"customer": {"data": {"type": "people", "id": "9"}}}},
                {"type": "orders", "id": "2", "relationships": {"payers": {"data": [{"type": "people", "id": "9"}, {"type": "people", "id": "9"}]}}}
            ],
            "included": [{"type": "people", "id": "9", "attributes": {"name": "Ana"}}]
        }'));
        $customer = $orders[0]->embedded['customer'];

        self::assertInstanceOf(Resource::class, $customer);
        self::assertSame(['name' => 'Ana'], $customer->state);
        self::assertSame([$customer, $customer], $orders[1]->embedded['payers']);
    }

    #[Test]
    public function aCollectionReadsAsResourcesInOrder(): void
    {
        $resources = (new JsonApiReader())->resources(self::json('{
            "data": [
                {"type": "orders", "id": "1", "attributes": {"total": 1}},
                {"type": "orders", "id": "2", "links": {"self": {"href": "/orders/2", "title": "Order 2", "type": "application/vnd.api+json", "hreflang": "pt-BR"}, "related": null, "describedby": "/schemas/order"}}
            ],
            "meta": {"total": 2},
            "jsonapi": {"version": "1.1"}
        }'));

        self::assertSame(['1', '2'], array_map(static fn(Resource $order): ?string => $order->id, $resources));
        $link = $resources[1]->links[0];
        self::assertSame(['self', '/orders/2', 'Order 2', 'application/vnd.api+json', 'pt-BR'], [$link->rel, $link->href, $link->title, $link->type, $link->hreflang]);
        self::assertSame(['self', 'describedby'], array_map(static fn(Link $link): string => $link->rel, $resources[1]->links), 'a null link does not exist');
        self::assertSame([], (new JsonApiReader())->resources(['data' => []]));
    }

    /** @return iterable<string, array{string, MalformedDocumentException}> */
    public static function malformedResource(): iterable
    {
        yield 'no data' => ['{"meta": {}}', MalformedDocumentException::noResourceObject()];
        yield 'data null' => ['{"data": null}', MalformedDocumentException::noResourceObject()];
        yield 'data an array' => ['{"data": [{"type": "orders"}]}', MalformedDocumentException::noResourceObject()];
        yield 'data an empty object' => ['{"data": {}}', MalformedDocumentException::noResourceObject()];
        yield 'no type' => ['{"data": {"attributes": {"a": 1}}}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'a type that is no string' => ['{"data": {"type": 7}}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'an id that is no string' => ['{"data": {"type": "orders", "id": 7}}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'a type out of the rules' => ['{"data": {"type": "two words"}}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'attributes as a list' => ['{"data": {"type": "orders", "attributes": [1]}}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'attributes that are no object' => ['{"data": {"type": "orders", "attributes": "x"}}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'an attribute named id' => ['{"data": {"type": "orders", "attributes": {"id": "7"}}}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'an attribute named links' => ['{"data": {"type": "orders", "attributes": {"links": {}}}}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'an attribute named by digits, an integer key once decoded' => ['{"data": {"type": "orders", "attributes": {"total": 1, "5": 1}}}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'an attribute with an empty name' => ['{"data": {"type": "orders", "attributes": {"": 1}}}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'relationships as a list' => ['{"data": {"type": "orders", "relationships": [1]}}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'relationships that are no object' => ['{"data": {"type": "orders", "relationships": 1}}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'two included objects of one type and id' => ['{"data":{"type":"orders","id":"1"},"included":[{"type":"people","id":"9"},{"type":"people","id":"9","attributes":{"name":"Ana"}}]}', MalformedDocumentException::includedTwice()];
        yield 'an attribute and a relationship of one name' => ['{"data":{"type":"orders","id":"1","attributes":{"author":"Ana"},"relationships":{"author":{"data":{"type":"people","id":"9"}}}}}', MalformedDocumentException::fieldNamedTwice()];
        yield 'an attribute and an empty relationship of one name' => ['{"data":{"type":"orders","id":"1","attributes":{"author":null},"relationships":{"author":{"data":null}}}}', MalformedDocumentException::fieldNamedTwice()];
        yield 'a relationship that is no object' => ['{"data": {"type": "orders", "relationships": {"customer": 9}}}', MalformedDocumentException::linkageOutOfRules()];
        yield 'a relationship as a list' => ['{"data": {"type": "orders", "relationships": {"customer": [1]}}}', MalformedDocumentException::linkageOutOfRules()];
        yield 'a relationship name in capitals' => ['{"data": {"type": "orders", "relationships": {"lineItems": {"data": []}}}}', MalformedDocumentException::linkageOutOfRules()];
        yield 'an identifier without id' => ['{"data": {"type": "orders", "relationships": {"customer": {"data": {"type": "people"}}}}}', MalformedDocumentException::linkageOutOfRules()];
        yield 'an identifier that is no object' => ['{"data": {"type": "orders", "relationships": {"customer": {"data": "9"}}}}', MalformedDocumentException::linkageOutOfRules()];
        yield 'an identifier with a type out of the rules' => ['{"data": {"type": "orders", "relationships": {"customer": {"data": {"type": "two words", "id": "9"}}}}}', MalformedDocumentException::linkageOutOfRules()];
        yield 'an identifier in a list without type' => ['{"data": {"type": "orders", "relationships": {"tags": {"data": [{"id": "1"}]}}}}', MalformedDocumentException::linkageOutOfRules()];
        yield 'links as a list' => ['{"data": {"type": "orders", "links": ["/orders"]}}', MalformedDocumentException::linkOutOfRules()];
        yield 'links that are no object' => ['{"data": {"type": "orders", "links": "/orders"}}', MalformedDocumentException::linkOutOfRules()];
        yield 'a link without href' => ['{"data": {"type": "orders", "links": {"self": {"title": "x"}}}}', MalformedDocumentException::linkOutOfRules()];
        yield 'a link title that is no string' => ['{"data": {"type": "orders", "links": {"self": {"href": "/a", "title": 1}}}}', MalformedDocumentException::linkOutOfRules()];
        yield 'a link href out of the rules' => ['{"data": {"type": "orders", "links": {"self": "has space"}}}', MalformedDocumentException::linkOutOfRules()];
        yield 'a link name out of the rules' => ['{"data": {"type": "orders", "links": {"Self": "/a"}}}', MalformedDocumentException::linkOutOfRules()];
        yield 'a link a client would run' => ['{"data": {"type": "orders", "links": {"self": {"href": "JavaScript:alert(1)"}}}}', MalformedDocumentException::linkOutOfRules()];
        yield 'included that is no list' => ['{"data": {"type": "orders"}, "included": {"type": "people"}}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'an included object without id' => ['{"data": {"type": "orders"}, "included": [{"type": "people"}]}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'an included value that is no object' => ['{"data": {"type": "orders"}, "included": [1]}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'an included object out of the rules' => ['{"data": {"type": "orders", "relationships": {"customer": {"data": {"type": "people", "id": "9"}}}}, "included": [{"type": "people", "id": "9", "attributes": [1]}]}', MalformedDocumentException::resourceObjectOutOfRules()];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('malformedResource')]
    public function aDocumentOutOfTheRulesIsMalformed(string $document, MalformedDocumentException $expected): void
    {
        $this->expectExceptionObject($expected);

        (new JsonApiReader())->resource(self::json($document));
    }

    /** @return iterable<string, array{string, MalformedDocumentException}> */
    public static function malformedResources(): iterable
    {
        yield 'no data' => ['{}', MalformedDocumentException::noResourceObjects()];
        yield 'one resource object' => ['{"data": {"type": "orders"}}', MalformedDocumentException::noResourceObjects()];
        yield 'an item that is no object' => ['{"data": [1]}', MalformedDocumentException::resourceObjectOutOfRules()];
        yield 'an item that is an empty object' => ['{"data": [{}]}', MalformedDocumentException::resourceObjectOutOfRules()];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('malformedResources')]
    public function aCollectionDocumentOutOfTheRulesIsMalformed(string $document, MalformedDocumentException $expected): void
    {
        $this->expectExceptionObject($expected);

        (new JsonApiReader())->resources(self::json($document));
    }
}
