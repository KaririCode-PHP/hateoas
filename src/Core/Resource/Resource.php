<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Resource;

use KaririCode\Hateoas\Core\Form\Template;
use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Exception\InvalidEmbeddedException;
use KaririCode\Hateoas\Exception\InvalidIdentityException;
use KaririCode\Hateoas\Exception\InvalidResourceException;

// ── Value: Resource ──────────────────────────────────────────────────
// A representation of one resource: state, links and embedded resources.
// ─────────────────────────────────────────────────────────────────────

/**
 * What a response says about one resource, whatever the format: its state
 * (properties JSON encodes, already normalized by the application), the
 * links a client can follow from it, the resources embedded with it by
 * relation, for JSON:API its type and id, and the forms a client fills in
 * to change it, which HAL-FORMS writes. Values are checked when the
 * resource is built; a renderer checks only what its own format adds.
 *
 * Preconditions: state holds plain values (Rules); links are `Link`;
 * embedded resources are keyed by a link relation; forms are `Template`
 * keyed by name.
 *
 * Thread-safety: immutable; `with…()` returns a new resource.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 *
 * $order = (new Resource(['total' => 120.5], type: 'orders', id: '7'))
 *     ->withLink(new Link('self', '/orders/7'))
 *     ->withEmbedded('customer', new Resource(['name' => 'Ana'], type: 'customers', id: '3'));
 *
 * assert($order->linksTo('self')[0]->href === '/orders/7');
 * assert($order->embedded['customer']->state === ['name' => 'Ana']);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 *
 * $order = (new Resource(['total' => 120.5], type: 'orders', id: '7'))
 *     ->withLink(new Link('self', '/orders/7'))
 *     ->withEmbedded('customer', new Resource(['name' => 'Ana'], type: 'customers', id: '3'));
 *
 * assert($order->linksTo('self')[0]->href === '/orders/7');
 * assert($order->embedded['customer']->state === ['name' => 'Ana']);
 * ```
 *
 * References: ADR-001; ADR-008; SPEC-001 §2.
 *
 * @api
 */
final readonly class Resource
{
    /** A JSON:API type: letters and digits, with "-" or "_" inside, up to 128 characters. */
    private const string TYPE = '/\A[A-Za-z0-9](?:[A-Za-z0-9_\-]{0,126}[A-Za-z0-9])?\z/';

    /** An id: 1 to 1024 characters of UTF-8 text without control characters. */
    private const string ID = '/\A[^\x00-\x1F\x7F]{1,1024}\z/u';

    /**
     * @param array<string, mixed>                   $state
     * @param list<Link>                             $links
     * @param array<string, Resource|list<Resource>> $embedded  by link relation
     * @param array<string, Template>                $templates the forms of the resource, by name, "default" first (HAL-FORMS)
     *
     * @throws InvalidResourceException 4420 for state, 4424 for links, 4421 for embedded resources, 4422 for an identity, 4426 for forms out of the rules
     */
    public function __construct(
        public array $state = [],
        public array $links = [],
        public array $embedded = [],
        public ?string $type = null,
        public ?string $id = null,
        public array $templates = [],
    ) {
        Rules::state($state);
        Rules::links($links);

        if ($templates !== []) {
            Rules::templates($templates);
        }
        self::checkEmbedded($embedded);

        if ($type !== null && preg_match(self::TYPE, $type) !== 1) {
            throw InvalidIdentityException::invalidType();
        }

        if ($id !== null && preg_match(self::ID, $id) !== 1) {
            throw InvalidIdentityException::invalidId();
        }

        if ($id !== null && $type === null) {
            throw InvalidIdentityException::idWithoutType();
        }
    }

    /** The resource with one more link. */
    public function withLink(Link $link): self
    {
        return new self(state: $this->state, links: [...$this->links, $link], embedded: $this->embedded, type: $this->type, id: $this->id, templates: $this->templates);
    }

    /**
     * The resource with one more form, or with the form of that name
     * replaced.
     *
     * @throws InvalidResourceException 4426 for a name out of the rules
     */
    public function withTemplate(string $name, Template $template): self
    {
        return new self(state: $this->state, links: $this->links, embedded: $this->embedded, type: $this->type, id: $this->id, templates: [...$this->templates, $name => $template]);
    }

    /**
     * The resource with $resources embedded under the relation, in place of any before.
     *
     * @param Resource|list<Resource> $resources
     *
     * @throws InvalidResourceException 4421 for a relation or resources out of the rules
     */
    public function withEmbedded(string $rel, self|array $resources): self
    {
        return new self(state: $this->state, links: $this->links, embedded: [...$this->embedded, $rel => $resources], type: $this->type, id: $this->id, templates: $this->templates);
    }

    /**
     * The links of one relation, in order.
     *
     * @return list<Link>
     */
    public function linksTo(string $rel): array
    {
        return array_values(array_filter($this->links, static fn(Link $link): bool => $link->rel === $rel));
    }

    /** @param array<array-key, mixed> $embedded */
    private static function checkEmbedded(array $embedded): void
    {
        foreach (array_keys($embedded) as $rel) {
            if (!is_string($rel) || preg_match(Link::RELATION, $rel) !== 1 || !self::resources($embedded[$rel])) {
                throw InvalidEmbeddedException::notRelationsToResources();
            }
        }
    }

    private static function resources(mixed $resources): bool
    {
        return $resources instanceof self
            || (is_array($resources) && array_is_list($resources) && array_filter($resources, static fn(mixed $item): bool => !$item instanceof self) === []);
    }
}
