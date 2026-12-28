<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Core\Render;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Link\Template\Encoder;
use KaririCode\Hateoas\Core\Link\Template\Expression;
use KaririCode\Hateoas\Core\Link\Template\Operator;
use KaririCode\Hateoas\Core\Link\Template\VarSpec;
use KaririCode\Hateoas\Core\Link\UriTemplate;
use KaririCode\Hateoas\Core\Render\Curie;
use KaririCode\Hateoas\Core\Render\HalRenderer;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Core\Resource\ResourceCollection;
use KaririCode\Hateoas\Core\Resource\Rules;
use KaririCode\Hateoas\Exception\HypermediaConfigurationException;
use KaririCode\Hateoas\Exception\InvalidMemberNameException;
use KaririCode\Hateoas\Exception\UnrenderableLinkException;
use KaririCode\Hateoas\Exception\UnrenderableResourceException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/** The shapes of draft-kelly-json-hal: the resource object, _links, _embedded and CURIEs. */
#[CoversClass(HalRenderer::class)]
#[CoversClass(InvalidMemberNameException::class)]
#[CoversClass(UnrenderableLinkException::class)]
#[CoversClass(UnrenderableResourceException::class)]
#[CoversClass(HypermediaConfigurationException::class)]
#[UsesClass(Curie::class)]
#[UsesClass(Link::class)]
#[UsesClass(Resource::class)]
#[UsesClass(ResourceCollection::class)]
#[UsesClass(Rules::class)]
#[UsesClass(UriTemplate::class)]
#[UsesClass(Expression::class)]
#[UsesClass(VarSpec::class)]
#[UsesClass(Operator::class)]
#[UsesClass(Encoder::class)]
final class HalRendererTest extends TestCase
{
    #[Test]
    public function aResourceIsItsStateWithLinksAndEmbeddedResources(): void
    {
        $customer = new Resource(['name' => 'Ana'], [new Link('self', '/customers/3')]);
        $line = new Resource(['sku' => 'A1']);
        $order = new Resource(
            ['total' => 120.5, 'status' => 'paid'],
            [
                new Link('self', '/orders/7'),
                new Link('acme:invoice', '/orders/7/invoice', type: 'application/pdf', title: 'Fatura'),
                new Link('item', '/orders/7/lines/1'),
                new Link('item', '/orders/7/lines/2'),
                new Link('find', '/orders{?status}', templated: true),
            ],
            ['customer' => $customer, 'lines' => [$line, $line]],
        );

        self::assertSame([
            'total' => 120.5,
            'status' => 'paid',
            '_links' => [
                'self' => ['href' => '/orders/7'],
                'acme:invoice' => ['href' => '/orders/7/invoice', 'type' => 'application/pdf', 'title' => 'Fatura'],
                'item' => [['href' => '/orders/7/lines/1'], ['href' => '/orders/7/lines/2']],
                'find' => ['href' => '/orders{?status}', 'templated' => true],
            ],
            '_embedded' => [
                'customer' => ['name' => 'Ana', '_links' => ['self' => ['href' => '/customers/3']]],
                'lines' => [['sku' => 'A1'], ['sku' => 'A1']],
            ],
        ], (new HalRenderer())->render($order));
    }

    #[Test]
    public function everyLinkAttributeHasItsHalProperty(): void
    {
        $link = new Link('alternate', '/orders/7', templated: false, type: 'text/html', title: 'Pedido', hreflang: 'pt-BR', name: 'html', profile: 'https://p.example/order', deprecation: 'https://d.example/order');

        self::assertSame(
            ['_links' => ['alternate' => ['href' => '/orders/7', 'type' => 'text/html', 'deprecation' => 'https://d.example/order', 'name' => 'html', 'profile' => 'https://p.example/order', 'title' => 'Pedido', 'hreflang' => 'pt-BR']]],
            (new HalRenderer())->render(new Resource(links: [$link])),
        );
    }

    #[Test]
    public function curiesAreWrittenOnceAtTheTop(): void
    {
        $renderer = new HalRenderer([new Curie('acme', 'https://docs.acme.example/rels/{rel}'), new Curie('ops', '/docs{#rel}')]);
        $order = new Resource(['total' => 1], embedded: ['acme:customer' => new Resource(['name' => 'Ana'], [new Link('self', '/c/3')])]);

        self::assertSame([
            'total' => 1,
            '_links' => ['curies' => [
                ['name' => 'acme', 'href' => 'https://docs.acme.example/rels/{rel}', 'templated' => true],
                ['name' => 'ops', 'href' => '/docs{#rel}', 'templated' => true],
            ]],
            '_embedded' => ['acme:customer' => ['name' => 'Ana', '_links' => ['self' => ['href' => '/c/3']]]],
        ], $renderer->render($order));
        self::assertCount(2, $renderer->curies);

        $curies = new HalRenderer([new Curie('acme', '/r/{rel}')]);
        self::assertSame(
            ['_links' => ['curies' => [['name' => 'acme', 'href' => '/r/{rel}', 'templated' => true]]], '_embedded' => ['orders' => [['id' => 7]]]],
            $curies->render(new ResourceCollection('orders', [new Resource(['id' => 7])])),
        );
        self::assertSame(
            ['id' => 1, '_links' => ['curies' => [['name' => 'acme', 'href' => '/r/{rel}', 'templated' => true]]], '_embedded' => ['lines' => [['sku' => 'A1']]]],
            $curies->render(new Resource(['id' => 1], embedded: ['lines' => [new Resource(['sku' => 'A1'])]])),
        );
    }

