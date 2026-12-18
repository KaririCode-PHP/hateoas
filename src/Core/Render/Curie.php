<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Render;

use KaririCode\Hateoas\Core\Link\UriTemplate;
use KaririCode\Hateoas\Exception\HypermediaConfigurationException;
use KaririCode\Hateoas\Exception\InvalidTemplateException;

// ── Value: Curie ─────────────────────────────────────────────────────
// A HAL CURIE: a short prefix for the documentation of custom relations.
// ─────────────────────────────────────────────────────────────────────

/**
 * Lets a HAL document name a custom relation `acme:invoice` and tell where
 * it is documented: the template `https://docs.acme.example/rels/{rel}`
 * expands with `invoice`. `HalRenderer` writes its CURIEs in the `curies`
 * of the top-level resource.
 *
 * Preconditions: none; the constructor checks both fields.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new HalRenderer([new Curie('acme', 'https://docs.acme.example/rels/{rel}')]);
 *
 * References: draft-kelly-json-hal-11 §8.3; W3C CURIE Syntax 1.0; ADR-003.
 *
 * @api
 */
final readonly class Curie
{
    private const string NAME = '/\A[A-Za-z_][A-Za-z0-9_.\-]{0,63}\z/';

    /**
     * @throws HypermediaConfigurationException 4470 for a name or a template out of the rules
     */
    public function __construct(
        public string $name,
        public string $href,
    ) {
        if (preg_match(self::NAME, $name) !== 1) {
            throw HypermediaConfigurationException::curieName($name);
        }

        try {
            $variables = (new UriTemplate($href))->variables();
        } catch (InvalidTemplateException $error) {
            throw HypermediaConfigurationException::curieTemplate($error);
        }

        if ($variables !== ['rel']) {
            throw HypermediaConfigurationException::curieWithoutRel();
        }
    }
}
