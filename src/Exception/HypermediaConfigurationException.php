<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use Throwable;

// ── Exception: HypermediaConfigurationException ──────────────────────
// A setting of the package set up wrong (code 4470).
// ─────────────────────────────────────────────────────────────────────

/**
 * A setting of the package set up wrong: a CURIE, the CURIEs of a HAL
 * renderer, the query parameters of page links.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4470
 * (HateoasCode::InvalidSetting). Its private constructor fixes the code;
 * each named constructor states one rule.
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
 * use KaririCode\Hateoas\Core\Render\Curie;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\HypermediaConfigurationException;
 *
 * try {
 *     new Curie('acme', 'https://docs.acme.example/rels/{name}');
 * } catch (HypermediaConfigurationException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidSetting);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Render\Curie;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\HypermediaConfigurationException;
 *
 * try {
 *     new Curie('acme', 'https://docs.acme.example/rels/{name}');
 * } catch (HypermediaConfigurationException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidSetting);
 * ```
 *
 * References: ADR-003; HAL §8.2; RFC 6570; KaririCode Specification 4.8.1
 * §8.4; ADR-005, ADR-006.
 *
 * @api
 */
final class HypermediaConfigurationException extends ConfigurationBase implements HateoasException
{
    /** The setting set up wrong: numberParameter, sizeParameter, curies or curie. */
    public private(set) string $setting = '';

    /** The name of the CURIE; empty when the rule is not about one. */
    public private(set) string $name = '';

    private function __construct(string $message, ?Throwable $previous = null)
    {
        parent::__construct(errorCode: HateoasCode::InvalidSetting, message: $message, previous: $previous);
    }

    public static function notAParameterName(string $setting): self
    {
        $failure = new self('The setting ' . self::quote($setting) . ' is a query parameter name, with up to three bracketed keys, such as "page[number]".');
        $failure->setting = $setting;

        return $failure;
    }

    public static function pageParametersOverlap(): self
    {
        $failure = new self('The setting "sizeParameter" is not numberParameter, nor a key inside it or around it.');
        $failure->setting = 'sizeParameter';

        return $failure;
    }

    public static function curiesNotAList(): self
    {
        $failure = new self('The setting "curies" is a list of Curie.');
        $failure->setting = 'curies';

        return $failure;
    }

    public static function notACurie(): self
    {
        $failure = new self('The setting "curies" holds only Curie.');
        $failure->setting = 'curies';

        return $failure;
    }

    public static function curieNamedTwice(string $name): self
    {
        $failure = new self('The setting "curies" names each CURIE once.');
        $failure->setting = 'curies';
        $failure->name = $name;

        return $failure;
    }

    public static function curieName(string $name): self
    {
        $failure = new self('A CURIE is named by a letter or "_", then letters, digits, "_", "." and "-".');
        $failure->setting = 'curie';
        $failure->name = $name;

        return $failure;
    }

    public static function curieTemplate(InvalidTemplateException $previous): self
    {
        $failure = new self('The href of a CURIE is a URI template of RFC 6570.', $previous);
        $failure->setting = 'curie';

        return $failure;
    }

    public static function curieWithoutRel(): self
    {
        $failure = new self('The href template of a CURIE has the one variable {rel}.');
        $failure->setting = 'curie';

        return $failure;
    }
}
