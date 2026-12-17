<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Core\Link;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Link\Template\Encoder;
use KaririCode\Hateoas\Core\Link\Template\Expression;
use KaririCode\Hateoas\Core\Link\Template\Operator;
use KaririCode\Hateoas\Core\Link\Template\VarSpec;
use KaririCode\Hateoas\Core\Link\UriTemplate;
use KaririCode\Hateoas\Exception\HateoasCode;
use KaririCode\Hateoas\Exception\InvalidLinkException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Link::class)]
#[CoversClass(InvalidLinkException::class)]
#[UsesClass(UriTemplate::class)]
#[UsesClass(Expression::class)]
#[UsesClass(VarSpec::class)]
#[UsesClass(Operator::class)]
#[UsesClass(Encoder::class)]
final class LinkTest extends TestCase
{
    #[Test]
    public function aLinkKeepsItsRelationTargetAndAttributes(): void
    {
        $link = new Link(
            rel: 'invoice',
            href: '/orders/7/invoice',
            type: 'application/pdf',
            title: 'Fatura do pedido 7',
            hreflang: 'pt-BR',
            name: 'v1',
            profile: 'https://docs.acme.example/profiles/invoice',
            deprecation: 'https://docs.acme.example/deprecations/invoice',
        );

        self::assertSame(
            ['invoice', '/orders/7/invoice', false, 'application/pdf', 'Fatura do pedido 7', 'pt-BR', 'v1', 'https://docs.acme.example/profiles/invoice', 'https://docs.acme.example/deprecations/invoice'],
            [$link->rel, $link->href, $link->templated, $link->type, $link->title, $link->hreflang, $link->name, $link->profile, $link->deprecation],
        );

        $plain = new Link('self', '/orders/7');
        self::assertSame([null, null, null, null, null, null], [$plain->type, $plain->title, $plain->hreflang, $plain->name, $plain->profile, $plain->deprecation]);
    }

    /** @return iterable<string, array{string}> */
    public static function relations(): iterable
    {
        yield 'a registered name' => ['self'];
        yield 'a registered name with a hyphen' => ['edit-form'];
        yield 'a registered name with a dot' => ['dns-prefetch.v2'];
        yield 'a CURIE' => ['acme:invoice'];
        yield 'an extension URI' => ['https://rels.acme.example/invoice'];
    }

    #[Test]
    #[DataProvider('relations')]
    public function aRelationIsARegisteredNameOrAnExtension(string $rel): void
    {
        self::assertSame($rel, (new Link($rel, '/orders'))->rel);
    }

    /** @return iterable<string, array{string}> */
    public static function badRelations(): iterable
    {
        yield 'empty' => [''];
        yield 'uppercase' => ['Self'];
        yield 'a digit first' => ['1st'];
        yield 'a space' => ['next page'];
        yield 'a prefix alone' => ['acme:'];
        yield 'a new line' => ["self\n"];
        yield 'a quote in an extension' => ['acme:"x"'];
    }

    #[Test]
    #[DataProvider('badRelations')]
    public function aRelationOutOfTheRulesIsRefused(string $rel): void
    {
        $this->expectExceptionObject(InvalidLinkException::invalidRelation('is a lowercase registered name, such as "self" or "next", or a URI or CURIE for an extension'));

        new Link($rel, '/orders');
    }

    /** @return iterable<string, array{string}> */
    public static function targets(): iterable
    {
        yield 'a path' => ['/orders/7'];
        yield 'an absolute URI' => ['https://api.acme.example/orders?status=paid#top'];
        yield 'a relative path' => ['../items'];
        yield 'a fragment' => ['#items'];
        yield 'an IRI' => ['/pedidos/ação'];
        yield 'percent-encoded' => ['/a%20b'];
    }

    #[Test]
    #[DataProvider('targets')]
    public function aTargetIsAUriReference(string $href): void
    {
        self::assertSame($href, (new Link('self', $href))->href);
    }

