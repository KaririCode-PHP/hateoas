<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Render;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Core\Resource\ResourceCollection;
use KaririCode\Hateoas\Exception\HypermediaConfigurationException;
use KaririCode\Hateoas\Exception\InvalidMemberNameException;
use KaririCode\Hateoas\Exception\RepresentationException;
use KaririCode\Hateoas\Exception\UnrenderableLinkException;
use KaririCode\Hateoas\Exception\UnrenderableResourceException;

// ── Service: HalRenderer ─────────────────────────────────────────────
// A resource or a collection as HAL (application/hal+json).
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes the state as properties, the links in `_links` keyed by relation
 * (one link as an object, several as an array, in order), and the
 * embedded resources in `_embedded` (one as an object, a list as an
 * array, even of one). A collection's items go under its relation. The
 * renderer's CURIEs go in the `curies` of the top-level resource. The
 * result is an array for `json_encode()`; a resource with nothing to
 * write is refused, since HAL needs an object and an empty PHP array
 * encodes as `[]`.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Core\Render\HalRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 *
 * $order = new Resource(
 *     ['total' => 120.5],
 *     [new Link('self', '/orders/7')],
 *     ['customer' => new Resource(['name' => 'Ana'])],
 * );
 *
 * $document = (new HalRenderer())->render($order);
 * $body = json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
 *
 * assert($body === '{"total":120.5,"_links":{"self":{"href":"/orders/7"}},'
 *     . '"_embedded":{"customer":{"name":"Ana"}}}');
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Core\Render\HalRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 *
 * $order = new Resource(
 *     ['total' => 120.5],
 *     [new Link('self', '/orders/7')],
 *     ['customer' => new Resource(['name' => 'Ana'])],
 * );
 *
 * $body = json_encode((new HalRenderer())->render($order), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
 *
 * assert($body === '{"total":120.5,"_links":{"self":{"href":"/orders/7"}},'
 *     . '"_embedded":{"customer":{"name":"Ana"}}}');
 * ```
 *
 * References: draft-kelly-json-hal-11; ADR-003; SPEC-001 §5.1.
 *
 * @api
 */
final readonly class HalRenderer
{
    public const string MEDIA_TYPE = 'application/hal+json';

    /** @var list<Curie> */
    public array $curies;

    /**
     * @param list<Curie> $curies
     *
     * @throws HypermediaConfigurationException 4470 for something else than a list of Curie, or a name twice
     */
    public function __construct(array $curies = [])
    {
        $names = [];

        foreach (array_keys($curies) as $key) {
            $names[] = self::name($curies[$key]);
        }

        if (!array_is_list($curies)) {
            throw HypermediaConfigurationException::curiesNotAList();
        }

        $twice = array_keys(array_filter(array_count_values($names), static fn(int $count): bool => $count > 1));

        if ($twice !== []) {
            throw HypermediaConfigurationException::curieNamedTwice($twice[0]);
        }

        $this->curies = $curies;
    }

    private static function name(mixed $curie): string
    {
        return $curie instanceof Curie ? $curie->name : throw HypermediaConfigurationException::notACurie();
    }

    /**
     * @return array<string, mixed>
     *
     * @throws RepresentationException 4442 for a property HAL reserves, 4444 for a resource with nothing to write, 4440 for a link of the relation "curies"
     */
    public function render(Resource|ResourceCollection $resource): array
    {
        return $resource instanceof Resource ? $this->resource($resource, true) : $this->collection($resource);
    }

    /** @return array<string, mixed> */
    private function resource(Resource $resource, bool $top): array
    {
        $body = self::state($resource->state);
        $links = $this->links($resource->links, $top);
        $embedded = array_map(fn(Resource|array $embedded): array => is_array($embedded) ? array_map(fn(Resource $item): array => $this->resource($item, false), $embedded) : $this->resource($embedded, false), $resource->embedded);

        if ($links !== []) {
            $body['_links'] = $links;
        }

        if ($embedded !== []) {
            $body['_embedded'] = $embedded;
        }

        return $body === [] ? throw UnrenderableResourceException::emptyInHal() : $body;
    }

    /** @return array<string, mixed> */
    private function collection(ResourceCollection $collection): array
    {
        $body = self::state($collection->state);
        $links = $this->links($collection->links, true);

        if ($links !== []) {
            $body['_links'] = $links;
        }

        $body['_embedded'] = [$collection->rel => array_map(fn(Resource $item): array => $this->resource($item, false), $collection->items)];

        return $body;
    }

    /**
     * @param list<Link> $links
     *
     * @return array<string, mixed> by relation
     */
    private function links(array $links, bool $top): array
    {
        $grouped = [];

        foreach ($links as $link) {
            if ($link->rel === 'curies') {
                throw UnrenderableLinkException::curiesRelationInHal();
            }

            $grouped[$link->rel][] = self::link($link);
        }

        $rendered = array_map(static fn(array $group): array => count($group) === 1 ? $group[0] : $group, $grouped);

        if ($top && $this->curies !== []) {
            $rendered['curies'] = array_map(static fn(Curie $curie): array => ['name' => $curie->name, 'href' => $curie->href, 'templated' => true], $this->curies);
        }

        return $rendered;
    }

    /** @return array<string, string|true> */
    private static function link(Link $link): array
    {
        return array_filter([
            'href' => $link->href,
            'templated' => $link->templated ?: null,
            'type' => $link->type,
            'deprecation' => $link->deprecation,
            'name' => $link->name,
            'profile' => $link->profile,
            'title' => $link->title,
            'hreflang' => $link->hreflang,
        ], static fn(string|bool|null $value): bool => $value !== null);
    }

    /**
     * @param array<string, mixed> $state
     *
     * @return array<string, mixed>
     */
    private static function state(array $state): array
    {
        foreach (['_links', '_embedded'] as $reserved) {
            if (array_key_exists($reserved, $state)) {
                throw InvalidMemberNameException::reservedByHal($reserved);
            }
        }

        return $state;
    }
}
