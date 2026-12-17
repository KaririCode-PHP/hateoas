<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Resource;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Exception\InvalidResourceException;

// ── Value: ResourceCollection ────────────────────────────────────────
// A list of resources, with the links and state of the list.
// ─────────────────────────────────────────────────────────────────────

/**
 * A page of a collection: its items, the links of the list (self, the
 * page links, a link to create an item), and state about the list (a
 * total). HAL embeds the items under the relation the collection names;
 * JSON:API makes them the primary data and the state its `meta`.
 *
 * Preconditions: items are `Resource`; the relation names the items.
 *
 * Thread-safety: immutable; `withLinks()` returns a new collection.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $page = new ResourceCollection('orders', $orders, (new PageLinks())->links('/orders', $_GET, $position), ['total' => 145]);
 *
 * References: ADR-001; SPEC-001 §2.
 *
 * @api
 */
final readonly class ResourceCollection
{
    /**
     * @param list<Resource>       $items
     * @param list<Link>           $links
     * @param array<string, mixed> $state
     *
     * @throws InvalidResourceException 4421 for a relation or items, 4424 for links, 4420 for state out of the rules
     */
    public function __construct(
        public string $rel,
        public array $items = [],
        public array $links = [],
        public array $state = [],
    ) {
        if (preg_match(Link::RELATION, $rel) !== 1 || !array_is_list($items) || array_filter($items, static fn(mixed $item): bool => !$item instanceof Resource) !== []) {
            throw InvalidResourceException::invalidEmbedded('of a collection are a list of Resource, named by a link relation');
        }

        Rules::links($links);
        Rules::state($state);
    }

    /**
     * The collection with more links, after its own.
     *
     * @param list<Link> $links
     *
     * @throws InvalidResourceException 4424 for something else than a list of Link
     */
    public function withLinks(array $links): self
    {
        return new self(rel: $this->rel, items: $this->items, links: [...$this->links, ...$links], state: $this->state);
    }
}
