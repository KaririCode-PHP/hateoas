<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidPageException ──────────────────────────────────
// A page out of range (code 4423).
// ─────────────────────────────────────────────────────────────────────

/**
 * A page whose number or size is below 1 or whose total is below 0, or
 * that knows both or neither of its total and whether more pages follow.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4423
 * (HateoasCode::InvalidPage). Its private constructor fixes the code; each
 * named constructor states one rule. It implements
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
 * ```php
 * use KaririCode\Hateoas\Core\Pagination\Page;
 * use KaririCode\Hateoas\Exception\InvalidPageException;
 *
 * try {
 *     new Page(number: 0, size: 20, total: 95);
 * } catch (InvalidPageException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->number === 0);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Pagination\Page;
 * use KaririCode\Hateoas\Exception\InvalidPageException;
 *
 * try {
 *     new Page(number: 0, size: 20, total: 95);
 * } catch (InvalidPageException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->number === 0);
 * ```
 *
 * References: ADR-003; RFC 8288 §2.1.1 (first, prev, next, last);
 * KaririCode Specification 4.8.1 §8.4; ADR-005, ADR-006.
 *
 * @api
 */
final class InvalidPageException extends ConfigurationBase implements InvalidResourceException
{
    /** The number that was refused; 0 when the rule is not about it. */
    public private(set) int $number = 0;

    /** The size that was refused; 0 when the rule is not about it. */
    public private(set) int $size = 0;

    /** The total that was refused; 0 when the rule is not about it. */
    public private(set) int $total = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::InvalidPage, message: $message);
    }

    public static function numberBelowOne(int $number): self
    {
        $failure = new self('The number of a page is 1 or more.');
        $failure->number = $number;

        return $failure;
    }

    public static function sizeBelowOne(int $size): self
    {
        $failure = new self('The size of a page is 1 or more.');
        $failure->size = $size;

        return $failure;
    }

    public static function totalBelowZero(int $total): self
    {
        $failure = new self('The total of a page is 0 or more.');
        $failure->total = $total;

        return $failure;
    }

    public static function extentAmbiguous(): self
    {
        return new self('A page knows its total or whether more pages follow: one of the two.');
    }
}
