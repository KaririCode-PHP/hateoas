<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Integration;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Exception\InvalidLinkException;
use KaririCode\Hateoas\Integration\RouteLinks;
use KaririCode\Router\Core\Generator\RouteUrlGenerator;
use KaririCode\Router\Core\RouteRegistry;
use KaririCode\Router\Exception\RouteNotFoundException;
use KaririCode\Router\Exception\UrlGenerationException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/** Against the URL generator of kariricode/router itself, not a double. */
#[CoversClass(RouteLinks::class)]
#[UsesClass(Link::class)]
#[UsesClass(InvalidLinkException::class)]
final class RouteLinksTest extends TestCase
{
    private RouteLinks $links;

    protected function setUp(): void
    {
        $router = new RouteRegistry();
        $router->get('/orders', 'OrderIndex', 'orders.index');
        $router->get('/orders/{id:int}', 'OrderShow', 'orders.show');
        $this->links = new RouteLinks(new RouteUrlGenerator($router));
    }

    #[Test]
    public function aLinkPointsAtTheUrlOfANamedRoute(): void
    {
        $link = $this->links->link('self', 'orders.show', ['id' => 7]);

        self::assertSame(['self', '/orders/7', false], [$link->rel, $link->href, $link->templated]);
        self::assertSame('/orders', $this->links->link('collection', 'orders.index')->href);
    }

    #[Test]
    public function aQueryIsEncodedByTheRouter(): void
    {
        self::assertSame('/orders?status=paid&q=a%20b', $this->links->link('next', 'orders.index', query: ['status' => 'paid', 'q' => 'a b'])->href);
    }

    #[Test]
    public function theRouterRefusesAnUnknownRouteOrABadParameter(): void
    {
        try {
            $this->links->link('self', 'orders.missing');
            self::fail('a RouteNotFoundException was expected');
        } catch (RouteNotFoundException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(UrlGenerationException::class);

        $this->links->link('self', 'orders.show', ['id' => 'seven']);
    }

    #[Test]
    public function theRelationFollowsTheRulesOfALink(): void
    {
        $this->expectException(InvalidLinkException::class);

        $this->links->link('Self', 'orders.index');
    }
}
