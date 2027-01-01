<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Integration;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Link\Template\PathOfTemplate;
use KaririCode\Hateoas\Exception\InvalidHrefException;
use KaririCode\Hateoas\Exception\InvalidLinkException;
use KaririCode\Router\Contract\UrlGenerator;
use KaririCode\Router\Exception\UrlGenerationException;

// ── Service: RouteLinks ──────────────────────────────────────────────
// Links to named routes of kariricode/router.
// ─────────────────────────────────────────────────────────────────────

/**
 * Builds a link whose target is the URL of a named route, written by the
 * router's `UrlGenerator` from the route's parameters and a query, so a
 * link always points where the route table says. The router refuses a
 * route it does not have, or a parameter that breaks its type, with its own
 * exceptions.
 *
 * Preconditions: a `UrlGenerator` of kariricode/router, such as
 * `RouteUrlGenerator`.
 *
 * Thread-safety: immutable; the generator's own.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Hateoas\Integration\RouteLinks;
 * use KaririCode\Router\Core\Generator\RouteUrlGenerator;
 * use KaririCode\Router\Core\RouteRegistry;
 *
 * $routes = new RouteRegistry();
 * $routes->get('/orders/{id:int}', 'ShowOrder', 'orders.show');
 * $links = new RouteLinks(new RouteUrlGenerator($routes));
 *
 * $self = $links->link('self', 'orders.show', ['id' => 7]);
 *
 * assert($self->rel === 'self' && $self->href === '/orders/7');
 * ```
 *
 * References: ADR-004; kariricode/router, `Contract\UrlGenerator`.
 *
 * @api
 */
final readonly class RouteLinks
{
    public function __construct(private UrlGenerator $urls) {}

    /**
     * @param array<string, string|int> $parameters the route's
     * @param array<string, string>     $query
     *
     * @throws UrlGenerationException when the router has no route of that name
     *                                (UnknownRouteNameException, 5021), or a parameter
     *                                is missing or breaks its type
     * @throws InvalidLinkException 4401 for a relation out of the rules, 4400 for a parameter that puts a segment "." or ".." in the path
     */
    public function link(string $rel, string $route, array $parameters = [], array $query = []): Link
    {
        $href = $this->urls->generate(routeName: $route, parameters: $parameters, query: $query);

        // kariricode/router writes "/.//" for a path that starts with "//", so that it names no host
        if (PathOfTemplate::dotSegments(str_starts_with($href, '/.//') ? substr($href, 2) : $href) > 0) {
            throw InvalidHrefException::leavesTheTemplate();
        }

        return new Link(rel: $rel, href: $href);
    }
}
