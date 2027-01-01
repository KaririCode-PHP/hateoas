<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Core\Render;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Link\Template\Encoder;
use KaririCode\Hateoas\Core\Link\Template\Expression;
use KaririCode\Hateoas\Core\Link\Template\Operator;
use KaririCode\Hateoas\Core\Link\Template\VarSpec;
use KaririCode\Hateoas\Core\Link\UriTemplate;
use KaririCode\Hateoas\Core\Render\LinkHeader;
use KaririCode\Hateoas\Exception\InvalidLinksException;
use KaririCode\Hateoas\Exception\UnrenderableLinkException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LinkHeader::class)]
#[CoversClass(UnrenderableLinkException::class)]
#[UsesClass(Link::class)]
#[UsesClass(UriTemplate::class)]
#[UsesClass(Expression::class)]
#[UsesClass(VarSpec::class)]
#[UsesClass(Operator::class)]
#[UsesClass(Encoder::class)]
#[UsesClass(InvalidLinksException::class)]
final class LinkHeaderTest extends TestCase
{
    #[Test]
    public function linksAreJoinedWithTheirParametersQuoted(): void
    {
        $header = (new LinkHeader())->render([
            new Link('next', '/orders?page=3'),
            new Link('alternate', '/orders/7.pdf', type: 'application/pdf', hreflang: 'pt-BR', title: 'Pedido 7'),
            new Link('https://rels.acme.example/invoice', 'https://api.acme.example/invoices/7'),
        ]);

        self::assertSame(
            '</orders?page=3>; rel="next", </orders/7.pdf>; rel="alternate"; type="application/pdf"; hreflang="pt-BR"; title="Pedido 7", <https://api.acme.example/invoices/7>; rel="https://rels.acme.example/invoice"',
            $header,
        );
    }

    #[Test]
    public function noLinksMakeAnEmptyValue(): void
    {
        self::assertSame('', (new LinkHeader())->render([]));
    }

    #[Test]
    public function aTitleBeyondAsciiIsWrittenAsAnExtendedParameter(): void
    {
        self::assertSame("</help>; rel=\"help\"; title*=UTF-8''Ajuda%20%E2%80%94%20pedidos", (new LinkHeader())->render([new Link('help', '/help', title: 'Ajuda — pedidos')]));
        self::assertSame('</help>; rel="help"; title="Say \"hi\" \\\\ now"', (new LinkHeader())->render([new Link('help', '/help', title: 'Say "hi" \\ now')]));
    }

    #[Test]
    public function aTargetBeyondAsciiIsPercentEncoded(): void
    {
        self::assertSame('</pedidos/a%C3%A7%C3%A3o?q=%C3%A9>; rel="self"', (new LinkHeader())->render([new Link('self', '/pedidos/ação?q=é')]));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aTemplatedLinkIsRefused(): void
    {
        $this->expectExceptionObject(UnrenderableLinkException::templateInLinkHeader());

        (new LinkHeader())->render([new Link('self', '/a'), new Link('find', '/orders{?q}', templated: true)]);
    }

    /** @return iterable<string, array{array<array-key, mixed>}> */
    public static function notLinks(): iterable
    {
        yield 'a map' => [['next' => new Link('next', '/a')]];
        yield 'a text' => [['</a>; rel="next"']];
    }

    /** @param array<array-key, mixed> $links */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('notLinks')]
    public function somethingElseThanAListOfLinkIsRefused(array $links): void
    {
        $this->expectExceptionObject(InvalidLinksException::notALinkList());

        // @phpstan-ignore argument.type (the run-time check is the point)
        (new LinkHeader())->render($links);
    }

    #[Test]
    public function aRelationBeyondAsciiIsPercentEncoded(): void
    {
        $header = (new LinkHeader())->render([new Link('https://rels.acme.example/reembolso-já', '/a'), new Link("https://rels.acme.example/x\u{85}y", '/b')]);

        self::assertSame('</a>; rel="https://rels.acme.example/reembolso-j%C3%A1", </b>; rel="https://rels.acme.example/x%C2%85y"', $header);
    }
}
