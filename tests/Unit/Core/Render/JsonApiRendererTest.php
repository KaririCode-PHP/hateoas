<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Core\Render;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Link\Template\Encoder;
use KaririCode\Hateoas\Core\Link\Template\Expression;
use KaririCode\Hateoas\Core\Link\Template\Operator;
use KaririCode\Hateoas\Core\Link\Template\VarSpec;
use KaririCode\Hateoas\Core\Link\UriTemplate;
use KaririCode\Hateoas\Core\Render\JsonApiRenderer;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Core\Resource\ResourceCollection;
use KaririCode\Hateoas\Core\Resource\Rules;
use KaririCode\Hateoas\Enum\JsonApiObject;
use KaririCode\Hateoas\Exception\ConflictingResourceException;
use KaririCode\Hateoas\Exception\InvalidMemberNameException;
use KaririCode\Hateoas\Exception\MissingIdentityException;
use KaririCode\Hateoas\Exception\RepresentationException;
use KaririCode\Hateoas\Exception\UnrenderableLinkException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/** The document structure of JSON:API 1.1: resource objects, relationships, compound documents, links and meta. */
#[CoversClass(JsonApiRenderer::class)]
#[CoversClass(ConflictingResourceException::class)]
#[CoversClass(InvalidMemberNameException::class)]
#[CoversClass(MissingIdentityException::class)]
#[CoversClass(UnrenderableLinkException::class)]
#[UsesClass(Link::class)]
#[UsesClass(Resource::class)]
#[UsesClass(ResourceCollection::class)]
#[UsesClass(Rules::class)]
#[UsesClass(UriTemplate::class)]
#[UsesClass(Expression::class)]
#[UsesClass(VarSpec::class)]
#[UsesClass(Operator::class)]
#[UsesClass(Encoder::class)]
final class JsonApiRendererTest extends TestCase
{
    #[Test]
    public function aResourceIsTheDataOfACompoundDocument(): void
    {
        $customer = new Resource(['name' => 'Ana'], [new Link('self', '/customers/3')], type: 'customers', id: '3');
        $line = new Resource(['sku' => 'A1'], type: 'lines', id: '1');
        $order = new Resource(
            ['id' => 7, 'type' => 'orders', 'total' => 120.5],
            [new Link('self', '/orders/7'), new Link('invoice', '/orders/7/invoice', type: 'application/pdf', title: 'Fatura', hreflang: 'pt')],
            ['customer' => $customer, 'lines' => [$line]],
            type: 'orders',
            id: '7',
        );

        self::assertSame([
            'jsonapi' => ['version' => '1.1'],
            'data' => [
                'type' => 'orders',
                'id' => '7',
                'attributes' => ['total' => 120.5],
                'relationships' => [
                    'customer' => ['data' => ['type' => 'customers', 'id' => '3']],
                    'lines' => ['data' => [['type' => 'lines', 'id' => '1']]],
                ],
                'links' => [
                    'self' => '/orders/7',
                    'invoice' => ['href' => '/orders/7/invoice', 'title' => 'Fatura', 'type' => 'application/pdf', 'hreflang' => 'pt'],
                ],
            ],
            'included' => [
                ['type' => 'customers', 'id' => '3', 'attributes' => ['name' => 'Ana'], 'links' => ['self' => '/customers/3']],
                ['type' => 'lines', 'id' => '1', 'attributes' => ['sku' => 'A1']],
            ],
        ], (new JsonApiRenderer())->render($order));
    }

    #[Test]
    public function aResourceWithIdentityAloneIsAnIdentifierWithNothingElse(): void
    {
        self::assertSame(
            ['jsonapi' => ['version' => '1.1'], 'data' => ['type' => 'orders', 'id' => '7']],
            (new JsonApiRenderer())->render(new Resource(type: 'orders', id: '7')),
        );
        self::assertSame(
            ['jsonapi' => ['version' => '1.1'], 'data' => ['type' => 'orders', 'id' => '7', 'relationships' => ['lines' => ['data' => []]]]],
            (new JsonApiRenderer())->render(new Resource(embedded: ['lines' => []], type: 'orders', id: '7')),
        );
    }

