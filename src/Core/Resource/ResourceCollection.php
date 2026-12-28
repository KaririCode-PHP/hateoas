<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Resource;

use KaririCode\Hateoas\Core\Form\Template;
use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Exception\InvalidEmbeddedException;
use KaririCode\Hateoas\Exception\InvalidResourceException;

// ── Value: ResourceCollection ────────────────────────────────────────
// A list of resources, with the links and state of the list.
// ─────────────────────────────────────────────────────────────────────

/**
 * A page of a collection: its items, the links of the list (self, the
 * page links, a link to create an item), state about the list (a total),
 * and its forms, such as the one that creates an item, which HAL-FORMS
 * writes. HAL embeds the items under the relation the collection names;
 * JSON:API makes them the primary data and the state its `meta`.
 *
 * Preconditions: items are `Resource`; the relation names the items;
 * forms are `Template` keyed by name.
 *
 * Thread-safety: immutable; `withLinks()` returns a new collection.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Hateoas\Core\Pagination\Page;
 * use KaririCode\Hateoas\Core\Pagination\PageLinks;
 * use KaririCode\Hateoas\Core\Render\HalRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Core\Resource\ResourceCollection;
 *
 * $orders = new ResourceCollection(
 *     'orders',
 *     [new Resource(['total' => 120.5])],
 *     state: ['total' => 45],
 * );
 * $page = $orders->withLinks((new PageLinks())->links('/orders', [], new Page(1, 20, total: 45)));
 *
 * $document = (new HalRenderer())->render($page);
 *
 * assert($document['total'] === 45 && $document['_embedded']['orders'][0]['total'] === 120.5);
 * assert($document['_links']['next']['href'] === '/orders?page%5Bnumber%5D=2&page%5Bsize%5D=20');
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Pagination\Page;
 * use KaririCode\Hateoas\Core\Pagination\PageLinks;
 * use KaririCode\Hateoas\Core\Render\HalRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Core\Resource\ResourceCollection;
 *
 * $orders = new ResourceCollection(
 *     'orders',
 *     [new Resource(['total' => 120.5])],
 *     state: ['total' => 45],
 * );
 * $page = $orders->withLinks((new PageLinks())->links('/orders', [], new Page(1, 20, total: 45)));
 *
 * $document = (new HalRenderer())->render($page);
 *
 * assert($document['total'] === 45 && $document['_embedded']['orders'][0]['total'] === 120.5);
 * assert($document['_links']['next']['href'] === '/orders?page%5Bnumber%5D=2&page%5Bsize%5D=20');
 * ```
 *
 * References: ADR-001; ADR-008; SPEC-001 §2.
 *
 * @api
 */
final readonly class ResourceCollection
{
    /**
     * @param list<Resource>          $items
     * @param list<Link>              $links
     * @param array<string, mixed>    $state
     * @param array<string, Template> $templates the forms of the collection, by name, "default" first (HAL-FORMS)
     *
     * @throws InvalidResourceException 4421 for a relation or items, 4424 for links, 4420 for state, 4426 for forms out of the rules
     */
    public function __construct(
        public string $rel,
        public array $items = [],
        public array $links = [],
        public array $state = [],
        public array $templates = [],
    ) {
        if (preg_match(Link::RELATION, $rel) !== 1 || !array_is_list($items) || array_filter($items, static fn(mixed $item): bool => !$item instanceof Resource) !== []) {
            throw InvalidEmbeddedException::itemsNotResources();
        }

        Rules::links($links);
        Rules::state($state);

        if ($templates !== []) {
            Rules::templates($templates);
        }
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
        return new self(rel: $this->rel, items: $this->items, links: [...$this->links, ...$links], state: $this->state, templates: $this->templates);
    }
}
