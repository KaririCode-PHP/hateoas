<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Hateoas\Enum\JsonApiObject;

// ── Exception: InvalidMemberNameException ────────────────────────────
// A member name the format forbids or reserves (code 4442).
// ─────────────────────────────────────────────────────────────────────

/**
 * A member name a representation forbids or reserves: a JSON:API member
 * name out of its grammar, a name used twice in the namespace of a
 * resource, an attribute "type" or "id" that is not the identity, a HAL
 * property "_links" or "_embedded".
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4442
 * (HateoasCode::InvalidMemberName). Its private constructor fixes the
 * code; each named constructor states one rule. It implements
 * RepresentationException, so a catch of that name takes it with the other
 * failures of its block.
 *
 * Preconditions: built only by its named constructors; a message states
 * the rule and never repeats a value it was given (E-047).
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Hateoas\Core\Render\HalRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Exception\InvalidMemberNameException;
 *
 * try {
 *     (new HalRenderer())->render(new Resource(['_links' => []]));
 * } catch (InvalidMemberNameException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->member === '_links');
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Render\HalRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Exception\InvalidMemberNameException;
 *
 * try {
 *     (new HalRenderer())->render(new Resource(['_links' => []]));
 * } catch (InvalidMemberNameException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->member === '_links');
 * ```
 *
 * References: ADR-003; JSON:API 1.1 §7.2.2, §9.1; HAL §4; KaririCode
 * Specification 4.8.1 §8.4; ADR-005, ADR-006.
 *
 * @api
 */
final class InvalidMemberNameException extends ConfigurationBase implements RepresentationException
{
    /** The JSON:API object of the member; null for a HAL resource or the namespace of a resource. */
    public private(set) ?JsonApiObject $object = null;

    /** The member name that was refused. */
    public private(set) string $member = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::InvalidMemberName, message: $message);
    }

    public static function notAMemberName(JsonApiObject $object, string $member): self
    {
        $failure = new self('A member name of the ' . $object->label() . ' is letters, digits and characters beyond ASCII, with "-", "_" or spaces inside.');
        $failure->object = $object;
        $failure->member = $member;

        return $failure;
    }

    public static function relationNotAMemberName(JsonApiObject $object, string $member): self
    {
        $failure = new self('A relation in the ' . $object->label() . ' is one JSON:API can name a member with, such as "self" or "next": letters, digits and characters beyond ASCII, with "-", "_" or spaces inside.');
        $failure->object = $object;
        $failure->member = $member;

        return $failure;
    }

    public static function sharedNamespace(string $member): self
    {
        $failure = new self('A member name of a JSON:API resource is used once among the attributes, the relationships, "type" and "id", which share one namespace.');
        $failure->member = $member;

        return $failure;
    }

    public static function identityAttribute(string $member): self
    {
        $failure = new self('A JSON:API attribute is not "type" or "id", unless it holds the identity of the resource.');
        $failure->member = $member;

        return $failure;
    }

    public static function reservedByHal(string $member): self
    {
        $failure = new self('A property of a HAL resource is not "_links" or "_embedded", which HAL reserves.');
        $failure->member = $member;

        return $failure;
    }

    public static function reservedByHalForms(string $member): self
    {
        $failure = new self('A property of a HAL-FORMS document is not "_templates", which HAL-FORMS reserves.');
        $failure->member = $member;

        return $failure;
    }
}
