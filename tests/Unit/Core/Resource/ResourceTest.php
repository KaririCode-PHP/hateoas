<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Core\Resource;

use KaririCode\Hateoas\Core\Form\Template;
use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Core\Resource\Rules;
use KaririCode\Hateoas\Exception\InvalidEmbeddedException;
use KaririCode\Hateoas\Exception\InvalidFormException;
use KaririCode\Hateoas\Exception\InvalidIdentityException;
use KaririCode\Hateoas\Exception\InvalidLinksException;
use KaririCode\Hateoas\Exception\InvalidStateException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(Resource::class)]
#[UsesClass(Template::class)]
#[UsesClass(InvalidFormException::class)]
#[CoversClass(Rules::class)]
#[CoversClass(InvalidEmbeddedException::class)]
#[CoversClass(InvalidIdentityException::class)]
#[CoversClass(InvalidLinksException::class)]
#[CoversClass(InvalidStateException::class)]
#[UsesClass(Link::class)]
final class ResourceTest extends TestCase
{
    #[Test]
    public function aResourceKeepsItsStateLinksEmbeddedResourcesAndIdentity(): void
    {
        $customer = new Resource(['name' => 'Ana']);
        $self = new Link('self', '/orders/7');
        $order = new Resource(['total' => 120.5, 'paid' => true, 'items' => [['sku' => 'A1', 'qty' => 2]], 'note' => null], [$self], ['customer' => $customer, 'lines' => []], type: 'orders', id: '7');

        self::assertSame(['total' => 120.5, 'paid' => true, 'items' => [['sku' => 'A1', 'qty' => 2]], 'note' => null], $order->state);
        self::assertSame([$self], $order->links);
        self::assertSame(['customer' => $customer, 'lines' => []], $order->embedded);
        self::assertSame(['orders', '7'], [$order->type, $order->id]);

        $empty = new Resource();
        self::assertSame([[], [], [], null, null], [$empty->state, $empty->links, $empty->embedded, $empty->type, $empty->id]);
        self::assertSame(['orders', null], [(new Resource(type: 'orders'))->type, (new Resource(type: 'orders'))->id]);
    }

    /** @return iterable<string, array{array<array-key, mixed>, InvalidStateException}> */
    public static function badStates(): iterable
    {
        $names = InvalidStateException::invalidPropertyName();
        $values = InvalidStateException::notAJsonValue();

        yield 'a list' => [['a', 'b'], $names];
        yield 'an integer key' => [['5' => 'x'], $names];
        yield 'an empty key' => [['' => 'x'], $names];
        yield 'a key not UTF-8' => [["\xC3(" => 'x'], $names];
        yield 'an object' => [['placed' => new stdClass()], $values];
        yield 'infinity' => [['total' => INF], $values];
        yield 'not a number' => [['total' => NAN], $values];
        yield 'a text not UTF-8' => [['name' => "\xC3("], $values];
        yield 'an object in a list' => [['items' => [1, new stdClass()]], $values];
        yield 'a nested key not UTF-8' => [['items' => ["\xC3(" => 1]], InvalidStateException::memberNameNotUtf8()];
        yield 'arrays 65 levels deep, the state the first' => [['deep' => self::nest(63)], InvalidStateException::nestedTooDeep()];
    }

