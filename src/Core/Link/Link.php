<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Link;

use KaririCode\Hateoas\Exception\InvalidAttributeException;
use KaririCode\Hateoas\Exception\InvalidHrefException;
use KaririCode\Hateoas\Exception\InvalidLinkException;
use KaririCode\Hateoas\Exception\InvalidRelationException;

// ── Value: Link ──────────────────────────────────────────────────────
// A typed link: a relation, a target and its target attributes (RFC 8288).
// ─────────────────────────────────────────────────────────────────────

/**
 * Where a client can go from a resource and why: a relation type, a
 * target (a URI reference, or an RFC 6570 template when `templated`) and
 * the target attributes HAL and RFC 8288 define. A registered relation is
 * lowercase (`self`, `next`, `edit`); any other is a URI or a CURIE
 * (`https://api.example.com/rels/invoice`, `acme:invoice`). A target holds
 * no whitespace, control character, quote or `<>\^`|`; braces only in a
 * template, which must parse; and no `javascript:`, `vbscript:` or `data:`
 * scheme, which a client would run rather than follow. Values that break a
 * rule are refused when the link is built, so every renderer gets a link
 * it can write.
 *
 * Preconditions: none; the constructor checks every field.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 *
 * $find = new Link('search', '/orders{?status}', templated: true, title: 'Find orders');
 *
 * $paid = $find->expand(['status' => 'paid']);
 *
 * assert($paid->href === '/orders?status=paid');
 * assert(!$paid->templated && $paid->title === 'Find orders');
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 *
 * $find = new Link('search', '/orders{?status}', templated: true, title: 'Find orders');
 *
 * $paid = $find->expand(['status' => 'paid']);
 *
 * assert($paid->href === '/orders?status=paid');
 * assert(!$paid->templated && $paid->title === 'Find orders');
 * ```
 *
 * References: RFC 8288 §2 and §3; draft-kelly-json-hal-11 §5; RFC 6570;
 * ASVS 5.0 V1.2.2; ADR-002; SPEC-001 §2.
 *
 * @api
 */
final readonly class Link
{
    /** A registered relation type (RFC 8288 §2.1.1), or a URI or CURIE for an extension relation (§2.1.2). */
    public const string RELATION = '/\A(?:[a-z][a-z0-9.\-]*|[A-Za-z][A-Za-z0-9+.\-]*:[^\x00-\x20\x7F"<>\\\\^`{|}]+)\z/u';

    /** A URI reference, or an IRI: no whitespace, control character, quote, braces or `<>\^`|`. */
    private const string TARGET = '/\A[^\x00-\x20\x7F"<>\\\\^`{|}]+\z/u';

    /** An absolute URI or IRI, for `profile` and `deprecation`, of a scheme a client does not run. */
    private const string ABSOLUTE = '/\A(?!(?i:javascript|vbscript|data):)[A-Za-z][A-Za-z0-9+.\-]*:[^\x00-\x20\x7F"<>\\\\^`{|}]+\z/u';

    /**
     * The schemes a client would run or render rather than follow: a target
     * names none of them, templated or not (ASVS 5.0 V1.2.2).
     */
    private const string ACTIVE = '/\A(?:javascript|vbscript|data):/i';

    /** A media type (RFC 6838 §4.2), with optional parameters. */
    private const string MEDIA_TYPE = '/\A[A-Za-z0-9][A-Za-z0-9!#$&^_.+\-]{0,126}\/[A-Za-z0-9][A-Za-z0-9!#$&^_.+\-]{0,126}(?:;[\x20-\x7E]*)?\z/';

    /** A title: 1 to 512 characters of UTF-8 text without control characters. */
    private const string TITLE = '/\A[^\x00-\x1F\x7F]{1,512}\z/u';

    /** A language tag in the shape of BCP 47. */
    private const string LANGUAGE = '/\A[A-Za-z]{1,8}(?:-[A-Za-z0-9]{1,8})*\z/';

    /** HAL's secondary key among links of one relation. */
    private const string NAME = '/\A[A-Za-z0-9][A-Za-z0-9._~:\-]{0,127}\z/';

    /**
     * @throws InvalidLinkException 4400 for a target out of the rules, 4401 for a relation, 4402 for an attribute, 4403 for a template that does not parse
     */
    public function __construct(
        public string $rel,
        public string $href,
        public bool $templated = false,
        public ?string $type = null,
        public ?string $title = null,
        public ?string $hreflang = null,
        public ?string $name = null,
        public ?string $profile = null,
        public ?string $deprecation = null,
    ) {
        if (preg_match(self::RELATION, $rel) !== 1) {
            throw InvalidRelationException::notARelation();
        }

        self::checkTarget($href, $templated);

        if (!self::fits($type, self::MEDIA_TYPE)) {
            throw InvalidAttributeException::notAMediaType();
        }

        if (!self::fits($title, self::TITLE)) {
            throw InvalidAttributeException::notATitle();
        }

        if (!self::fits($hreflang, self::LANGUAGE)) {
            throw InvalidAttributeException::notALanguageTag();
        }

        if (!self::fits($name, self::NAME)) {
            throw InvalidAttributeException::notAName();
        }

        if (!self::fits($profile, self::ABSOLUTE)) {
            throw InvalidAttributeException::profileNotAbsolute();
        }

        if (!self::fits($deprecation, self::ABSOLUTE)) {
            throw InvalidAttributeException::deprecationNotAbsolute();
        }
    }

    /**
     * The link with its template expanded; a link that is not templated, as it is.
     *
     * @param array<array-key, mixed> $variables by name
     *
     * @throws InvalidLinkException 4404 for a value the template cannot take, 4400 for an expansion that is no target
     */
    public function expand(array $variables): self
    {
        if (!$this->templated) {
            return $this;
        }

        return new self(
            rel: $this->rel,
            href: (new UriTemplate($this->href))->expand($variables),
            type: $this->type,
            title: $this->title,
            hreflang: $this->hreflang,
            name: $this->name,
            profile: $this->profile,
            deprecation: $this->deprecation,
        );
    }

    private static function checkTarget(string $href, bool $templated): void
    {
        if (preg_match(self::ACTIVE, $href) === 1) {
            throw InvalidHrefException::activeScheme();
        }

        if ($templated) {
            $template = new UriTemplate($href);

            if ($template->template === '') {
                throw InvalidHrefException::emptyTemplate();
            }

            return;
        }

        if (preg_match(self::TARGET, $href) !== 1) {
            throw InvalidHrefException::notAUriReference();
        }
    }

    /**
     * Whether an attribute, when the link has it, matches its rule.
     *
     * @param non-empty-string $pattern
     */
    private static function fits(?string $value, string $pattern): bool
    {
        return $value === null || preg_match($pattern, $value) === 1;
    }
}
