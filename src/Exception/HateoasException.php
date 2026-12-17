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
 *     try { $renderer->render($resource); } catch (HateoasException $e) { $log->warning($e->getMessage()); }
 *
 * References: ADR-005.
 *
 * @api
 */
interface HateoasException extends Throwable
{
    public ErrorCode $errorCode { get; }
}