    #[Test]
    public function aCollectionHasItsItemsAsDataItsLinksAndItsStateAsMeta(): void
    {
        $ana = new Resource(['name' => 'Ana'], type: 'customers', id: '3');
        $collection = new ResourceCollection(
            'orders',
            [new Resource(['total' => 1], embedded: ['customer' => $ana], type: 'orders', id: '7'), new Resource(['total' => 2], embedded: ['customer' => $ana], type: 'orders', id: '8')],
            [new Link('self', '/orders?page=1'), new Link('next', '/orders?page=2')],
            ['total' => 30, 'page size' => 2],
        );

        self::assertSame([
            'jsonapi' => ['version' => '1.1'],
            'data' => [
                ['type' => 'orders', 'id' => '7', 'attributes' => ['total' => 1], 'relationships' => ['customer' => ['data' => ['type' => 'customers', 'id' => '3']]]],
                ['type' => 'orders', 'id' => '8', 'attributes' => ['total' => 2], 'relationships' => ['customer' => ['data' => ['type' => 'customers', 'id' => '3']]]],
            ],
            'included' => [['type' => 'customers', 'id' => '3', 'attributes' => ['name' => 'Ana']]],
            'links' => ['self' => '/orders?page=1', 'next' => '/orders?page=2'],
            'meta' => ['total' => 30, 'page size' => 2],
        ], (new JsonApiRenderer())->render($collection));
        self::assertSame(['jsonapi' => ['version' => '1.1'], 'data' => []], (new JsonApiRenderer())->render(new ResourceCollection('orders')));
    }

    #[Test]
    public function includedResourcesComeBreadthFirstAndPrimaryDataIsNotRepeated(): void
    {
        $country = new Resource(['code' => 'BR'], type: 'countries', id: 'br');
        $city = new Resource(['name' => 'Juazeiro'], embedded: ['country' => $country], type: 'cities', id: '1');
        $customer = new Resource(['name' => 'Ana'], embedded: ['city' => $city], type: 'customers', id: '3');
        $seller = new Resource(['name' => 'Bia'], type: 'customers', id: '4');
        $first = new Resource(['total' => 1], embedded: ['customer' => $customer, 'seller' => $seller], type: 'orders', id: '7');
        $second = new Resource(['total' => 2], embedded: ['previous' => $first], type: 'orders', id: '8');

        $included = (new JsonApiRenderer())->render(new ResourceCollection('orders', [$first, $second]))['included'] ?? null;
        self::assertIsArray($included);
        $identities = [];

        foreach ($included as $object) {
            self::assertIsArray($object);
            $identities[] = [$object['type'] ?? null, $object['id'] ?? null];
        }

        self::assertSame([['customers', '3'], ['customers', '4'], ['cities', '1'], ['countries', 'br']], $identities);
    }

    #[Test]
    public function anIdentityIsTheTypeAndTheIdTogether(): void
    {
        $document = (new JsonApiRenderer())->render(new Resource(
            embedded: ['customer' => new Resource(['name' => 'Ana'], type: 'customers', id: '3'), 'line' => new Resource(['sku' => 'A1'], type: 'lines', id: '3')],
            type: 'orders',
            id: '3',
        ));

        self::assertCount(2, (array) ($document['included'] ?? null));
    }

    #[Test]
    #[Group('fail-closed')]
    public function twoDifferentResourcesWithOneIdentityAreRefused(): void
    {
        $this->expectExceptionObject(ConflictingResourceException::sameTypeAndId());

        (new JsonApiRenderer())->render(new Resource(
            embedded: ['customer' => new Resource(['name' => 'Ana'], type: 'customers', id: '3'), 'seller' => new Resource(['name' => 'Bia'], type: 'customers', id: '3')],
            type: 'orders',
            id: '7',
        ));
    }

