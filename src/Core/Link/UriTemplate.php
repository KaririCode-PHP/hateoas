<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Link;

use KaririCode\Hateoas\Core\Link\Template\Encoder;
use KaririCode\Hateoas\Core\Link\Template\Expression;
use KaririCode\Hateoas\Exception\InvalidLinkException;
use KaririCode\Hateoas\Exception\InvalidTemplateException;

// ── Value: UriTemplate ───────────────────────────────────────────────
// An RFC 6570 URI template, levels 1 to 4.
// ─────────────────────────────────────────────────────────────────────

/**
 * A URI template, parsed once and expanded with any set of values: the
 * eight operators (simple, `+`, `#`, `.`, `/`, `;`, `?`, `&`), prefixes
 * (`{var:3}`) and explode (`{list*}`), with lists and maps. A template out
 * of the grammar is refused when it is built; a value of another type, or
 * a prefix on a list or a map, when it is expanded. Literals are copied,
 * with the characters a URI cannot hold percent-encoded. Every example and
 * test of the uritemplate-test suite passes, the negative ones refused
 * (SPEC-001 §3).
 *
 * Preconditions: the template is UTF-8.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\UriTemplate;
 *
 * $template = new UriTemplate('/customers/{id}/orders{?status,page*}');
 *
 * $uri = $template->expand(['id' => 3, 'status' => 'paid', 'page' => ['number' => 2]]);
 *
 * assert($uri === '/customers/3/orders?status=paid&number=2');
 * assert($template->variables() === ['id', 'status', 'page']);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\UriTemplate;
 *
 * $template = new UriTemplate('/customers/{id}/orders{?status,page*}');
 *
 * $uri = $template->expand(['id' => 3, 'status' => 'paid', 'page' => ['number' => 2]]);
 *
 * assert($uri === '/customers/3/orders?status=paid&number=2');
 * assert($template->variables() === ['id', 'status', 'page']);
 * ```
 *
 * References: RFC 6570; SPEC-001 §3.
 *
 * @api
 */
final readonly class UriTemplate
{
    /**
     * RFC 6570 §2.1: the characters a literal may hold, or a percent-encoded
     * triplet; the apostrophe too, a sub-delimiter of RFC 3986, as the
     * uritemplate-test suite expects.
     */
    private const string LITERAL = '/\A(?:[\x21\x23\x24\x26-\x3B\x3D\x3F-\x5B\x5D\x5F\x61-\x7A\x7E]|%[0-9A-Fa-f]{2}|[\x{A0}-\x{D7FF}\x{E000}-\x{FDCF}\x{FDF0}-\x{FFEF}\x{10000}-\x{10FFFD}])*\z/u';

    /** @var list<string|Expression> literals and expressions, in order */
    private array $parts;

    /**
     * @throws InvalidLinkException 4403 for a template out of the grammar
     */
    public function __construct(public string $template)
    {
        $this->parts = self::parse($template);
    }

    /**
     * The template with its variables replaced; an undefined variable
     * (absent, null, or an empty list or map) expands to nothing.
     *
     * @param array<array-key, mixed> $variables by name
     *
     * @throws InvalidLinkException 4404 for a value of another type, or a prefix on a list or a map
     */
    public function expand(array $variables): string
    {
        return implode('', array_map(
            static fn(string|Expression $part): string => is_string($part) ? Encoder::reserved($part) : $part->expand($variables),
            $this->parts,
        ));
    }

    /**
     * The names of the variables, in the order they first appear.
     *
     * @return list<string>
     */
    public function variables(): array
    {
        $names = [];

        foreach ($this->parts as $part) {
            foreach (is_string($part) ? [] : $part->variables as $variable) {
                $names[] = $variable->name;
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * @return list<string|Expression>
     */
    private static function parse(string $template): array
    {
        if (preg_match('//u', $template) !== 1) {
            throw InvalidTemplateException::notUtf8();
        }

        $parts = [];
        $offset = 0;

        while (($open = strpos($template, '{', $offset)) !== false) {
            array_push($parts, ...self::literal(substr($template, $offset, $open - $offset), $offset));
            $close = strpos($template, '}', $open);

            if ($close === false) {
                throw InvalidTemplateException::unclosedExpression($open);
            }

            $body = substr($template, $open + 1, $close - $open - 1);

            if (str_contains($body, '{')) {
                throw InvalidTemplateException::braceInExpression($open);
            }

            $parts[] = Expression::parse($body, $open);
            $offset = $close + 1;
        }

        return [...$parts, ...self::literal(substr($template, $offset), $offset)];
    }

    /**
     * A literal, checked; empty when there is none.
     *
     * @return list<string>
     */
    private static function literal(string $text, int $offset): array
    {
        if (preg_match(self::LITERAL, $text) !== 1) {
            throw InvalidTemplateException::invalidLiteral($offset);
        }

        return $text === '' ? [] : [$text];
    }
}
