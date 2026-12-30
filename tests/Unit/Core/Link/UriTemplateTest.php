<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Core\Link;

use KaririCode\Hateoas\Core\Link\Template\Encoder;
use KaririCode\Hateoas\Core\Link\Template\Expression;
use KaririCode\Hateoas\Core\Link\Template\Operator;
use KaririCode\Hateoas\Core\Link\Template\VarSpec;
use KaririCode\Hateoas\Core\Link\UriTemplate;
use KaririCode\Hateoas\Exception\HateoasCode;
use KaririCode\Hateoas\Exception\InvalidLinkException;
use KaririCode\Hateoas\Exception\InvalidTemplateException;
use KaririCode\Hateoas\Exception\InvalidTemplateValueException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The uritemplate-test suite (tests/Fixture/UriTemplate, Apache 2.0): the
 * examples of RFC 6570, by level and by section, the extended tests, and
 * the negative tests, which must be refused.
 */
#[CoversClass(UriTemplate::class)]
#[CoversClass(Expression::class)]
#[CoversClass(VarSpec::class)]
#[CoversClass(Operator::class)]
#[CoversClass(Encoder::class)]
#[CoversClass(InvalidTemplateException::class)]
#[CoversClass(InvalidTemplateValueException::class)]
final class UriTemplateTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../../Fixture/UriTemplate/';

    /** @return iterable<string, array{string, array<string, mixed>, string|list<string>|false}> */
    public static function suite(): iterable
    {
        foreach (['spec-examples.json', 'spec-examples-by-section.json', 'extended-tests.json', 'negative-tests.json'] as $file) {
            /** @var array<string, array{variables: array<string, mixed>, testcases: list<array{string, string|list<string>|false}>}> $suites */
            $suites = json_decode((string) file_get_contents(self::FIXTURES . $file), true, 512, JSON_THROW_ON_ERROR);

            foreach ($suites as $name => $suite) {
                foreach ($suite['testcases'] as $number => [$template, $expected]) {
                    yield "{$file} {$name} #{$number}" => [$template, $suite['variables'], $expected];
                }
            }
        }
    }

    /**
     * @param array<string, mixed>       $variables
     * @param string|list<string>|false  $expected  one expansion, the ones a map's order allows, or false for a refusal
     */
    #[Test]
    #[DataProvider('suite')]
    public function everyCaseOfTheSuiteExpandsAsTheRfcSays(string $template, array $variables, string|array|false $expected): void
    {
        if ($expected === false) {
            $this->expectException(InvalidLinkException::class);
        }

        $expansion = (new UriTemplate($template))->expand($variables);

        is_array($expected) ? self::assertContains($expansion, $expected) : self::assertSame($expected, $expansion);
    }

    #[Test]
    public function variablesAreNamedInTheOrderTheyFirstAppear(): void
    {
        $template = new UriTemplate('/orders/{id}{?status,page*}{&status}{#id}');

        self::assertSame(['id', 'status', 'page'], $template->variables());
        self::assertSame([], (new UriTemplate('/orders'))->variables());
        self::assertSame(['a', 'b'], (new UriTemplate('{a}{a}{b}'))->variables());
        self::assertSame(['1', 'x.y'], (new UriTemplate('{1}{?x.y}'))->variables());
        self::assertSame('/orders/{id}{?status,page*}{&status}{#id}', $template->template);
    }

    #[Test]
    public function aPrefixCountsCharactersNotBytes(): void
    {
        self::assertSame('a%C3%A7%C3%A3', (new UriTemplate('{word:3}'))->expand(['word' => 'ação']));
        self::assertSame('?word=a%C3%A7', (new UriTemplate('{?word:2}'))->expand(['word' => 'ação']));
    }

    #[Test]
    public function numbersExpandAsTheirTextAndUndefinedMembersAreSkipped(): void
    {
        $template = new UriTemplate('{?count,price,list,map*}');

        self::assertSame('?count=3&price=9.5&list=1,2&a=x', $template->expand(['count' => 3, 'price' => 9.5, 'list' => [1, null, 2], 'map' => ['a' => 'x', 'b' => null]]));
        self::assertSame('', $template->expand(['list' => [null], 'map' => ['b' => null]]));
        self::assertSame('', $template->expand([]));
    }

    #[Test]
    public function anEmptyValueInAnExplodedMapFollowsAppendixA(): void
    {
        $values = ['keys' => ['a' => '', 'b' => 'x']];

        self::assertSame(';a;b=x', (new UriTemplate('{;keys*}'))->expand($values));
        self::assertSame('?a=&b=x', (new UriTemplate('{?keys*}'))->expand($values));
        self::assertSame('/a=/b=x', (new UriTemplate('{/keys*}'))->expand($values));
        self::assertSame('a=,b=x', (new UriTemplate('{keys*}'))->expand($values));
    }

    #[Test]
    public function literalsKeepReservedCharactersAndEncodeTheRest(): void
    {
        self::assertSame("/a%20b?x=1&y=2#f;'(+)", (new UriTemplate("/a%20b?x=1&y=2#f;'(+)"))->expand([]));
        self::assertSame('/pedidos/a%C3%A7%C3%A3o', (new UriTemplate('/pedidos/ação'))->expand([]));
    }

    /** @return iterable<string, array{string, int, string}> */
    public static function malformed(): iterable
    {
        yield 'not UTF-8' => ["/\xC3(", 0, 'a template is UTF-8'];
        yield 'an expression never closed' => ['/orders/{id', 8, 'an expression ends with "}"'];
        yield 'a brace inside an expression' => ['/x{a{b}', 2, 'an expression holds no "{"'];
        yield 'a closing brace alone' => ['/x}', 0, 'a literal holds no space'];
        yield 'a space in a literal' => ['/a b{x}', 0, 'a literal holds no space'];
        yield 'an empty expression' => ['/x{}', 2, 'an expression names at least one variable'];
        yield 'an operator alone' => ['/x{?}', 2, 'an expression names at least one variable'];
        yield 'a reserved operator' => ['{=x}', 0, 'the operators "=", ",", "!", "@" and "|" are reserved'];
        yield 'a prefix of zero' => ['{x:0}', 0, 'a variable is a name'];
        yield 'a prefix of five digits' => ['{x:10000}', 0, 'a variable is a name'];
        yield 'a hyphen in a name' => ['{a-b}', 0, 'a variable is a name'];
        yield 'two dots in a row' => ['{a..b}', 0, 'a variable is a name'];
        yield 'a literal after the last expression' => ['{x}<', 3, 'a literal holds no space'];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('malformed')]
    public function aTemplateOutOfTheGrammarIsRefusedWhereItBreaks(string $template, int $offset, string $rule): void
    {
        try {
            new UriTemplate($template);
            self::fail('an InvalidLinkException was expected');
        } catch (InvalidLinkException $error) {
            self::assertSame(HateoasCode::InvalidTemplate, $error->errorCode);
            self::assertStringStartsWith("[HA_4403] The URI template breaks RFC 6570 at character {$offset}: {$rule}", $error->getMessage());
        }
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function badValues(): iterable
    {
        $type = 'is a UTF-8 text, an integer or a finite number, or a list or a map of them';

        yield 'a boolean' => [['x' => true], $type];
        yield 'an object' => [['x' => new \stdClass()], $type];
        yield 'a text that is not UTF-8' => [['x' => "\xC3("], $type];
        yield 'infinity' => [['x' => INF], $type];
        yield 'a nested list' => [['x' => [['a']]], $type];
        yield 'a nested map' => [['x' => ['a' => ['b' => 'c']]], $type];
        yield 'a prefix on a list' => [['x' => ['a', 'b']], 'takes no prefix: it is a list or a map'];
    }

    /** @param array<string, mixed> $variables */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('badValues')]
    public function aValueTheTemplateCannotExpandIsRefused(array $variables, string $rule): void
    {
        $template = isset($variables['x']) && is_array($variables['x']) && array_is_list($variables['x']) && !is_array($variables['x'][0]) ? '{x:2}' : '{x}';

        try {
            (new UriTemplate($template))->expand($variables);
            self::fail('an InvalidLinkException was expected');
        } catch (InvalidLinkException $error) {
            self::assertSame(HateoasCode::InvalidTemplateValue, $error->errorCode);
            self::assertSame("[HA_4404] The value of the template variable \"x\" {$rule}.", $error->getMessage());
        }
    }

    #[Test]
    public function eachOperatorFollowsTheTableOfAppendixA(): void
    {
        $table = [];

        foreach (Operator::cases() as $operator) {
            $table[$operator->value] = [$operator->first(), $operator->separator(), $operator->named(), $operator->ifEmpty(), $operator->allowsReserved()];
        }

        self::assertSame([
            '' => ['', ',', false, '', false],
            '+' => ['', ',', false, '', true],
            '#' => ['#', ',', false, '', true],
            '.' => ['.', '.', false, '', false],
            '/' => ['/', '/', false, '', false],
            ';' => [';', ';', true, '', false],
            '?' => ['?', '&', true, '=', false],
            '&' => ['&', '&', true, '=', false],
        ], $table);
    }

    /**
     * After 127 calls PHP compiles the method, when `opcache.jit` is `tracing`. Before 8.4.29 and 8.5.14 the prefix of a variable was lost from
     * then on (php-src GH-25359). The JIT cannot be switched on in a running process, so the calls have one of their own.
     */
    #[Test]
    public function aWorkerWithTheTracingJitKeepsThePrefixOfAVariable(): void
    {
        $script = <<<'PHP'
            require $argv[1];
            for ($i = 0; $i < 300; ++$i) {
                $uri = (new KaririCode\Hateoas\Core\Link\UriTemplate("/invoices{?number{$i}:3}"))->expand(["number{$i}" => '20261229']);
                if ($uri !== "/invoices?number{$i}=202") {
                    exit($uri);
                }
            }
            echo 'every prefix is kept';
            PHP;
        $command = [PHP_BINARY];
        foreach (['opcache.enable_cli=1', 'opcache.jit=tracing', 'opcache.jit_buffer_size=16M', 'opcache.file_update_protection=0', 'pcov.enabled=0', 'xdebug.mode=off', 'max_execution_time=20'] as $option) {
            array_push($command, '-d', $option);
        }
        array_push($command, '-r', $script, dirname(__DIR__, 4) . '/vendor/autoload.php');

        $process = proc_open($command, [1 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $output = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        proc_close($process);

        self::assertSame('every prefix is kept', $output);
    }
}