    #[Test]
    #[Group('fail-closed')]
    public function anEmbeddedResourceThatIsAlsoPrimaryDataMustMatchIt(): void
    {
        $this->expectExceptionObject(ConflictingResourceException::sameTypeAndId());

        (new JsonApiRenderer())->render(new ResourceCollection('orders', [
            new Resource(['total' => 1], type: 'orders', id: '7'),
            new Resource(['total' => 2], embedded: ['previous' => new Resource(['total' => 99], type: 'orders', id: '7')], type: 'orders', id: '8'),
        ]));
    }

    /** @return iterable<string, array{Resource|ResourceCollection}> */
    public static function withoutIdentity(): iterable
    {
        yield 'primary data' => [new Resource(['total' => 1])];
        yield 'primary data with a type alone' => [new Resource(['total' => 1], type: 'orders')];
        yield 'an item' => [new ResourceCollection('orders', [new Resource(['total' => 1])])];
        yield 'an embedded resource' => [new Resource(embedded: ['customer' => new Resource(['name' => 'Ana'])], type: 'orders', id: '7')];
        yield 'one of a list' => [new Resource(embedded: ['lines' => [new Resource(type: 'lines', id: '1'), new Resource(type: 'lines')]], type: 'orders', id: '7')];
    }

    #[Test]
    #[DataProvider('withoutIdentity')]
    public function everyResourceNeedsATypeAndAnId(Resource|ResourceCollection $resource): void
    {
        $this->expectExceptionObject(MissingIdentityException::inJsonApi());

        (new JsonApiRenderer())->render($resource);
    }

    /** @return iterable<string, array{list<Link>, UnrenderableLinkException}> */
    public static function linksALinksObjectCannotHold(): iterable
    {
        yield 'a URI template' => [[new Link('find', '/orders{?q}', templated: true)], UnrenderableLinkException::templateInJsonApi()];
        yield 'two links of one relation' => [[new Link('item', '/a'), new Link('item', '/b')], UnrenderableLinkException::relationRepeatedInJsonApi('item')];
    }

