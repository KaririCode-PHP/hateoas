<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ProtocolException;

// ── Exception: MalformedDocumentException ────────────────────────────
// A JSON:API document that does not read as one (code 4445).
// ─────────────────────────────────────────────────────────────────────

/**
 * A JSON:API document read against the rules of JSON:API 1.1 and of this
 * package's resources: no primary data of the shape asked for, a resource
 * object without a type or with members out of their rules, a relationship
 * whose linkage is not resource identifiers, or a link that cannot be a
 * Link. The sender fixes the document, so the family is Protocol: a server
 * answers 400, a client treats the response as broken.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Protocol failure, code HA_4445
 * (HateoasCode::MalformedDocument). Its private constructor fixes the code;
 * each named constructor states one rule. It implements HateoasException.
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
 * use KaririCode\Hateoas\Core\Read\JsonApiReader;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\MalformedDocumentException;
 *
 * try {
 *     (new JsonApiReader())->resource(['data' => ['attributes' => []]]);
 * } catch (MalformedDocumentException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::MalformedDocument);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Read\JsonApiReader;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\MalformedDocumentException;
 *
 * try {
 *     (new JsonApiReader())->resource(['data' => ['attributes' => []]]);
 * } catch (MalformedDocumentException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::MalformedDocument);
 * ```
 *
 * References: JSON:API 1.1, "Document Structure", "Resource Objects",
 * "Relationships", "Links"; ADR-009; KaririCode Specification 4.8.1 §8.4;
 * ADR-005, ADR-006.
 *
 * @api
 */
final class MalformedDocumentException extends ProtocolException implements HateoasException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::MalformedDocument, message: $message);
    }

    public static function noResourceObject(): self
    {
        return new self('A JSON:API document has a "data" member that holds a resource object.');
    }

    public static function noResourceObjects(): self
    {
        return new self('A JSON:API document has a "data" member that holds an array of resource objects.');
    }

    public static function resourceObjectOutOfRules(): self
    {
        return new self('A JSON:API resource object has a "type", an "id" when it has one, "attributes" and "relationships" as objects, and attributes that are no "type", "id", "relationships" or "links".');
    }

    public static function linkageOutOfRules(): self
    {
        return new self('A JSON:API relationship is an object whose "data", when given, is null, a resource identifier or an array of them, under a name that can be a link relation.');
    }

    public static function linkOutOfRules(): self
    {
        return new self('A JSON:API link is a URI or an object with an "href", under a name that can be a link relation.');
    }
}
