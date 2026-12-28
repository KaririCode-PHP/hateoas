<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Render;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Exception\InvalidLinksException;
use KaririCode\Hateoas\Exception\InvalidResourceException;
use KaririCode\Hateoas\Exception\RepresentationException;
use KaririCode\Hateoas\Exception\UnrenderableLinkException;

// ── Service: LinkHeader ──────────────────────────────────────────────
// Links as the value of an HTTP Link header (RFC 8288 §3).
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes each link as `<target>; rel="…"`, with `type`, `hreflang` and
 * `title` when the link has them, separated by commas. Non-ASCII
 * characters of a target are percent-encoded, since a header is ASCII; a
 * title beyond ASCII goes in `title*` as UTF-8 (RFC 8187). A header takes
 * no URI template. HAL-only attributes (`name`, `profile`, `deprecation`)
 * are left out.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Core\Render\LinkHeader;
 *
 * $header = (new LinkHeader())->render([
 *     new Link('next', 'https://api.example.com/orders?page=3'),
 * ]);
 *
 * assert($header === '<https://api.example.com/orders?page=3>; rel="next"');
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Core\Render\LinkHeader;
 *
 * $header = (new LinkHeader())->render([
 *     new Link('next', 'https://api.example.com/orders?page=3'),
 * ]);
 *
 * assert($header === '<https://api.example.com/orders?page=3>; rel="next"');
 * ```
 *
 * References: RFC 8288 §3; RFC 8187; RFC 9110 §5.6; ADR-003; SPEC-001 §5.3.
 *
 * @api
 */
final readonly class LinkHeader
{
    /** The characters a quoted-string carries as they are: printable ASCII and space. */
    private const string PRINTABLE = '/\A[\x20-\x7E]*\z/';

    /**
     * @param list<Link> $links
     *
     * @throws InvalidResourceException 4424 for something else than a list of Link
     * @throws RepresentationException 4440 for a templated link
     */
    public function render(array $links): string
    {
        if (!array_is_list($links) || array_filter($links, static fn(mixed $link): bool => !$link instanceof Link) !== []) {
            throw InvalidLinksException::notALinkList();
        }

        return implode(', ', array_map(self::value(...), $links));
    }

    private static function value(Link $link): string
    {
        if ($link->templated) {
            throw UnrenderableLinkException::templateInLinkHeader();
        }

        $value = '<' . self::target($link->href) . '>';
        $parameters = array_filter(['rel' => $link->rel, 'type' => $link->type, 'hreflang' => $link->hreflang], static fn(?string $text): bool => $text !== null);

        foreach ($parameters as $name => $text) {
            $value .= '; ' . $name . '="' . addcslashes($text, '"\\') . '"';
        }

        return $link->title === null ? $value : $value . '; ' . self::title($link->title);
    }

    /** The target with every byte beyond ASCII percent-encoded. */
    private static function target(string $href): string
    {
        return (string) preg_replace_callback(
            pattern: '/[\x80-\xFF]/',
            callback: static fn(array $byte): string => rawurlencode($byte[0]),
            subject: $href,
        );
    }

    private static function title(string $title): string
    {
        return preg_match(self::PRINTABLE, $title) === 1 ? 'title="' . addcslashes($title, '"\\') . '"' : "title*=UTF-8''" . rawurlencode($title);
    }
}
