<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Form;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Exception\InvalidFormException;
use KaririCode\Hateoas\Exception\InvalidLinkException;
use KaririCode\Hateoas\Exception\InvalidResourceException;

// ── Value: Template ──────────────────────────────────────────────────
// A state transition a client can take, and what it sends to take it.
// ─────────────────────────────────────────────────────────────────────

/**
 * A HAL-FORMS template: the request that follows a transition of the
 * resource, its HTTP method, the URI it goes to (the resource's self link
 * when null), the media type of its content (application/json when null),
 * a title, and the properties the client fills in. A client that reads it
 * does not need to know in advance how to change the resource: the
 * response tells it, the way an HTML form does.
 *
 * Preconditions: the method is an HTTP token; the properties a list of
 * Property, each name once; the target, the content type and the title
 * follow the rules of a Link's href, type and title.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Hateoas\Core\Form\Property;
 * use KaririCode\Hateoas\Core\Form\Template;
 * use KaririCode\Hateoas\Core\Render\HalFormsRenderer;
 * use KaririCode\Hateoas\Core\Resource\ResourceCollection;
 *
 * $place = new Template(
 *     'POST',
 *     [new Property('sku', required: true)],
 *     target: '/orders',
 *     title: 'Place an order',
 * );
 * $orders = new ResourceCollection('orders', templates: ['default' => $place]);
 *
 * $form = (new HalFormsRenderer())->render($orders)['_templates']['default'];
 *
 * assert($form['method'] === 'POST' && $form['target'] === '/orders');
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Form\Property;
 * use KaririCode\Hateoas\Core\Form\Template;
 * use KaririCode\Hateoas\Core\Render\HalFormsRenderer;
 * use KaririCode\Hateoas\Core\Resource\ResourceCollection;
 *
 * $place = new Template(
 *     'POST',
 *     [new Property('sku', required: true)],
 *     target: '/orders',
 *     title: 'Place an order',
 * );
 * $orders = new ResourceCollection('orders', templates: ['default' => $place]);
 *
 * $form = (new HalFormsRenderer())->render($orders)['_templates']['default'];
 *
 * assert($form['method'] === 'POST' && $form['target'] === '/orders');
 * ```
 *
 * References: HAL-FORMS §3.2 (contentType, method, properties, target,
 * title); RFC 9110 §9.1; ADR-008.
 *
 * @api
 */
final readonly class Template
{
    /** An HTTP method: a token (RFC 9110 §5.6.2, §9.1). */
    private const string METHOD = '/\A[!#$%&\'*+.^_`|~0-9A-Za-z-]+\z/';

    /**
     * @param list<Property> $properties
     *
     * @throws InvalidResourceException 4426 for a method that is not a token, or properties that are not a list of Property each name once
     * @throws InvalidLinkException 4400 for a target, 4402 for a content type or a title out of the rules of a link
     */
    public function __construct(
        public string $method,
        public array $properties = [],
        public ?string $target = null,
        public ?string $contentType = null,
        public ?string $title = null,
    ) {
        if (preg_match(self::METHOD, $method) !== 1) {
            throw InvalidFormException::methodNotAToken();
        }

        $names = [];

        foreach (array_keys($properties) as $key) {
            $names[] = self::name($properties[$key]);
        }

        if (!array_is_list($properties) || count(array_unique($names)) !== count($names)) {
            throw InvalidFormException::propertiesNotProperties();
        }

        new Link(rel: 'self', href: $target ?? '/', type: $contentType, title: $title);
    }

    /** @throws InvalidResourceException 4426 for something else than a Property */
    private static function name(mixed $property): string
    {
        return $property instanceof Property ? $property->name : throw InvalidFormException::propertiesNotProperties();
    }
}