    /** @param list<Link> $links */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('linksALinksObjectCannotHold')]
    public function aLinksObjectHoldsOneLinkPerRelationAndNoTemplate(array $links, UnrenderableLinkException $expected): void
    {
        $this->expectExceptionObject($expected);

        (new JsonApiRenderer())->render(new Resource(links: $links, type: 'orders', id: '7'));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aRelationThatIsNoMemberNameIsRefused(): void
    {
        try {
            (new JsonApiRenderer())->render(new Resource(links: [new Link('acme:invoice', '/i')], type: 'orders', id: '7'));
            self::fail('a RepresentationException was expected');
        } catch (RepresentationException $error) {
            self::assertSame(InvalidMemberNameException::relationNotAMemberName(object: JsonApiObject::ResourceLinks, member: 'acme:invoice')->getMessage(), $error->getMessage());
            self::assertInstanceOf(InvalidMemberNameException::class, $error);
            self::assertSame([JsonApiObject::ResourceLinks, 'acme:invoice'], [$error->object, $error->member]);
        }

        $this->expectExceptionObject(InvalidMemberNameException::relationNotAMemberName(object: JsonApiObject::DocumentLinks, member: 'https://rels.acme.example/x'));

        (new JsonApiRenderer())->render(new ResourceCollection('orders', links: [new Link('https://rels.acme.example/x', '/x')]));
    }

    /** @return iterable<string, array{Resource|ResourceCollection, InvalidMemberNameException}> */
    public static function badMemberNames(): iterable
    {
        yield 'an attribute that starts with "_"' => [new Resource(['_secret' => 1], type: 'orders', id: '7'), InvalidMemberNameException::notAMemberName(object: JsonApiObject::Attributes, member: '_secret')];
        yield 'an attribute that ends with a space' => [new Resource(['total ' => 1], type: 'orders', id: '7'), InvalidMemberNameException::notAMemberName(object: JsonApiObject::Attributes, member: 'total ')];
        yield 'an attribute with a dot' => [new Resource(['a.b' => 1], type: 'orders', id: '7'), InvalidMemberNameException::notAMemberName(object: JsonApiObject::Attributes, member: 'a.b')];
        yield 'a member inside a later attribute' => [new Resource(['total' => 1, 'address' => ['_street' => 'x']], type: 'orders', id: '7'), InvalidMemberNameException::notAMemberName(object: JsonApiObject::Attributes, member: '_street')];
        yield 'a member deep inside an attribute' => [new Resource(['address' => ['lines' => [['@street' => 'x']]]], type: 'orders', id: '7'), InvalidMemberNameException::notAMemberName(object: JsonApiObject::Attributes, member: '@street')];
        yield 'a relationship with a colon' => [new Resource(embedded: ['acme:customer' => new Resource(type: 'customers', id: '3')], type: 'orders', id: '7'), InvalidMemberNameException::notAMemberName(object: JsonApiObject::Relationships, member: 'acme:customer')];
        yield 'a meta member with a slash' => [new ResourceCollection('orders', state: ['a/b' => 1]), InvalidMemberNameException::notAMemberName(object: JsonApiObject::Meta, member: 'a/b')];
        yield 'a type that is not the identity' => [new Resource(['type' => 'premium'], type: 'orders', id: '7'), InvalidMemberNameException::identityAttribute('type')];
        yield 'an id that is not the identity' => [new Resource(['id' => 8], type: 'orders', id: '7'), InvalidMemberNameException::identityAttribute('id')];
        yield 'an id that is a number' => [new Resource(['id' => 7.0], type: 'orders', id: '7'), InvalidMemberNameException::identityAttribute('id')];
        yield 'an attribute and a relationship of one name' => [new Resource(['customer' => 'Ana'], embedded: ['customer' => new Resource(type: 'customers', id: '3')], type: 'orders', id: '7'), InvalidMemberNameException::sharedNamespace('customer')];
        yield 'a relationship named type' => [new Resource(embedded: ['type' => new Resource(type: 'kinds', id: '1')], type: 'orders', id: '7'), InvalidMemberNameException::sharedNamespace('type')];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('badMemberNames')]
    public function aMemberNameOutOfTheRulesIsRefused(Resource|ResourceCollection $resource, InvalidMemberNameException $expected): void
    {
        try {
            (new JsonApiRenderer())->render($resource);
            self::fail('an InvalidMemberNameException was expected');
        } catch (InvalidMemberNameException $error) {
            self::assertSame($expected->getMessage(), $error->getMessage());
            self::assertSame([$expected->object, $expected->member], [$error->object, $error->member]);
        }
    }

    /** JSON:API 1.0 reserved "links" and "relationships" inside attribute values; 1.1, the version written, lifts it. */
    #[Test]
    public function memberNamesTheRulesAllowAreKept(): void
    {
        $resource = new Resource(['total-due' => 1, 'unit_price' => 2, 'first name' => 'Ana', 'preço' => 3, '9lives' => true, 'list' => [['x' => 1]], 'map' => [5 => 'five'], 'address' => ['links' => [], 'parts' => [['relationships' => 1]]], 'id' => '7'], type: 'orders', id: '7');

        $data = (new JsonApiRenderer())->render($resource)['data'] ?? null;
        self::assertIsArray($data);
        self::assertSame(
            ['total-due' => 1, 'unit_price' => 2, 'first name' => 'Ana', 'preço' => 3, '9lives' => true, 'list' => [['x' => 1]], 'map' => [5 => 'five'], 'address' => ['links' => [], 'parts' => [['relationships' => 1]]]],
            $data['attributes'] ?? null,
        );
    }

    #[Test]
    public function theMediaTypeIsJsonApi(): void
    {
        self::assertSame('application/vnd.api+json', JsonApiRenderer::MEDIA_TYPE);
    }
}
