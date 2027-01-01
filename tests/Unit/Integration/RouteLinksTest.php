<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Integration;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Exception\InvalidHrefException;
use KaririCode\Hateoas\Exception\InvalidLinkException;
use KaririCode\Hateoas\Integration\RouteLinks;
use KaririCode\Router\Core\Generator\RouteUrlGenerator;
use KaririCode\Router\Core\RouteRegistry;
use KaririCode\Router\Exception\UnknownRouteNameException;
use KaririCode\Router\Exception\UrlGenerationException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/** Against the URL generator of kariricode/router itself, not a double. */
#[CoversClass(RouteLinks::class)]
#[UsesClass(Link::class)]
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
            self::fail('an UnknownRouteNameException was expected');
        } catch (UnknownRouteNameException) {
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

    #[Test]
    #[Group('fail-closed')]
    public function aParameterThatLeadsToAnotherPathIsRefused(): void
    {
        $router = new RouteRegistry();
        $router->get('/users/{id}/orders', 'UserOrders', 'users.orders');
        $router->get('/{path:any}', 'Page', 'page');
        $links = new RouteLinks(new RouteUrlGenerator($router));

        self::assertSame('/users/a..b/orders?dir=..', $links->link('self', 'users.orders', ['id' => 'a..b', 'dir' => '..'])->href);

        foreach ([['users.orders', ['id' => '..']], ['users.orders', ['id' => '.']], ['page', ['path' => 'docs/../admin']]] as [$route, $parameters]) {
            try {
                $links->link('self', $route, $parameters);
                self::fail('the link leads to another path');
            } catch (InvalidHrefException $refused) {
                self::assertSame(InvalidHrefException::leavesTheTemplate()->getMessage(), $refused->getMessage());
            }
        }
    }
}
