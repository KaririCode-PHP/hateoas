<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Core\Resource;

use KaririCode\Hateoas\Core\Form\Template;
use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Core\Resource\ResourceCollection;
use KaririCode\Hateoas\Core\Resource\Rules;
use KaririCode\Hateoas\Exception\InvalidEmbeddedException;
use KaririCode\Hateoas\Exception\InvalidFormException;
use KaririCode\Hateoas\Exception\InvalidLinksException;
use KaririCode\Hateoas\Exception\InvalidResourceException;
use KaririCode\Hateoas\Exception\InvalidStateException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ResourceCollection::class)]
#[UsesClass(Template::class)]
#[UsesClass(InvalidFormException::class)]
#[CoversClass(Rules::class)]
#[CoversClass(InvalidEmbeddedException::class)]
#[CoversClass(InvalidLinksException::class)]
#[CoversClass(InvalidStateException::class)]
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
        $this->expectExceptionObject(InvalidEmbeddedException::itemsNotResources());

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
            self::assertSame(InvalidLinksException::notALinkList()->getMessage(), $error->getMessage());
        }

        $this->expectExceptionObject(InvalidStateException::invalidPropertyName());

        // @phpstan-ignore argument.type (the run-time check is the point)
        new ResourceCollection('orders', state: [5]);
    }

    #[Test]
    public function formsMapNamesToTemplates(): void
    {
        $create = new Template('POST');

        self::assertSame(['default' => $create], (new ResourceCollection('orders', templates: ['default' => $create]))->withLinks([new Link('self', '/orders')])->templates);

        $this->expectExceptionObject(InvalidFormException::templatesNotTemplates());
        // @phpstan-ignore argument.type (the run-time check is the point)
        new ResourceCollection('orders', templates: [$create]);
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
