<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Core\Form;

use KaririCode\Hateoas\Core\Form\Property;
use KaririCode\Hateoas\Core\Form\Template;
use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Link\Template\Encoder;
use KaririCode\Hateoas\Core\Link\Template\Expression;
use KaririCode\Hateoas\Core\Link\Template\Operator;
use KaririCode\Hateoas\Core\Link\Template\VarSpec;
use KaririCode\Hateoas\Core\Link\UriTemplate;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Core\Resource\ResourceCollection;
use KaririCode\Hateoas\Core\Resource\Rules;
use KaririCode\Hateoas\Exception\InvalidAttributeException;
use KaririCode\Hateoas\Exception\InvalidFormException;
use KaririCode\Hateoas\Exception\InvalidHrefException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Property::class)]
#[CoversClass(Template::class)]
#[CoversClass(InvalidFormException::class)]
#[CoversClass(Rules::class)]
#[UsesClass(Link::class)]
#[UsesClass(Resource::class)]
#[UsesClass(ResourceCollection::class)]
#[UsesClass(UriTemplate::class)]
#[UsesClass(Expression::class)]
#[UsesClass(Operator::class)]
#[UsesClass(VarSpec::class)]
#[UsesClass(Encoder::class)]
#[UsesClass(InvalidHrefException::class)]
#[UsesClass(InvalidAttributeException::class)]
final class FormTest extends TestCase
{
    #[Test]
    public function aPropertyKeepsWhatItIsGiven(): void
    {
        $property = new Property('quantity', prompt: 'Quantity', required: true, readOnly: true, regex: '[0-9]+', templated: true, value: '{qty}', type: 'number', placeholder: '1', min: 1, max: 99.5, minLength: 0, maxLength: 2, step: 0.5);

        self::assertSame(
            ['quantity', 'Quantity', true, true, '[0-9]+', true, '{qty}', 'number', '1', 1, 99.5, 0, 2, 0.5],
            [$property->name, $property->prompt, $property->required, $property->readOnly, $property->regex, $property->templated, $property->value, $property->type, $property->placeholder, $property->min, $property->max, $property->minLength, $property->maxLength, $property->step],
        );
        self::assertSame([null, false, false, null, false, null, null, null, null, null, null, null, null], [($p = new Property('x'))->prompt, $p->required, $p->readOnly, $p->regex, $p->templated, $p->value, $p->type, $p->placeholder, $p->min, $p->max, $p->minLength, $p->maxLength, $p->step]);
    }

    /** @return iterable<string, array{\Closure(): mixed, InvalidFormException}> */
    public static function badProperties(): iterable
    {
        yield 'an empty name' => [static fn(): Property => new Property(''), InvalidFormException::propertyNameOutOfRules()];
        yield 'a name of 257 characters' => [static fn(): Property => new Property(str_repeat('a', 257)), InvalidFormException::propertyNameOutOfRules()];
        yield 'a name with a newline' => [static fn(): Property => new Property("a\nb"), InvalidFormException::propertyNameOutOfRules()];
        yield 'a prompt with a control character' => [static fn(): Property => new Property('a', prompt: "x\x07"), InvalidFormException::propertyTextOutOfRules()];
        yield 'a regex that is no UTF-8' => [static fn(): Property => new Property('a', regex: "\xff"), InvalidFormException::propertyTextOutOfRules()];
        yield 'a value with a tab' => [static fn(): Property => new Property('a', value: "\t"), InvalidFormException::propertyTextOutOfRules()];
        yield 'a placeholder with a newline' => [static fn(): Property => new Property('a', placeholder: "\n"), InvalidFormException::propertyTextOutOfRules()];
        yield 'a type in capitals' => [static fn(): Property => new Property('a', type: 'Email'), InvalidFormException::propertyTextOutOfRules()];
        yield 'min above max' => [static fn(): Property => new Property('a', min: 2, max: 1), InvalidFormException::rangeOutOfOrder()];
        yield 'an infinite max' => [static fn(): Property => new Property('a', max: INF), InvalidFormException::rangeOutOfOrder()];
        yield 'a min that is no number' => [static fn(): Property => new Property('a', min: NAN), InvalidFormException::rangeOutOfOrder()];
        yield 'a negative length' => [static fn(): Property => new Property('a', minLength: -1), InvalidFormException::rangeOutOfOrder()];
        yield 'a negative most length' => [static fn(): Property => new Property('a', maxLength: -1), InvalidFormException::rangeOutOfOrder()];
        yield 'lengths out of order' => [static fn(): Property => new Property('a', minLength: 3, maxLength: 2), InvalidFormException::rangeOutOfOrder()];
        yield 'a step of 0' => [static fn(): Property => new Property('a', step: 0), InvalidFormException::rangeOutOfOrder()];
        yield 'an infinite step' => [static fn(): Property => new Property('a', step: INF), InvalidFormException::rangeOutOfOrder()];
        yield 'a method that is no token' => [static fn(): Template => new Template('PO ST'), InvalidFormException::methodNotAToken()];
        yield 'an empty method' => [static fn(): Template => new Template(''), InvalidFormException::methodNotAToken()];
        yield 'a property twice' => [static fn(): Template => new Template('POST', [new Property('a'), new Property('a')]), InvalidFormException::propertiesNotProperties()];
        // @phpstan-ignore argument.type (the run-time check is the point)
        yield 'properties as a map' => [static fn(): Template => new Template('POST', ['a' => new Property('a')]), InvalidFormException::propertiesNotProperties()];
        // @phpstan-ignore argument.type (the run-time check is the point)
        yield 'a property that is no Property' => [static fn(): Template => new Template('POST', ['a']), InvalidFormException::propertiesNotProperties()];
        // @phpstan-ignore argument.type (the run-time check is the point)
        yield 'forms as a list' => [static fn(): Resource => new Resource(templates: [new Template('POST')]), InvalidFormException::templatesNotTemplates()];
        yield 'a form name out of the rules' => [static fn(): Resource => new Resource(templates: ['-create' => new Template('POST')]), InvalidFormException::templatesNotTemplates()];
        // @phpstan-ignore argument.type (the run-time check is the point)
        yield 'a form that is no Template' => [static fn(): ResourceCollection => new ResourceCollection('orders', templates: ['default' => 'POST']), InvalidFormException::templatesNotTemplates()];
    }

