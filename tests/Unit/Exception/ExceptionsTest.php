<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Exception;

use KaririCode\Exception\ConfigurationException;
use KaririCode\Exception\ValidationException;
use KaririCode\Hateoas\Exception\HateoasCode;
use KaririCode\Hateoas\Exception\HateoasException;
use KaririCode\Hateoas\Exception\HypermediaConfigurationException;
use KaririCode\Hateoas\Exception\InvalidLinkException;
use KaririCode\Hateoas\Exception\InvalidResourceException;
use KaririCode\Hateoas\Exception\RepresentationException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(InvalidLinkException::class)]
#[CoversClass(InvalidResourceException::class)]
#[CoversClass(RepresentationException::class)]
#[CoversClass(HypermediaConfigurationException::class)]
#[CoversClass(HateoasCode::class)]
final class ExceptionsTest extends TestCase
{
    /** @return iterable<string, array{callable(): HateoasException, HateoasCode, string}> */
    public static function failures(): iterable
    {
        yield 'href' => [static fn(): HateoasException => InvalidLinkException::invalidHref('is a URI reference'), HateoasCode::InvalidHref, 'The href of a link is a URI reference.'];
        yield 'relation' => [static fn(): HateoasException => InvalidLinkException::invalidRelation('is a registered name'), HateoasCode::InvalidRelation, 'A link relation is a registered name.'];
        yield 'attribute' => [static fn(): HateoasException => InvalidLinkException::invalidAttribute('type', 'is a media type'), HateoasCode::InvalidAttribute, 'The type of a link is a media type.'];
        yield 'template' => [static fn(): HateoasException => InvalidLinkException::invalidTemplate(7, 'an expression ends with "}"'), HateoasCode::InvalidTemplate, 'The URI template breaks RFC 6570 at character 7: an expression ends with "}".'];
        yield 'template value' => [static fn(): HateoasException => InvalidLinkException::invalidTemplateValue('list', 'takes no prefix'), HateoasCode::InvalidTemplateValue, 'The value of the template variable "list" takes no prefix.'];
        yield 'state' => [static fn(): HateoasException => InvalidResourceException::invalidState('holds only JSON values'), HateoasCode::InvalidState, 'The state of a resource holds only JSON values.'];
        yield 'embedded' => [static fn(): HateoasException => InvalidResourceException::invalidEmbedded('map relations to resources'), HateoasCode::InvalidEmbedded, 'The embedded resources map relations to resources.'];
        yield 'identity' => [static fn(): HateoasException => InvalidResourceException::invalidIdentity('gives its id a type'), HateoasCode::InvalidIdentity, 'The identity of a resource gives its id a type.'];
        yield 'page' => [static fn(): HateoasException => InvalidResourceException::invalidPage('has a size of 1 or more'), HateoasCode::InvalidPage, 'The page has a size of 1 or more.'];
        yield 'links' => [static fn(): HateoasException => InvalidResourceException::invalidLinks('are a list of Link'), HateoasCode::InvalidLinks, 'The links are a list of Link.'];
        yield 'unrenderable link' => [static fn(): HateoasException => RepresentationException::unrenderableLink('A Link header', 'takes no URI template'), HateoasCode::UnrenderableLink, 'A Link header takes no URI template.'];
        yield 'missing identity' => [static fn(): HateoasException => RepresentationException::missingIdentity('A JSON:API document'), HateoasCode::MissingIdentity, 'A JSON:API document needs a type and an id on every resource.'];
        yield 'member name' => [static fn(): HateoasException => RepresentationException::invalidMemberName('attributes', 'is not "links"'), HateoasCode::InvalidMemberName, 'A member name of the attributes is not "links".'];
        yield 'conflicting resource' => [static fn(): HateoasException => RepresentationException::conflictingResource(), HateoasCode::ConflictingResource, 'The JSON:API document holds two different resources with one type and id.'];
        yield 'unrenderable resource' => [static fn(): HateoasException => RepresentationException::unrenderableResource('HAL', 'writes each resource as an object'), HateoasCode::UnrenderableResource, 'HAL writes each resource as an object.'];
        yield 'setting' => [static fn(): HateoasException => HypermediaConfigurationException::invalidSetting('curies', 'is a list of Curie'), HateoasCode::InvalidSetting, 'The setting "curies" is a list of Curie.'];
    }

    /** @param callable(): HateoasException $failure built inside the test, so the line counts as covered here */
    #[Test]
    #[DataProvider('failures')]
    public function eachFailureCarriesItsCodeAndSaysWhatToFix(callable $failure, HateoasCode $code, string $message): void
    {
        $error = $failure();

        self::assertSame($code, $error->errorCode);
        self::assertSame(sprintf('[HA_%d] %s', $code->value, $message), $error->getMessage());
    }

    #[Test]
    public function aMistakeInTheRepresentationIsAValidationErrorAndAMistakeInTheSetupAConfigurationError(): void
    {
        self::assertInstanceOf(ValidationException::class, InvalidLinkException::invalidHref('x'));
        self::assertInstanceOf(ValidationException::class, InvalidResourceException::invalidState('x'));
        self::assertInstanceOf(ValidationException::class, RepresentationException::conflictingResource());
        self::assertInstanceOf(ConfigurationException::class, HypermediaConfigurationException::invalidSetting('curie', 'x'));
        self::assertSame(['HA', 4400, 4499], [HateoasCode::prefix(), HateoasCode::block()->first, HateoasCode::block()->last]);
    }

    #[Test]
    public function aSettingKeepsTheFailureThatCausedIt(): void
    {
        $cause = new LogicException('cause');

        self::assertSame($cause, HypermediaConfigurationException::invalidSetting('curie', 'x', $cause)->getPrevious());
        self::assertNull(HypermediaConfigurationException::invalidSetting('curie', 'x')->getPrevious());
    }
}
