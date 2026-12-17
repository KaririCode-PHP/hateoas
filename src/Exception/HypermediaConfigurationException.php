<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException;
use Throwable;

// ── Exception: HypermediaConfigurationException ──────────────────────
// A renderer or page links set up wrong.
// ─────────────────────────────────────────────────────────────────────

/**
 * Thrown when a renderer or `PageLinks` is built with settings out of the
 * rules: a CURIE without `{rel}`, two CURIEs with one name, a page
 * parameter that is not a query parameter name. It is the application's
 * to fix, once, where it sets the component up.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new PageLinks(numberParameter: 'page number'); // HypermediaConfigurationException 4470
 *
 * References: ADR-005.
 *
 * @api
 */
final class HypermediaConfigurationException extends ConfigurationException implements HateoasException
{
    private function __construct(HateoasCode $code, string $message, ?Throwable $previous = null)
    {
        parent::__construct(errorCode: $code, message: $message, previous: $previous);
    }

    public static function invalidSetting(string $setting, string $rule, ?Throwable $previous = null): self
    {
        return new self(code: HateoasCode::InvalidSetting, message: "The setting \"{$setting}\" {$rule}.", previous: $previous);
    }
}