    #[Test]
    #[DataProvider('badProperties')]
    public function formsOutOfTheirRulesAreRefused(\Closure $build, InvalidFormException $expected): void
    {
        $this->expectExceptionObject($expected);

        $build();
    }

    #[Test]
    public function oneBoundAloneIsEnough(): void
    {
        self::assertSame([5, null, 3, null], [($low = new Property('a', min: 5, minLength: 3))->min, $low->max, $low->minLength, $low->maxLength]);
        self::assertSame([null, -5, null, 0], [($high = new Property('a', max: -5, maxLength: 0))->min, $high->max, $high->minLength, $high->maxLength]);
    }

    #[Test]
    public function boundsMayMeetAndLengthsMayBeZero(): void
    {
        $property = new Property('a', min: 1.0, max: 1, minLength: 0, maxLength: 0, step: 1);

        self::assertSame([1.0, 1, 0, 0, 1], [$property->min, $property->max, $property->minLength, $property->maxLength, $property->step]);
    }

    #[Test]
    public function aTemplateKeepsWhatItIsGivenAndChecksItsLinkParts(): void
    {
        $template = new Template('PATCH', [new Property('status')], target: '/orders/7', contentType: 'application/merge-patch+json', title: 'Change the order');

        self::assertSame(['PATCH', 'status', '/orders/7', 'application/merge-patch+json', 'Change the order'], [$template->method, $template->properties[0]->name, $template->target, $template->contentType, $template->title]);
        self::assertSame([[], null, null, null], [($plain = new Template('DELETE'))->properties, $plain->target, $plain->contentType, $plain->title]);

        $this->expectException(InvalidHrefException::class);
        new Template('POST', target: 'has space');
    }

    #[Test]
    public function aTemplateContentTypeFollowsTheRulesOfALinkType(): void
    {
        $this->expectException(InvalidAttributeException::class);

        new Template('POST', contentType: 'json');
    }

    #[Test]
    public function resourcesAndCollectionsCarryTheirFormsThroughTheirWithers(): void
    {
        $create = new Template('POST', [new Property('title', required: true)]);
        $resource = (new Resource(['a' => 1]))->withTemplate('default', $create)->withLink(new Link('self', '/a'))->withEmbedded('item', new Resource(['b' => 2]));
        $collection = (new ResourceCollection('orders', templates: ['default' => $create]))->withLinks([new Link('self', '/orders')]);

        self::assertSame(['default' => $create], $resource->templates);
        self::assertSame(['default' => $create], $collection->templates);
        self::assertSame(['default' => $create, 'remove' => $remove = new Template('DELETE')], $resource->withTemplate('remove', $remove)->templates);
        self::assertSame(['default' => $remove], $resource->withTemplate('default', $remove)->templates);
    }
}
