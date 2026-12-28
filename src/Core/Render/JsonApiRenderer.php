<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Render;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Core\Resource\ResourceCollection;
use KaririCode\Hateoas\Enum\JsonApiObject;
use KaririCode\Hateoas\Exception\ConflictingResourceException;
use KaririCode\Hateoas\Exception\InvalidMemberNameException;
use KaririCode\Hateoas\Exception\MissingIdentityException;
use KaririCode\Hateoas\Exception\RepresentationException;
use KaririCode\Hateoas\Exception\UnrenderableLinkException;

// ── Service: JsonApiRenderer ─────────────────────────────────────────
// A resource or a collection as a JSON:API 1.1 document.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes a top-level document: `data` is the resource object, or the list
 * of a collection's items; every embedded resource becomes a relationship
 * of its holder, by resource identifier, and a resource object in
 * `included`, once per type and id; a collection's links become the
 * document's `links` and its state its `meta`. A resource object carries
 * `type`, `id`, its state as `attributes` (an `id` or a `type` in the
 * state set aside when it holds the identity, refused when it holds
 * something else), its relationships and its own links. Every resource
 * needs a type and an id; member names follow JSON:API's rules, inside
 * attribute values too; a links object takes one link per relation and no
 * template. HAL-only attributes of a link (`name`, `profile`,
 * `deprecation`) are left out.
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
 * use KaririCode\Hateoas\Core\Render\JsonApiRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 *
 * $customer = new Resource(['name' => 'Ana'], type: 'customers', id: '3');
 * $order = new Resource(['total' => 120.5], type: 'orders', id: '7');
 * $order = $order->withEmbedded('customer', $customer);
 *
 * $document = (new JsonApiRenderer())->render($order);
 *
 * assert($document['data']['relationships']['customer']['data']['id'] === '3');
 * assert($document['included'][0]['attributes'] === ['name' => 'Ana']);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Render\JsonApiRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 *
 * $customer = new Resource(['name' => 'Ana'], type: 'customers', id: '3');
 * $order = new Resource(['total' => 120.5], embedded: ['customer' => $customer], type: 'orders', id: '7');
 *
 * $document = (new JsonApiRenderer())->render($order);
 *
 * assert($document['data']['relationships']['customer']['data']['id'] === '3');
 * assert($document['included'][0]['attributes'] === ['name' => 'Ana']);
 * ```
 *
 * References: JSON:API 1.1, "Document Structure"; ADR-003; SPEC-001 §5.2.
 *
 * @api
 */
final readonly class JsonApiRenderer
{
    public const string MEDIA_TYPE = 'application/vnd.api+json';

    private const array IDENTITY = ['type' => true, 'id' => true];

    /** JSON:API 1.1 member names: allowed characters, starting and ending with a globally allowed one. */
    private const string MEMBER = '/\A[A-Za-z0-9\x{80}-\x{10FFFF}](?:[A-Za-z0-9\x{80}-\x{10FFFF}_\- ]*[A-Za-z0-9\x{80}-\x{10FFFF}])?\z/u';

    /**
     * @return array<string, mixed>
     *
     * @throws RepresentationException 4441 for a resource without type or id, 4442 for a member name out of the rules, 4440 for a link a links object cannot hold, 4443 for two resources with one identity
     */
    public function render(Resource|ResourceCollection $resource): array
    {
        $primary = $resource instanceof Resource ? [$resource] : $resource->items;
        $data = array_map($this->resource(...), $primary);
        $document = ['jsonapi' => ['version' => '1.1'], 'data' => $resource instanceof Resource ? $data[0] : $data];
        $included = $this->included($primary, $data);

        if ($included !== []) {
            $document['included'] = $included;
        }

        return $resource instanceof Resource ? $document : $this->collection($document, $resource);
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array<string, mixed>
     */
    private function collection(array $document, ResourceCollection $collection): array
    {
        $links = $this->links($collection->links, JsonApiObject::DocumentLinks);

        if ($links !== []) {
            $document['links'] = $links;
        }

        if ($collection->state !== []) {
            self::names(members: $collection->state, where: JsonApiObject::Meta);
            $document['meta'] = $collection->state;
        }

        return $document;
    }

    /** @return array<string, mixed> */
    private function resource(Resource $resource): array
    {
        $attributes = self::attributes($resource);
        $relationships = array_map(static fn(Resource|array $embedded): array => ['data' => is_array($embedded) ? array_map(self::identifier(...), $embedded) : self::identifier($embedded)], $resource->embedded);
        self::names(members: $attributes, where: JsonApiObject::Attributes);
        self::names(members: $relationships, where: JsonApiObject::Relationships);
        self::nested($attributes);

        $shared = array_keys(array_intersect_key($attributes, $relationships) + array_intersect_key($relationships, self::IDENTITY));

        if ($shared !== []) {
            throw InvalidMemberNameException::sharedNamespace($shared[0]);
        }

        return array_filter([
            ...self::identifier($resource),
            'attributes' => $attributes === [] ? null : $attributes,
            'relationships' => $relationships === [] ? null : $relationships,
            'links' => $this->links($resource->links, JsonApiObject::ResourceLinks) ?: null,
        ], static fn(mixed $member): bool => $member !== null);
    }

    /**
     * Every embedded resource, breadth first, once per type and id, primary data aside.
     *
     * @param list<Resource>             $primary
     * @param list<array<string, mixed>> $data
     *
     * @return list<array<string, mixed>>
     */
    private function included(array $primary, array $data): array
    {
        $seen = [];

        foreach ($data as $object) {
            $seen[self::key($object)] = $object;
        }

        $included = [];
        $pending = $primary;

        for ($next = 0; $next < count($pending); ++$next) {
            foreach (self::embedded($pending[$next]) as $resource) {
                $object = $this->resource($resource);
                $key = self::key($object);
                $known = $seen[$key] ?? null;

                if ($known === null) {
                    $seen[$key] = $object;
                    $included[] = $object;
                    $pending[] = $resource;
                } elseif ($known !== $object) {
                    throw ConflictingResourceException::sameTypeAndId();
                }
            }
        }

        return $included;
    }

    /**
     * @param list<Link> $links
     *
     * @return array<string, string|array<string, string>>
     */
    private function links(array $links, JsonApiObject $where): array
    {
        $rendered = [];

        foreach ($links as $link) {
            if ($link->templated) {
                throw UnrenderableLinkException::templateInJsonApi();
            }

            if (isset($rendered[$link->rel])) {
                throw UnrenderableLinkException::relationRepeatedInJsonApi($link->rel);
            }

            if (preg_match(self::MEMBER, $link->rel) !== 1) {
                throw InvalidMemberNameException::relationNotAMemberName(object: $where, member: $link->rel);
            }

            $rendered[$link->rel] = self::link($link);
        }

        return $rendered;
    }

    /** @return string|array<string, string> the href alone, or a link object when the link has a title, a type or a language */
    private static function link(Link $link): string|array
    {
        $object = array_filter(['href' => $link->href, 'title' => $link->title, 'type' => $link->type, 'hreflang' => $link->hreflang], static fn(?string $value): bool => $value !== null);

        return count($object) === 1 ? $link->href : $object;
    }

    /**
     * The state of a resource as its attributes: "type" and "id" set aside
     * when they hold the identity of the resource, refused when they hold
     * something else, since JSON:API names no attribute so (JSON:API 1.1
     * §7.2.2).
     *
     * @return array<string, mixed>
     *
     * @throws RepresentationException 4442 for a "type" or an "id" in the state that is not the identity
     */
    private static function attributes(Resource $resource): array
    {
        $identity = ['type' => $resource->type, 'id' => $resource->id];

        foreach (array_intersect_key($resource->state, self::IDENTITY) as $member => $value) {
            if (!(is_string($value) || is_int($value)) || (string) $value !== $identity[$member]) {
                throw InvalidMemberNameException::identityAttribute($member);
            }
        }

        return array_diff_key($resource->state, self::IDENTITY);
    }

    /**
     * @return array{type: string, id: string}
     */
    private static function identifier(Resource $resource): array
    {
        if ($resource->type === null || $resource->id === null) {
            throw MissingIdentityException::inJsonApi();
        }

        return ['type' => $resource->type, 'id' => $resource->id];
    }

    /**
     * @return list<Resource>
     */
    private static function embedded(Resource $resource): array
    {
        $resources = [];

        foreach ($resource->embedded as $embedded) {
            array_push($resources, ...(is_array($embedded) ? $embedded : [$embedded]));
        }

        return $resources;
    }

    /** @param array<string, mixed> $object */
    private static function key(array $object): string
    {
        return json_encode([$object['type'] ?? null, $object['id'] ?? null], JSON_THROW_ON_ERROR);
    }

    /** @param array<array-key, mixed> $members */
    private static function names(array $members, JsonApiObject $where): void
    {
        foreach (array_keys($members) as $name) {
            if (preg_match(self::MEMBER, (string) $name) !== 1) {
                throw InvalidMemberNameException::notAMemberName(object: $where, member: (string) $name);
            }
        }
    }

    /**
     * The objects inside attribute values, at any depth: their member names
     * are implementation-defined, so they follow the rules too (JSON:API 1.1,
     * "Member Names").
     *
     * @param array<array-key, mixed> $values
     *
     * @throws RepresentationException 4442 for a member name out of the rules
     */
    private static function nested(array $values): void
    {
        foreach ($values as $value) {
            if (!is_array($value)) {
                continue;
            }

            if (!array_is_list($value)) {
                self::names(members: $value, where: JsonApiObject::Attributes);
            }

            self::nested($value);
        }
    }
}
