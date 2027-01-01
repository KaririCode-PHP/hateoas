<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Read;

use ArrayObject;
use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Exception\HateoasException;
use KaririCode\Hateoas\Exception\InvalidLinkException;
use KaririCode\Hateoas\Exception\InvalidResourceException;
use KaririCode\Hateoas\Exception\MalformedDocumentException;

// ── Service: JsonApiReader ───────────────────────────────────────────
// Reads the resource objects of a JSON:API document as resources.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads a JSON:API 1.1 document, as json_decode gives it with associative
 * arrays, into the resources JsonApiRenderer writes: a resource object
 * becomes a Resource with its type and id, its attributes as state, its
 * links as Link, and each relationship as the resources it identifies,
 * embedded under the relationship's name; a relationship to nothing, or
 * with no data, is left out. An identified resource that the document
 * includes comes with its attributes and links, its own relationships as
 * identifiers only, so the result is a tree even when the document's
 * graph has cycles. A server reads a request document with it; a client
 * reads a response. Members the package does not model (meta, lid, the
 * jsonapi object) are ignored, as JSON:API lets a reader ignore what it
 * does not understand.
 *
 * Preconditions: the document is a decoded JSON object.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Hateoas\Core\Read\JsonApiReader;
 *
 * $content = '{"data":{"type":"orders","id":"7","attributes":{"total":120.5},
 *     "relationships":{"customer":{"data":{"type":"customers","id":"3"}}}}}';
 *
 * $order = (new JsonApiReader())->resource(json_decode($content, true, 64, JSON_THROW_ON_ERROR));
 *
 * assert($order->state['total'] === 120.5);
 * assert($order->embedded['customer']->id === '3');
 * ```
 *
 * References: JSON:API 1.1, "Top Level", "Resource Objects", "Resource
 * Identifier Objects", "Compound Documents", "Links"; ADR-009.
 *
 * @api
 */
final readonly class JsonApiReader
{
    /** The members a resource object holds that are no attributes (JSON:API 1.1, "Fields"). */
    private const array NOT_ATTRIBUTES = ['type', 'id', 'relationships', 'links'];

    /**
     * The resource object the document holds as its primary data.
     *
     * @param array<array-key, mixed> $document
     *
     * @throws HateoasException 4445 for a document without one resource object, or with one out of the rules
     */
    public function resource(array $document): Resource
    {
        $object = self::map($document['data'] ?? null);

        if ($object === null || $object === []) {
            throw MalformedDocumentException::noResourceObject();
        }

        return self::resourceObject(object: $object, included: self::included($document['included'] ?? []), built: new ArrayObject());
    }

    /**
     * The resource objects the document holds as its primary data, in
     * order.
     *
     * @param array<array-key, mixed> $document
     *
     * @return list<Resource>
     *
     * @throws HateoasException 4445 for a document without an array of resource objects, or with one out of the rules
     */
    public function resources(array $document): array
    {
        $data = self::list($document['data'] ?? null) ?? throw MalformedDocumentException::noResourceObjects();
        $included = self::included($document['included'] ?? []);
        $built = new ArrayObject();

        return array_map(static fn(int $key): Resource => self::resourceObject(object: self::resourceMap($data[$key]), included: $included, built: $built), array_keys($data));
    }

    /**
     * A JSON object as json_decode reads it with associative arrays: an
     * array that is not a list, or the empty one; null for anything else.
     *
     * @return array<array-key, mixed>|null
     */
    private static function map(mixed $value): ?array
    {
        return is_array($value) && ($value === [] || !array_is_list($value)) ? $value : null;
    }

    /** @return list<mixed>|null */
    private static function list(mixed $value): ?array
    {
        return is_array($value) && array_is_list($value) ? $value : null;
    }

    /**
     * A resource object outside the primary data: a JSON object with
     * members.
     *
     * @return array<array-key, mixed>
     *
     * @throws HateoasException 4445 for something else
     */
    private static function resourceMap(mixed $value): array
    {
        $object = self::map($value);

        return $object === null || $object === [] ? throw MalformedDocumentException::resourceObjectOutOfRules() : $object;
    }

    /**
     * The included resource objects, by type and id.
     *
     * @return array<string, array<array-key, mixed>>
     *
     * @throws HateoasException 4445 for something else than an array of resource objects, each type and id once
     */
    private static function included(mixed $included): array
    {
        $objects = self::list($included) ?? throw MalformedDocumentException::resourceObjectOutOfRules();
        $index = [];

        foreach (array_keys($objects) as $key) {
            $object = self::resourceMap($objects[$key]);
            $identity = self::key(type: $object['type'] ?? null, id: $object['id'] ?? null);

            if (isset($index[$identity])) {
                throw MalformedDocumentException::includedTwice();
            }

            $index[$identity] = $object;
        }

        return $index;
    }

    /**
     * @param array<array-key, mixed>                 $object
     * @param array<string, array<array-key, mixed>> $included
     * @param ArrayObject<string, Resource>|null     $built    see identified()
     *
     * @throws HateoasException 4445 for a resource object out of the rules
     */
    private static function resourceObject(array $object, array $included, ?ArrayObject $built): Resource
    {
        [$type, $id] = self::identity(type: $object['type'] ?? null, id: $object['id'] ?? null);
        $attributes = self::attributes($object['attributes'] ?? []);
        $embedded = self::relationships(relationships: $object['relationships'] ?? [], included: $included, built: $built);
        $links = self::links($object['links'] ?? []);

        if (array_intersect_key($attributes, self::map($object['relationships'] ?? null) ?? []) !== []) {
            throw MalformedDocumentException::fieldNamedTwice();
        }

        try {
            return new Resource(state: $attributes, links: $links, embedded: $embedded, type: $type, id: $id);
        } catch (InvalidResourceException) {
            throw MalformedDocumentException::resourceObjectOutOfRules();
        }
    }

    /**
     * @return array{string, ?string}
     *
     * @throws HateoasException 4445 for a type that is no string, or an id that is neither a string nor absent
     */
    private static function identity(mixed $type, mixed $id): array
    {
        return is_string($type) && ($id === null || is_string($id)) ? [$type, $id] : throw MalformedDocumentException::resourceObjectOutOfRules();
    }

    /**
     * @return array<string, mixed>
     *
     * @throws HateoasException 4445 for attributes that are no object, or that name a member JSON:API keeps apart
     */
    private static function attributes(mixed $attributes): array
    {
        $map = self::map($attributes) ?? throw MalformedDocumentException::resourceObjectOutOfRules();
        self::attributeNames($map);

        return $map;
    }

    /**
     * Refuses an attribute name that is a member JSON:API keeps apart, or
     * that is all digits: json_decode turns such a name into an integer
     * key, and a resource has no integer member names.
     *
     * @param array<array-key, mixed> $map
     *
     * @psalm-assert array<string, mixed> $map
     *
     * @phpstan-assert array<string, mixed> $map
     *
     * @throws HateoasException 4445 for such a name
     */
    private static function attributeNames(array $map): void
    {
        foreach (array_keys($map) as $name) {
            if (!is_string($name) || in_array(needle: $name, haystack: self::NOT_ATTRIBUTES, strict: true)) {
                throw MalformedDocumentException::resourceObjectOutOfRules();
            }
        }
    }

    /**
     * Each relationship with data, as the resources it identifies.
     *
     * @param array<string, array<array-key, mixed>> $included
     * @param ArrayObject<string, Resource>|null     $built    see identified()
     *
     * @return array<string, Resource|list<Resource>>
     *
     * @throws HateoasException 4445 for relationships out of the rules
     */
    private static function relationships(mixed $relationships, array $included, ?ArrayObject $built): array
    {
        $map = self::map($relationships) ?? throw MalformedDocumentException::resourceObjectOutOfRules();
        $embedded = [];

        foreach (array_keys($map) as $name) {
            $relationship = self::map($map[$name]) ?? throw MalformedDocumentException::linkageOutOfRules();
            $linkage = self::linkage(data: $relationship['data'] ?? null, included: $included, built: $built);

            if ($linkage !== null) {
                $embedded[self::relation($name)] = $linkage;
            }
        }

        return $embedded;
    }

    /** @throws HateoasException 4445 for a relationship name that cannot be a link relation */
    private static function relation(int|string $name): string
    {
        return is_string($name) && preg_match(Link::RELATION, $name) === 1 ? $name : throw MalformedDocumentException::linkageOutOfRules();
    }

    /**
     * The resources the data of one relationship identifies; null when
     * the data is null or absent.
     *
     * @param array<string, array<array-key, mixed>> $included
     * @param ArrayObject<string, Resource>|null     $built    see identified()
     *
     * @return Resource|list<Resource>|null
     *
     * @throws HateoasException 4445 for linkage out of the rules
     */
    private static function linkage(mixed $data, array $included, ?ArrayObject $built): Resource|array|null
    {
        $identifiers = self::list($data);

        return match (true) {
            $data === null => null,
            $identifiers !== null => array_map(static fn(mixed $identifier): Resource => self::identified(identifier: $identifier, included: $included, built: $built), $identifiers),
            default => self::identified(identifier: $data, included: $included, built: $built),
        };
    }

    /**
     * The resource an identifier names: the included resource object when
     * the document has it, with its own relationships as identifiers;
     * otherwise its type and id alone. Each included object is built once
     * and shared, so a document that names one many times costs one.
     *
     * @param array<string, array<array-key, mixed>> $included
     * @param ArrayObject<string, Resource>|null     $built    the included resources built so far; null leaves every identifier as it is
     *
     * @throws HateoasException 4445 for an identifier out of the rules
     */
    private static function identified(mixed $identifier, array $included, ?ArrayObject $built): Resource
    {
        [$type, $id] = self::identifier(self::map($identifier) ?? []);
        $key = $type . "\0" . $id;

        if ($built !== null && isset($included[$key])) {
            return $built[$key] ??= self::resourceObject(object: $included[$key], included: $included, built: null);
        }

        try {
            return new Resource(type: $type, id: $id);
        } catch (InvalidResourceException) {
            throw MalformedDocumentException::linkageOutOfRules();
        }
    }

    /**
     * @param array<array-key, mixed> $identifier
     *
     * @return array{string, string}
     *
     * @throws HateoasException 4445 for an identifier without a type and an id that are strings
     */
    private static function identifier(array $identifier): array
    {
        $type = self::text($identifier['type'] ?? null);
        $id = self::text($identifier['id'] ?? null);

        return $type !== null && $id !== null ? [$type, $id] : throw MalformedDocumentException::linkageOutOfRules();
    }

    /**
     * The links of a resource object; a link that is null does not exist.
     *
     * @return list<Link>
     *
     * @throws HateoasException 4445 for links out of the rules
     */
    private static function links(mixed $links): array
    {
        $map = self::map($links) ?? throw MalformedDocumentException::linkOutOfRules();
        $read = [];

        foreach (array_keys($map) as $rel) {
            if ($map[$rel] !== null) {
                $object = self::map($map[$rel]) ?? ['href' => $map[$rel]];
                $read[] = self::link(rel: $rel, href: $object['href'] ?? null, attributes: [$object['type'] ?? null, $object['title'] ?? null, $object['hreflang'] ?? null]);
            }
        }

        return $read;
    }

    /**
     * @param list<mixed> $attributes type, title and hreflang
     *
     * @throws HateoasException 4445 for a link that cannot be a Link
     */
    private static function link(int|string $rel, mixed $href, array $attributes): Link
    {
        if (!is_string($rel) || !is_string($href) || !array_all($attributes, static fn(mixed $value): bool => $value === null || is_string($value))) {
            throw MalformedDocumentException::linkOutOfRules();
        }

        try {
            return new Link(rel: $rel, href: $href, type: self::text($attributes[0] ?? null), title: self::text($attributes[1] ?? null), hreflang: self::text($attributes[2] ?? null));
        } catch (InvalidLinkException) {
            throw MalformedDocumentException::linkOutOfRules();
        }
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /** @throws HateoasException 4445 for an included resource object without type and id */
    private static function key(mixed $type, mixed $id): string
    {
        return is_string($type) && is_string($id) ? $type . "\0" . $id : throw MalformedDocumentException::resourceObjectOutOfRules();
    }
}