    /** @param array<array-key, mixed> $state */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('badStates')]
    public function stateJsonCannotEncodeAsItIsIsRefused(array $state, InvalidStateException $expected): void
    {
        $this->expectExceptionObject($expected);

        // @phpstan-ignore argument.type (the run-time check is the point)
        new Resource($state);
    }

    #[Test]
    public function stateSixtyFourLevelsDeepIsKept(): void
    {
        self::assertSame(['deep' => self::nest(62)], (new Resource(['deep' => self::nest(62)]))->state);
    }

    /** @return iterable<string, array{array<array-key, mixed>}> */
    public static function badLinks(): iterable
    {
        yield 'a map' => [['self' => new Link('self', '/a')]];
        yield 'a text' => [['/a']];
        yield 'a link and something else' => [[new Link('self', '/a'), null]];
    }

    /** @param array<array-key, mixed> $links */
    #[Test]
    #[DataProvider('badLinks')]
    public function linksAreAListOfLink(array $links): void
    {
        $this->expectExceptionObject(InvalidLinksException::notALinkList());

        // @phpstan-ignore argument.type (the run-time check is the point)
        new Resource(links: $links);
    }

    /** @return iterable<string, array{array<array-key, mixed>}> */
    public static function badEmbedded(): iterable
    {
        yield 'a list' => [[new Resource()]];
        yield 'a relation out of the rules' => [['Customer' => new Resource()]];
        yield 'a text' => [['customer' => 'Ana']];
        yield 'a list with a text' => [['lines' => [new Resource(), 'x']]];
        yield 'a map of resources' => [['lines' => ['a' => new Resource()]]];
    }

    /** @param array<array-key, mixed> $embedded */
    #[Test]
    #[DataProvider('badEmbedded')]
    public function embeddedResourcesMapRelationsToResources(array $embedded): void
    {
        $this->expectExceptionObject(InvalidEmbeddedException::notRelationsToResources());

        // @phpstan-ignore argument.type (the run-time check is the point)
        new Resource(embedded: $embedded);
    }

    /** @return iterable<string, array{array<array-key, mixed>}> */
    public static function badTemplates(): iterable
    {
        yield 'a list' => [[new Template('POST')]];
        yield 'a name out of the rules' => [['two words' => new Template('POST')]];
        yield 'something else than a Template' => [['default' => 'POST']];
    }

    /** @param array<array-key, mixed> $templates */
    #[Test]
    #[DataProvider('badTemplates')]
    public function formsMapNamesToTemplates(array $templates): void
    {
        $this->expectExceptionObject(InvalidFormException::templatesNotTemplates());

        // @phpstan-ignore argument.type (the run-time check is the point)
        new Resource(templates: $templates);
    }

    #[Test]
    public function aFormIsAddedOrReplacedByName(): void
    {
        $create = new Template('POST');
        $edit = new Template('PATCH');
        $replace = new Template('PUT');
        $resource = (new Resource(['a' => 1]))->withTemplate('default', $create)->withTemplate('edit', $edit);

        self::assertSame(['default' => $create, 'edit' => $edit], $resource->templates);
        self::assertSame(['default' => $replace, 'edit' => $edit], $resource->withTemplate('default', $replace)->templates);
        self::assertSame(['default' => $create, 'edit' => $edit], $resource->withLink(new Link('self', '/a'))->withEmbedded('item', new Resource(['b' => 1]))->templates);
    }

    /** @return iterable<string, array{?string, ?string, InvalidIdentityException}> */
    public static function badIdentities(): iterable
    {
        $type = InvalidIdentityException::invalidType();
        $id = InvalidIdentityException::invalidId();

        yield 'a type with a space' => ['or ders', '7', $type];
        yield 'a type that starts with a hyphen' => ['-orders', '7', $type];
        yield 'a type that ends with an underscore' => ['orders_', '7', $type];
        yield 'a type too long' => [str_repeat('a', 129), '7', $type];
        yield 'an empty id' => ['orders', '', $id];
        yield 'an id with a new line' => ['orders', "7\n", $id];
        yield 'an id too long' => ['orders', str_repeat('7', 1025), $id];
        yield 'an id not UTF-8' => ['orders', "\xC3(", $id];
        yield 'an id without a type' => [null, '7', InvalidIdentityException::idWithoutType()];
    }

    #[Test]
    #[DataProvider('badIdentities')]
    public function anIdentityOutOfTheRulesIsRefused(?string $type, ?string $id, InvalidIdentityException $expected): void
    {
        $this->expectExceptionObject($expected);

        new Resource(type: $type, id: $id);
    }

    #[Test]
    public function identitiesAtTheirLimitsAreKept(): void
    {
        $resource = new Resource(type: 'a' . str_repeat('-', 126) . 'z', id: str_repeat('é', 1024));

        self::assertSame(128, strlen((string) $resource->type));
        self::assertSame('x', (new Resource(type: 'x', id: '0'))->type);
    }

    #[Test]
    public function withLinkAndWithEmbeddedReturnACopy(): void
    {
        $self = new Link('self', '/orders/7');
        $help = new Link('help', '/help');
        $customer = new Resource(['name' => 'Ana']);
        $order = new Resource(['total' => 10], [$self], type: 'orders', id: '7');

        $linked = $order->withLink($help);
        self::assertSame([$self, $help, $help], $linked->withLink($help)->links);
        $embedded = $linked->withEmbedded('customer', $customer)->withEmbedded('lines', [$customer]);

        self::assertSame([$self], $order->links);
        self::assertSame([$self, $help], $linked->links);
        self::assertSame(['customer' => $customer, 'lines' => [$customer]], $embedded->embedded);
        self::assertSame([['total' => 10], 'orders', '7'], [$embedded->state, $embedded->type, $embedded->id]);
        self::assertSame(['customer' => $customer, 'lines' => $customer], $embedded->withEmbedded('lines', $customer)->embedded, 'a relation added again replaces its resources');
    }

    #[Test]
    public function linksToListsTheLinksOfOneRelation(): void
    {
        $first = new Link('item', '/a');
        $second = new Link('item', '/b');
        $resource = new Resource(links: [new Link('self', '/'), $first, $second]);

        self::assertSame([$first, $second], $resource->linksTo('item'));
        self::assertSame([], $resource->linksTo('next'));
    }

    /** @return array<array-key, mixed> */
    private static function nest(int $levels): array
    {
        $value = [];

        for ($level = 0; $level < $levels; ++$level) {
            $value = [$value];
        }

        return $value;
    }
}
