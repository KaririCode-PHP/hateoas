<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Form;

use KaririCode\Hateoas\Exception\InvalidFormException;
use KaririCode\Hateoas\Exception\InvalidResourceException;

// ── Value: Property ──────────────────────────────────────────────────
// One field a client fills in to follow a form.
// ─────────────────────────────────────────────────────────────────────

/**
 * A property of a HAL-FORMS template: the name the request carries it
 * under and how a client asks for it, with the core attributes (`prompt`,
 * `readOnly`, `regex`, `required`, `templated`, `value`) and the
 * additional ones a client may use to render and check the input (`type`,
 * `placeholder`, `min`, `max`, `minLength`, `maxLength`, `step`). An
 * attribute left out is not written, and a client applies its default.
 *
 * Preconditions: a name of 1 to 256 characters of UTF-8 text without
 * control characters; texts without control characters; a type of
 * lower-case letters and "-"; min not above max, lengths of 0 or more
 * with minLength not above maxLength, a step above 0; finite numbers.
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
 * use KaririCode\Hateoas\Core\Resource\Resource;
 *
 * $email = new Property('email', prompt: 'E-mail', required: true, type: 'email', maxLength: 254);
 * $order = (new Resource(['status' => 'open']))
 *     ->withTemplate('default', new Template('PATCH', [$email]));
 *
 * $document = (new HalFormsRenderer())->render($order);
 *
 * assert($document['_templates']['default']['properties'][0] === [
 *     'name' => 'email', 'prompt' => 'E-mail', 'required' => true,
 *     'type' => 'email', 'maxLength' => 254,
 * ]);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Form\Property;
 * use KaririCode\Hateoas\Core\Form\Template;
 * use KaririCode\Hateoas\Core\Render\HalFormsRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 *
 * $email = new Property('email', prompt: 'E-mail', required: true, type: 'email', maxLength: 254);
 * $order = (new Resource(['status' => 'open']))
 *     ->withTemplate('default', new Template('PATCH', [$email]));
 *
 * $document = (new HalFormsRenderer())->render($order);
 *
 * assert($document['_templates']['default']['properties'][0] === [
 *     'name' => 'email', 'prompt' => 'E-mail', 'required' => true,
 *     'type' => 'email', 'maxLength' => 254,
 * ]);
 * ```
 *
 * References: HAL-FORMS §3.3 (core and additional property attributes);
 * HTML Living Standard, the input element (pattern, type); ADR-008.
 *
 * @api
 */
final readonly class Property
{
    /** A name: 1 to 256 characters of UTF-8 text without control characters. */
    private const string NAME = '/\A[^\x00-\x1F\x7F]{1,256}\z/u';

    /** A text: UTF-8 without control characters. */
    private const string TEXT = '/\A[^\x00-\x1F\x7F]*\z/u';

    /** An input type, such as "text", "email" or "datetime-local". */
    private const string TYPE = '/\A[a-z][a-z\-]{0,31}\z/';

    /**
     * @throws InvalidResourceException 4426 for a name, a text or a type out of the rules, or a range out of order
     */
    public function __construct(
        public string $name,
        public ?string $prompt = null,
        public bool $required = false,
        public bool $readOnly = false,
        public ?string $regex = null,
        public bool $templated = false,
        public ?string $value = null,
        public ?string $type = null,
        public ?string $placeholder = null,
        public int|float|null $min = null,
        public int|float|null $max = null,
        public ?int $minLength = null,
        public ?int $maxLength = null,
        public int|float|null $step = null,
    ) {
        if (preg_match(self::NAME, $name) !== 1) {
            throw InvalidFormException::propertyNameOutOfRules();
        }

        if (!self::texts([$prompt, $regex, $value, $placeholder]) || ($type !== null && preg_match(self::TYPE, $type) !== 1)) {
            throw InvalidFormException::propertyTextOutOfRules();
        }

        if (!self::ordered(least: $min, most: $max) || !self::lengths(least: $minLength, most: $maxLength) || ($step !== null && !(is_finite($step) && $step > 0))) {
            throw InvalidFormException::rangeOutOfOrder();
        }
    }

    /** @param list<?string> $texts */
    private static function texts(array $texts): bool
    {
        return array_all($texts, static fn(?string $text): bool => $text === null || preg_match(self::TEXT, $text) === 1);
    }

    private static function ordered(int|float|null $least, int|float|null $most): bool
    {
        $finite = array_all([$least, $most], static fn(int|float|null $bound): bool => $bound === null || is_finite($bound));

        return $finite && ($least === null || $most === null || $least <= $most);
    }

    private static function lengths(?int $least, ?int $most): bool
    {
        return ($least === null || $least >= 0) && ($most === null || $most >= 0) && self::ordered(least: $least, most: $most);
    }
}
