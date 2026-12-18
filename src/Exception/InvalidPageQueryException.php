<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: InvalidPageQueryException ─────────────────────────────
// A query of the request page links cannot keep (code 4425).
// ─────────────────────────────────────────────────────────────────────

/**
 * A query of the request that page links cannot carry: arrays nested more
 * than 8 levels deep, or a value other than a text, a number, a boolean or
 * null. The client sent the query, so the failure is a kariricode/contract
 * Validation failure and an API answers it with 422.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Validation failure, code HA_4425
 * (HateoasCode::InvalidPageQuery). Its private constructor fixes the code;
 * each named constructor states one rule. It implements
 * InvalidResourceException, so a catch of that name takes it with the
 * other failures of its block.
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
 *     $pageLinks->links('/orders', $request->getQueryParams(), $page);   // a query nested 9 levels deep: InvalidPageQueryException HA_4425
 *
 * References: ADR-003; RFC 3986 §3.4; KaririCode Specification 4.8.1 §8.4;
 * ADR-005, ADR-006.
 *
 * @api
 */
final class InvalidPageQueryException extends ValidationException implements InvalidResourceException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::InvalidPageQuery, message: $message);
    }

    public static function nestedTooDeep(): self
    {
        return new self('The query of a page nests arrays at most 8 levels deep.');
    }

    public static function notAQueryValue(): self
    {
        return new self('The query of a page holds only texts, numbers, booleans, null and arrays of them.');
    }
}
