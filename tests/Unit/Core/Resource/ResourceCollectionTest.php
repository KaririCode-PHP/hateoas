<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Core\Resource;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Core\Resource\ResourceCollection;
use KaririCode\Hateoas\Core\Resource\Rules;
use KaririCode\Hateoas\Exception\InvalidResourceException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ResourceCollection::class)]
#[CoversClass(Rules::class)]
#[CoversClass(InvalidResourceException::class)]
#[UsesClass(Resource::class)]
#[UsesClass(Link::class)]
final class ResourceCollectionTest extends TestCase
{
    #[Test]
    public function aCollectionKeepsItsRelationItemsLinksAndState(): void
    {
        $item = new Resource(['total' => 10]);
        $self = new Link('self', '/orders');
        $collection = new ResourceCollection('orders', [$item], [$self], ['total' => 1]);

        self::assertSame(['orders', [$item], [$self], ['total' => 1]], [$collection->rel, $collection->items, $collection->links, $collection->state]);

        $empty = new ResourceCollection('item');
        self::assertSame([[], [], []], [$empty->items, $empty->links, $empty->state]);
    }

    /** @return iterable<string, array{string, array<array-key, mixed>}> */
    public static function badItems(): iterable
    {
        yield 'a relation out of the rules' => ['Orders', []];
        yield 'a map of items' => ['orders', ['a' => new Resource()]];
        yield 'an item that is no resource' => ['orders', [new Resource(), ['total' => 1]]];
    }

    /** @param array<array-key, mixed> $items */
    #[Test]
    #[DataProvider('badItems')]
    public function itemsAreAListOfResourceNamedByARelation(string $rel, array $items): void
    {
        $this->expectExceptionObject(InvalidResourceException::invalidEmbedded('of a collection are a list of Resource, named by a link relation'));

        // @phpstan-ignore argument.type (the run-time check is the point)
        new ResourceCollection($rel, $items);
    }

    #[Test]
    public function linksAndStateFollowTheRulesOfAResource(): void
    {
        try {
            // @phpstan-ignore argument.type (the run-time check is the point)
            new ResourceCollection('orders', links: ['/orders']);
            self::fail('an InvalidResourceException was expected');
        } catch (InvalidResourceException $error) {
            self::assertSame(InvalidResourceException::invalidLinks('of a resource or a collection are a list of Link')->getMessage(), $error->getMessage());
        }

        $this->expectExceptionObject(InvalidResourceException::invalidState('names each property with a non-empty UTF-8 text that is not an integer'));

        // @phpstan-ignore argument.type (the run-time check is the point)
        new ResourceCollection('orders', state: [5]);
    }

    #[Test]
    public function withLinksAppendsToACopy(): void
    {
        $self = new Link('self', '/orders?page=2');
        $next = new Link('next', '/orders?page=3');
        $last = new Link('last', '/orders?page=9');
        $item = new Resource(['total' => 10]);
        $collection = new ResourceCollection('orders', [$item], [$self], ['total' => 90]);
        $paged = $collection->withLinks([$next, $last]);

        self::assertSame([$self], $collection->links);
        self::assertSame([$self, $next, $last], $paged->links);
        self::assertSame([$self, $next, $last, $self], $paged->withLinks([$self])->links);
        self::assertSame(['orders', [$item], ['total' => 90]], [$paged->rel, $paged->items, $paged->state]);
    }
}
