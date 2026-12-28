<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Render;

use KaririCode\Hateoas\Core\Form\Property;
use KaririCode\Hateoas\Core\Form\Template;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Core\Resource\ResourceCollection;
use KaririCode\Hateoas\Exception\InvalidMemberNameException;
use KaririCode\Hateoas\Exception\RepresentationException;

// ── Service: HalFormsRenderer ────────────────────────────────────────
// Writes a resource as HAL with its forms: HAL-FORMS.
// ─────────────────────────────────────────────────────────────────────

/**
 * Renders a resource or a collection as a HAL-FORMS document
 * (`application/prs.hal-forms+json`): the HAL document HalRenderer writes,
 * with the forms of the resource under `_templates`, each with its method,
 * target, content type, title and properties. A client learns from the
 * response how to change the resource, not from a document agreed out of
 * band. HAL-FORMS places `_templates` at the root, so the forms of
 * embedded resources are not written. HAL-FORMS makes `_templates` a
 * required member, and a client ignores a HAL-FORMS document without it:
 * a resource without forms is written as plain HAL, and mediaType() names
 * it application/hal+json.
 *
 * Preconditions: the state names no `_templates`, which HAL-FORMS
 * reserves; HalRenderer's preconditions.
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
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Core\Render\HalFormsRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 *
 * $order = (new Resource(['status' => 'open'], [new Link('self', '/orders/7')]))
 *     ->withTemplate('default', new Template('PATCH', [new Property('status', required: true)]));
 * $renderer = new HalFormsRenderer();
 *
 * $document = $renderer->render($order);
 *
 * assert($document['_templates']['default']['method'] === 'PATCH');
 * assert($renderer->mediaType($order) === 'application/prs.hal-forms+json');
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Form\Property;
 * use KaririCode\Hateoas\Core\Form\Template;
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Core\Render\HalFormsRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 *
 * $order = (new Resource(['status' => 'open'], [new Link('self', '/orders/7')]))
 *     ->withTemplate('default', new Template('PATCH', [new Property('status', required: true)]));
 * $renderer = new HalFormsRenderer();
 *
 * $document = $renderer->render($order);
 *
 * assert($document['_templates']['default']['method'] === 'PATCH');
 * assert($renderer->mediaType($order) === 'application/prs.hal-forms+json');
 * ```
 *
 * References: HAL-FORMS §2, §3, §3.2, §3.3; draft-kelly-json-hal-11; ADR-008.
 *
 * @api
 */
final readonly class HalFormsRenderer
{
    public const string MEDIA_TYPE = 'application/prs.hal-forms+json';

    public function __construct(private HalRenderer $hal = new HalRenderer()) {}

    /**
     * @return array<string, mixed>
     *
     * @throws RepresentationException 4442 for a property HAL or HAL-FORMS reserves, and HalRenderer's
     */
    public function render(Resource|ResourceCollection $resource): array
    {
        if (array_key_exists('_templates', $resource->state)) {
            throw InvalidMemberNameException::reservedByHalForms('_templates');
        }

        $document = $this->hal->render($resource);

        if ($resource->templates !== []) {
            $document['_templates'] = array_map(self::template(...), $resource->templates);
        }

        return $document;
    }

    /**
     * The media type of what render() writes for $resource:
     * application/prs.hal-forms+json when it has forms,
     * application/hal+json when it has none.
     */
    public function mediaType(Resource|ResourceCollection $resource): string
    {
        return $resource->templates === [] ? HalRenderer::MEDIA_TYPE : self::MEDIA_TYPE;
    }

    /** @return array<string, string|list<array<string, string|int|float|bool>>> */
    private static function template(Template $template): array
    {
        return array_filter([
            'title' => $template->title,
            'method' => $template->method,
            'contentType' => $template->contentType,
            'target' => $template->target,
            'properties' => array_map(self::property(...), $template->properties),
        ], static fn(string|array|null $attribute): bool => $attribute !== null);
    }

    /** @return array<string, string|int|float|bool> the name, and each attribute that differs from its default */
    private static function property(Property $property): array
    {
        return array_filter([
            'name' => $property->name,
            'prompt' => $property->prompt,
            'required' => $property->required ?: null,
            'readOnly' => $property->readOnly ?: null,
            'regex' => $property->regex,
            'templated' => $property->templated ?: null,
            'value' => $property->value,
            'type' => $property->type,
            'placeholder' => $property->placeholder,
            'min' => $property->min,
            'max' => $property->max,
            'minLength' => $property->minLength,
            'maxLength' => $property->maxLength,
            'step' => $property->step,
        ], static fn(string|int|float|bool|null $attribute): bool => $attribute !== null);
    }
}