    #[Test]
    public function aCollectionEmbedsItsItemsUnderItsRelation(): void
    {
        $collection = new ResourceCollection('orders', [new Resource(['id' => 7]), new Resource(['id' => 8])], [new Link('self', '/orders?page=1'), new Link('next', '/orders?page=2')], ['total' => 30]);

        self::assertSame([
            'total' => 30,
            '_links' => ['self' => ['href' => '/orders?page=1'], 'next' => ['href' => '/orders?page=2']],
            '_embedded' => ['orders' => [['id' => 7], ['id' => 8]]],
        ], (new HalRenderer())->render($collection));
        self::assertSame(['_embedded' => ['orders' => []]], (new HalRenderer())->render(new ResourceCollection('orders')));
        self::assertSame(
            ['_links' => ['curies' => [['name' => 'acme', 'href' => '/r/{rel}', 'templated' => true]]], '_embedded' => ['acme:orders' => []]],
            (new HalRenderer([new Curie('acme', '/r/{rel}')]))->render(new ResourceCollection('acme:orders')),
        );
    }

    #[Test]
    #[Group('fail-closed')]
    public function aLinkOfTheRelationCuriesIsRefused(): void
    {
        $this->expectExceptionObject(UnrenderableLinkException::curiesRelationInHal());

        (new HalRenderer())->render(new Resource(links: [new Link('curies', '/docs')]));
    }

    /** @return iterable<string, array{Resource|ResourceCollection}> */
    public static function reservedProperties(): iterable
    {
        yield '_links in a resource' => [new Resource(['_links' => 1])];
        yield '_embedded in a resource' => [new Resource(['_embedded' => []])];
        yield '_links in an embedded resource' => [new Resource(embedded: ['item' => new Resource(['_links' => []])])];
        yield '_embedded in a collection' => [new ResourceCollection('orders', state: ['_embedded' => 1])];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('reservedProperties')]
    public function aPropertyHalReservesIsRefused(Resource|ResourceCollection $resource): void
    {
        $this->expectExceptionObject(InvalidMemberNameException::reservedByHal('_links'));

        (new HalRenderer())->render($resource);
    }

    /** @return iterable<string, array{Resource|ResourceCollection}> */
    public static function emptyResources(): iterable
    {
        yield 'a resource' => [new Resource()];
        yield 'an embedded resource' => [new Resource(['id' => 1], embedded: ['item' => new Resource()])];
        yield 'an item of a collection' => [new ResourceCollection('orders', [new Resource()])];
    }

    #[Test]
    #[DataProvider('emptyResources')]
    public function aResourceWithNothingToWriteIsRefused(Resource|ResourceCollection $resource): void
    {
        $this->expectExceptionObject(UnrenderableResourceException::emptyInHal());

        (new HalRenderer())->render($resource);
    }

    #[Test]
    public function aResourceWithOnlyEmbeddedResourcesOrOnlyCuriesIsWritten(): void
    {
        self::assertSame(['_embedded' => ['lines' => []]], (new HalRenderer())->render(new Resource(embedded: ['lines' => []])));
        self::assertSame(['_links' => ['curies' => [['name' => 'a', 'href' => '{rel}', 'templated' => true]]]], (new HalRenderer([new Curie('a', '{rel}')]))->render(new Resource()));
    }

    /** @return iterable<string, array{array<array-key, mixed>, HypermediaConfigurationException}> */
    public static function badCuries(): iterable
    {
        yield 'a text' => [['acme'], HypermediaConfigurationException::notACurie()];
        yield 'one name twice' => [[new Curie('acme', '/a/{rel}'), new Curie('acme', '/b/{rel}')], HypermediaConfigurationException::curieNamedTwice('acme')];
        yield 'a map' => [['acme' => new Curie('acme', '/a/{rel}')], HypermediaConfigurationException::curiesNotAList()];
    }

    /** @param array<array-key, mixed> $curies */
    #[Test]
    #[DataProvider('badCuries')]
    public function curiesAreAListOfCurieEachNameOnce(array $curies, HypermediaConfigurationException $expected): void
    {
        $this->expectExceptionObject($expected);

        // @phpstan-ignore argument.type (the run-time check is the point)
        new HalRenderer($curies);
    }

    #[Test]
    public function theMediaTypeIsHalJson(): void
    {
        self::assertSame('application/hal+json', HalRenderer::MEDIA_TYPE);
    }
}
