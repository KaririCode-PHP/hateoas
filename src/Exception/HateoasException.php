<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

// ── Exception: HateoasException ──────────────────────────────────────
// The marker every exception of the package implements.
// ─────────────────────────────────────────────────────────────────────

/**
 * Catches every failure of the package in one place, whichever family of
 * kariricode/exception it belongs to, with its `HateoasCode`.
 *
 * Preconditions: none.
 *
 * Thread-safety: an interface.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\HateoasException;
 *
 * try {
 *     new Link('self', 'javascript:alert(1)');
 * } catch (HateoasException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidHref);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\HateoasException;
 *
 * try {
 *     new Link('self', 'javascript:alert(1)');
 * } catch (HateoasException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidHref);
 * ```
 *
 * References: ADR-005.
 *
 * @api
 */
interface HateoasException extends Throwable
{
    public ErrorCode $errorCode { get; }
}
