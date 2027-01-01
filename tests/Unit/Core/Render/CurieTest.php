<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Core\Render;

use KaririCode\Hateoas\Core\Link\Template\Encoder;
use KaririCode\Hateoas\Core\Link\Template\Expression;
use KaririCode\Hateoas\Core\Link\Template\Operator;
use KaririCode\Hateoas\Core\Link\Template\VarSpec;
use KaririCode\Hateoas\Core\Link\UriTemplate;
use KaririCode\Hateoas\Core\Render\Curie;
use KaririCode\Hateoas\Exception\HateoasCode;
use KaririCode\Hateoas\Exception\HypermediaConfigurationException;
use KaririCode\Hateoas\Exception\InvalidTemplateException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Curie::class)]
#[CoversClass(HypermediaConfigurationException::class)]
#[UsesClass(UriTemplate::class)]
#[UsesClass(Expression::class)]
#[UsesClass(VarSpec::class)]
#[UsesClass(Operator::class)]
#[UsesClass(Encoder::class)]
final class CurieTest extends TestCase
{
    #[Test]
    public function aCurieNamesAPrefixAndTheTemplateOfItsDocumentation(): void
    {
        $curie = new Curie('acme', 'https://docs.acme.example/rels/{rel}');

        self::assertSame(['acme', 'https://docs.acme.example/rels/{rel}'], [$curie->name, $curie->href]);
        self::assertSame('_a.b-c', (new Curie('_a.b-c', '/rels{#rel}'))->name);
        self::assertSame(str_repeat('a', 64), (new Curie(str_repeat('a', 64), '{rel}'))->name);
    }

    /** @return iterable<string, array{string}> */
    public static function badNames(): iterable
    {
        yield 'empty' => [''];
        yield 'a digit first' => ['1acme'];
        yield 'a colon' => ['ac:me'];
        yield 'too long' => [str_repeat('a', 65)];
    }

    #[Test]
    #[DataProvider('badNames')]
    public function aNameOutOfTheRulesIsRefused(string $name): void
    {
        $this->expectExceptionObject(HypermediaConfigurationException::curieName('1st'));

        new Curie($name, '/rels/{rel}');
    }

    #[Test]
    public function anHrefThatIsNoTemplateIsRefusedWithTheReason(): void
    {
        try {
            new Curie('acme', '/rels/{rel');
            self::fail('a HypermediaConfigurationException was expected');
        } catch (HypermediaConfigurationException $error) {
            self::assertSame('[HA_4470] The href of a CURIE is a URI template of RFC 6570.', $error->getMessage());
            self::assertSame('curie', $error->setting);
            self::assertInstanceOf(InvalidTemplateException::class, $error->getPrevious());
            self::assertSame(HateoasCode::InvalidTemplate, $error->getPrevious()->errorCode);
        }
    }

    /** @return iterable<string, array{string}> */
    public static function badTemplates(): iterable
    {
        yield 'no variable' => ['/rels'];
        yield 'another variable' => ['/rels/{name}'];
        yield 'a second variable' => ['/rels/{rel}{?lang}'];
    }

    #[Test]
    #[DataProvider('badTemplates')]
    public function theTemplateTakesTheOneVariableRel(string $href): void
    {
        $this->expectExceptionObject(HypermediaConfigurationException::curieWithoutRel());

        new Curie('acme', $href);
    }

    #[Test]
    #[Group('fail-closed')]
    public function anHrefOfASchemeAClientWouldRunIsRefused(): void
    {
        foreach (['javascript:alert(1)//{rel}', 'JavaScript:{rel}', 'vbscript:{rel}', 'data:text/html,{rel}'] as $href) {
            try {
                new Curie('acme', $href);
                self::fail($href . ' was accepted');
            } catch (HypermediaConfigurationException $refused) {
                self::assertSame(HypermediaConfigurationException::curieScheme()->getMessage(), $refused->getMessage());
            }
        }

        self::assertSame('https://docs.acme.example/data:{rel}', (new Curie('acme', 'https://docs.acme.example/data:{rel}'))->href);
    }
}