    /** @return iterable<string, array{string}> */
    public static function badTargets(): iterable
    {
        yield 'empty' => [''];
        yield 'a space' => ['/a b'];
        yield 'a brace' => ['/orders/{id}'];
        yield 'angle brackets' => ['<x>'];
        yield 'a quote' => ['/a"b'];
        yield 'a control character' => ["/a\x01"];
        yield 'a new line' => ["/a\nLink: </evil>"];
        yield 'not UTF-8' => ["/\xC3("];
    }

    #[Test]
    #[DataProvider('badTargets')]
    public function aTargetOutOfTheRulesIsRefused(string $href): void
    {
        $this->expectExceptionObject(InvalidLinkException::invalidHref('is a URI reference: not empty, without whitespace, control characters, quotes, braces or "<>\^`|"'));

        new Link('self', $href);
    }

    /** @return iterable<string, array{string, bool}> */
    public static function activeTargets(): iterable
    {
        yield 'javascript' => ['javascript:alert(1)', false];
        yield 'javascript in capitals' => ['JAVASCRIPT:alert(1)', false];
        yield 'vbscript' => ['vbscript:msgbox(1)', false];
        yield 'data' => ['data:text/html;base64,PHNjcmlwdD4=', false];
        yield 'a javascript template' => ['javascript:{code}', true];
    }

    #[Test]
    #[DataProvider('activeTargets')]
    public function aTargetOfASchemeAClientWouldRunIsRefused(string $href, bool $templated): void
    {
        $this->expectExceptionObject(InvalidLinkException::invalidHref('names no "javascript", "vbscript" or "data" scheme, which a client would run'));

        new Link('self', $href, templated: $templated);
    }

    #[Test]
    public function anExpansionIntoASchemeAClientWouldRunIsRefused(): void
    {
        $this->expectExceptionObject(InvalidLinkException::invalidHref('names no "javascript", "vbscript" or "data" scheme, which a client would run'));

        (new Link('item', '{+target}', templated: true))->expand(['target' => 'javascript:alert(1)']);
    }

    #[Test]
    public function schemesThatOnlyStartLikeAnActiveOneAreKept(): void
    {
        self::assertSame('datasets:/a', (new Link('self', 'datasets:/a'))->href);
        self::assertSame('/javascript:x', (new Link('self', '/javascript:x'))->href);
        self::assertSame('https://p.example/data:x', (new Link('self', '/a', profile: 'https://p.example/data:x'))->profile);
    }

    #[Test]
    public function aTemplatedTargetIsAUriTemplate(): void
    {
        $link = new Link('find', '/orders{?status,page}', templated: true);

        self::assertTrue($link->templated);
        self::assertSame('/orders{?status,page}', $link->href);
        self::assertSame('/orders', (new Link('find', '/orders', templated: true))->href);
    }

    #[Test]
    public function aTemplatedTargetMustParseAndNotBeEmpty(): void
    {
        try {
            new Link('find', '/orders{?status', templated: true);
            self::fail('an InvalidLinkException was expected');
        } catch (InvalidLinkException $error) {
            self::assertSame(HateoasCode::InvalidTemplate, $error->errorCode);
        }

        $this->expectExceptionObject(InvalidLinkException::invalidHref('is a URI template that is not empty'));

        new Link('find', '', templated: true);
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function badAttributes(): iterable
    {
        yield 'a type without a subtype' => [['type' => 'pdf'], 'The type of a link is a media type, such as "application/json".'];
        yield 'a type with a space' => [['type' => 'application/ pdf'], 'The type of a link is a media type, such as "application/json".'];
        yield 'an empty title' => [['title' => ''], 'The title of a link is UTF-8 text of 1 to 512 characters without control characters.'];
        yield 'a title with a new line' => [['title' => "a\nb"], 'The title of a link is UTF-8 text of 1 to 512 characters without control characters.'];
        yield 'a title too long' => [['title' => str_repeat('a', 513)], 'The title of a link is UTF-8 text of 1 to 512 characters without control characters.'];
        yield 'a title not UTF-8' => [['title' => "\xC3("], 'The title of a link is UTF-8 text of 1 to 512 characters without control characters.'];
        yield 'a language with an underscore' => [['hreflang' => 'pt_BR'], 'The hreflang of a link is a language tag, such as "pt-BR".'];
        yield 'a language subtag too long' => [['hreflang' => 'portuguese'], 'The hreflang of a link is a language tag, such as "pt-BR".'];
        yield 'an empty name' => [['name' => ''], 'The name of a link is 1 to 128 letters, digits and ". _ ~ : -".'];
        yield 'a name with a space' => [['name' => 'v 1'], 'The name of a link is 1 to 128 letters, digits and ". _ ~ : -".'];
        yield 'a relative profile' => [['profile' => '/profiles/invoice'], 'The profile of a link is an absolute URI, not of the "javascript", "vbscript" or "data" scheme.'];
        yield 'a relative deprecation' => [['deprecation' => 'deprecations/invoice'], 'The deprecation of a link is an absolute URI, not of the "javascript", "vbscript" or "data" scheme.'];
        yield 'a javascript profile' => [['profile' => 'JavaScript:alert(1)'], 'The profile of a link is an absolute URI, not of the "javascript", "vbscript" or "data" scheme.'];
        yield 'a data deprecation' => [['deprecation' => 'data:text/html,x'], 'The deprecation of a link is an absolute URI, not of the "javascript", "vbscript" or "data" scheme.'];
    }

    /** @param array<string, string> $attributes */
    #[Test]
    #[DataProvider('badAttributes')]
    public function anAttributeOutOfTheRulesIsRefused(array $attributes, string $message): void
    {
        try {
            new Link(
                rel: 'self',
                href: '/orders/7',
                type: $attributes['type'] ?? null,
                title: $attributes['title'] ?? null,
                hreflang: $attributes['hreflang'] ?? null,
                name: $attributes['name'] ?? null,
                profile: $attributes['profile'] ?? null,
                deprecation: $attributes['deprecation'] ?? null,
            );
            self::fail('an InvalidLinkException was expected');
        } catch (InvalidLinkException $error) {
            self::assertSame(HateoasCode::InvalidAttribute, $error->errorCode);
            self::assertSame('[HA_4402] ' . $message, $error->getMessage());
        }
    }

    #[Test]
    public function attributesAtTheirLimitsAreKept(): void
    {
        $link = new Link('self', '/orders', type: 'text/html; charset=utf-8', title: str_repeat('á', 512), hreflang: 'zh-Hant-TW', name: str_repeat('a', 128));

        self::assertSame(512, mb_strlen((string) $link->title));
        self::assertSame('text/html; charset=utf-8', $link->type);
    }

    #[Test]
    public function aTemplatedLinkExpandsIntoAPlainLinkWithItsAttributes(): void
    {
        $link = new Link('find', '/orders{?status}', templated: true, type: 'application/hal+json', title: 'Pedidos', hreflang: 'pt', name: 'find', profile: 'https://p.example/x', deprecation: 'https://d.example/x');
        $expanded = $link->expand(['status' => 'paid']);

        self::assertSame(
            ['find', '/orders?status=paid', false, 'application/hal+json', 'Pedidos', 'pt', 'find', 'https://p.example/x', 'https://d.example/x'],
            [$expanded->rel, $expanded->href, $expanded->templated, $expanded->type, $expanded->title, $expanded->hreflang, $expanded->name, $expanded->profile, $expanded->deprecation],
        );
    }

    #[Test]
    public function aPlainLinkExpandsIntoItself(): void
    {
        $link = new Link('self', '/orders/7');

        self::assertSame($link, $link->expand(['id' => 8]));
    }

    #[Test]
    public function anExpansionThatIsNoTargetIsRefused(): void
    {
        $this->expectExceptionObject(InvalidLinkException::invalidHref('is a URI reference: not empty, without whitespace, control characters, quotes, braces or "<>\^`|"'));

        (new Link('item', '{id}', templated: true))->expand([]);
    }
}
