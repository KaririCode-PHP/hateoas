<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Exception;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Protocol;
use KaririCode\Contract\Exception\Validation;
use KaririCode\Hateoas\Enum\JsonApiObject;
use KaririCode\Hateoas\Exception\ConflictingResourceException;
use KaririCode\Hateoas\Exception\HateoasCode;
use KaririCode\Hateoas\Exception\HateoasException;
use KaririCode\Hateoas\Exception\HypermediaConfigurationException;
use KaririCode\Hateoas\Exception\InvalidAttributeException;
use KaririCode\Hateoas\Exception\InvalidEmbeddedException;
use KaririCode\Hateoas\Exception\InvalidFormException;
use KaririCode\Hateoas\Exception\InvalidHrefException;
use KaririCode\Hateoas\Exception\InvalidIdentityException;
use KaririCode\Hateoas\Exception\InvalidLinksException;
use KaririCode\Hateoas\Exception\InvalidMemberNameException;
use KaririCode\Hateoas\Exception\InvalidPageException;
use KaririCode\Hateoas\Exception\InvalidPageQueryException;
use KaririCode\Hateoas\Exception\InvalidRelationException;
use KaririCode\Hateoas\Exception\InvalidStateException;
use KaririCode\Hateoas\Exception\InvalidTemplateException;
use KaririCode\Hateoas\Exception\InvalidTemplateValueException;
use KaririCode\Hateoas\Exception\MalformedDocumentException;
use KaririCode\Hateoas\Exception\MissingIdentityException;
use KaririCode\Hateoas\Exception\UnrenderableLinkException;
use KaririCode\Hateoas\Exception\UnrenderableResourceException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Each named constructor of each final exception: its code, its family,
 * its message and its typed data (KaririCode Specification 4.8.1 §8.4,
 * ADR-006). A message states the rule and repeats no value it was given
 * (E-047).
 */
#[CoversClass(InvalidHrefException::class)]
#[CoversClass(InvalidRelationException::class)]
#[CoversClass(InvalidAttributeException::class)]
#[CoversClass(InvalidTemplateException::class)]
#[CoversClass(InvalidTemplateValueException::class)]
#[CoversClass(InvalidStateException::class)]
#[CoversClass(InvalidEmbeddedException::class)]
#[CoversClass(InvalidIdentityException::class)]
#[CoversClass(InvalidPageException::class)]
#[CoversClass(InvalidLinksException::class)]
#[CoversClass(InvalidPageQueryException::class)]
#[CoversClass(UnrenderableLinkException::class)]
#[CoversClass(MissingIdentityException::class)]
#[CoversClass(InvalidMemberNameException::class)]
#[CoversClass(ConflictingResourceException::class)]
#[CoversClass(UnrenderableResourceException::class)]
#[CoversClass(HypermediaConfigurationException::class)]
#[CoversClass(InvalidFormException::class)]
#[CoversClass(MalformedDocumentException::class)]
#[CoversClass(HateoasCode::class)]
final class NamedConstructorsTest extends TestCase
{
    /** @return iterable<string, array{\Closure(): HateoasException, HateoasCode, class-string, string, array<string, mixed>}> */
    public static function constructors(): iterable
    {
        yield 'InvalidFormException::methodNotAToken' => [static fn(): HateoasException => InvalidFormException::methodNotAToken(), HateoasCode::InvalidForm, Configuration::class, '[HA_4426] The method of a form is an HTTP method: a token, such as "POST" or "PATCH".', []];
        yield 'InvalidFormException::propertiesNotProperties' => [static fn(): HateoasException => InvalidFormException::propertiesNotProperties(), HateoasCode::InvalidForm, Configuration::class, '[HA_4426] The properties of a form are a list of Property, each name once.', []];
        yield 'InvalidFormException::propertyNameOutOfRules' => [static fn(): HateoasException => InvalidFormException::propertyNameOutOfRules(), HateoasCode::InvalidForm, Configuration::class, '[HA_4426] The name of a form property is 1 to 256 characters of UTF-8 text without control characters.', []];
        yield 'InvalidFormException::propertyTextOutOfRules' => [static fn(): HateoasException => InvalidFormException::propertyTextOutOfRules(), HateoasCode::InvalidForm, Configuration::class, '[HA_4426] The prompt, placeholder, regex and value of a form property are UTF-8 text without control characters, and the type a lower-case word such as "text" or "email".', []];
        yield 'InvalidFormException::rangeOutOfOrder' => [static fn(): HateoasException => InvalidFormException::rangeOutOfOrder(), HateoasCode::InvalidForm, Configuration::class, '[HA_4426] A form property has a min not above its max, lengths of 0 or more with the least not above the most, and a step above 0; numbers are finite.', []];
        yield 'InvalidFormException::templatesNotTemplates' => [static fn(): HateoasException => InvalidFormException::templatesNotTemplates(), HateoasCode::InvalidForm, Configuration::class, '[HA_4426] The forms of a resource map names, such as "default", to Template: letters and digits, with ".", "_", "~", ":" or "-" after the first.', []];
        yield 'MalformedDocumentException::noResourceObject' => [static fn(): HateoasException => MalformedDocumentException::noResourceObject(), HateoasCode::MalformedDocument, Protocol::class, '[HA_4445] A JSON:API document has a "data" member that holds a resource object.', []];
        yield 'MalformedDocumentException::noResourceObjects' => [static fn(): HateoasException => MalformedDocumentException::noResourceObjects(), HateoasCode::MalformedDocument, Protocol::class, '[HA_4445] A JSON:API document has a "data" member that holds an array of resource objects.', []];
        yield 'MalformedDocumentException::resourceObjectOutOfRules' => [static fn(): HateoasException => MalformedDocumentException::resourceObjectOutOfRules(), HateoasCode::MalformedDocument, Protocol::class, '[HA_4445] A JSON:API resource object has a "type", an "id" when it has one, "attributes" and "relationships" as objects, and attributes that are no "type", "id", "relationships" or "links".', []];
        yield 'MalformedDocumentException::includedTwice' => [static fn(): HateoasException => MalformedDocumentException::includedTwice(), HateoasCode::MalformedDocument, Protocol::class, '[HA_4445] The "included" array of a JSON:API document holds one resource object for each type and id.', []];
        yield 'MalformedDocumentException::fieldNamedTwice' => [static fn(): HateoasException => MalformedDocumentException::fieldNamedTwice(), HateoasCode::MalformedDocument, Protocol::class, '[HA_4445] An attribute and a relationship of a JSON:API resource object do not share a name.', []];
        yield 'MalformedDocumentException::linkageOutOfRules' => [static fn(): HateoasException => MalformedDocumentException::linkageOutOfRules(), HateoasCode::MalformedDocument, Protocol::class, '[HA_4445] A JSON:API relationship is an object whose "data", when given, is null, a resource identifier or an array of them, under a name that can be a link relation.', []];
        yield 'MalformedDocumentException::linkOutOfRules' => [static fn(): HateoasException => MalformedDocumentException::linkOutOfRules(), HateoasCode::MalformedDocument, Protocol::class, '[HA_4445] A JSON:API link is a URI or an object with an "href", under a name that can be a link relation.', []];
        yield 'InvalidMemberNameException::reservedByHalForms' => [static fn(): HateoasException => InvalidMemberNameException::reservedByHalForms(member: '_templates'), HateoasCode::InvalidMemberName, Configuration::class, '[HA_4442] A property of a HAL-FORMS document is not "_templates", which HAL-FORMS reserves.', ['member' => '_templates']];
        yield 'InvalidHrefException::activeScheme' => [static fn(): HateoasException => InvalidHrefException::activeScheme(), HateoasCode::InvalidHref, Configuration::class, '[HA_4400] The href of a link names no "javascript", "vbscript" or "data" scheme, which a client would run.', []];
        yield 'InvalidHrefException::emptyTemplate' => [static fn(): HateoasException => InvalidHrefException::emptyTemplate(), HateoasCode::InvalidHref, Configuration::class, '[HA_4400] The href of a templated link is a URI template that is not empty.', []];
        yield 'InvalidHrefException::notAUriReference' => [static fn(): HateoasException => InvalidHrefException::notAUriReference(), HateoasCode::InvalidHref, Configuration::class, '[HA_4400] The href of a link is a URI reference: not empty, without whitespace, control characters, quotes, braces or "<>\\^`|".', []];
        yield 'InvalidHrefException::leavesTheTemplate' => [static fn(): HateoasException => InvalidHrefException::leavesTheTemplate(), HateoasCode::InvalidHref, Configuration::class, '[HA_4400] The values of a link stay in the path that its template or route wrote: they add no segment "." or "..", and no "//" at the start.', []];
        yield 'InvalidHrefException::notAPagePath' => [static fn(): HateoasException => InvalidHrefException::notAPagePath(), HateoasCode::InvalidHref, Configuration::class, '[HA_4400] The path of page links is a path without a query or fragment, and without "//" at the start, which names a host.', []];
        yield 'InvalidRelationException::notARelation' => [static fn(): HateoasException => InvalidRelationException::notARelation(), HateoasCode::InvalidRelation, Configuration::class, '[HA_4401] A link relation is a lowercase registered name, such as "self" or "next", or a URI or CURIE for an extension.', []];
        yield 'InvalidAttributeException::notAMediaType' => [static fn(): HateoasException => InvalidAttributeException::notAMediaType(), HateoasCode::InvalidAttribute, Configuration::class, '[HA_4402] The type of a link is a media type, such as "application/json".', ['attribute' => 'type']];
        yield 'InvalidAttributeException::notATitle' => [static fn(): HateoasException => InvalidAttributeException::notATitle(), HateoasCode::InvalidAttribute, Configuration::class, '[HA_4402] The title of a link is UTF-8 text of 1 to 512 characters without control characters.', ['attribute' => 'title']];
        yield 'InvalidAttributeException::notALanguageTag' => [static fn(): HateoasException => InvalidAttributeException::notALanguageTag(), HateoasCode::InvalidAttribute, Configuration::class, '[HA_4402] The hreflang of a link is a language tag, such as "pt-BR".', ['attribute' => 'hreflang']];
        yield 'InvalidAttributeException::notAName' => [static fn(): HateoasException => InvalidAttributeException::notAName(), HateoasCode::InvalidAttribute, Configuration::class, '[HA_4402] The name of a link is 1 to 128 letters, digits and ". _ ~ : -".', ['attribute' => 'name']];
        yield 'InvalidAttributeException::profileNotAbsolute' => [static fn(): HateoasException => InvalidAttributeException::profileNotAbsolute(), HateoasCode::InvalidAttribute, Configuration::class, '[HA_4402] The profile of a link is an absolute URI, not of the "javascript", "vbscript" or "data" scheme.', ['attribute' => 'profile']];
        yield 'InvalidAttributeException::deprecationNotAbsolute' => [static fn(): HateoasException => InvalidAttributeException::deprecationNotAbsolute(), HateoasCode::InvalidAttribute, Configuration::class, '[HA_4402] The deprecation of a link is an absolute URI, not of the "javascript", "vbscript" or "data" scheme.', ['attribute' => 'deprecation']];
        yield 'InvalidTemplateException::notUtf8' => [static fn(): HateoasException => InvalidTemplateException::notUtf8(), HateoasCode::InvalidTemplate, Configuration::class, '[HA_4403] The URI template breaks RFC 6570 at character 0: a template is UTF-8.', ['offset' => 0]];
        yield 'InvalidTemplateException::unclosedExpression' => [static fn(): HateoasException => InvalidTemplateException::unclosedExpression(offset: 7), HateoasCode::InvalidTemplate, Configuration::class, '[HA_4403] The URI template breaks RFC 6570 at character 7: an expression ends with "}".', ['offset' => 7]];
        yield 'InvalidTemplateException::braceInExpression' => [static fn(): HateoasException => InvalidTemplateException::braceInExpression(offset: 7), HateoasCode::InvalidTemplate, Configuration::class, '[HA_4403] The URI template breaks RFC 6570 at character 7: an expression holds no "{".', ['offset' => 7]];
        yield 'InvalidTemplateException::invalidLiteral' => [static fn(): HateoasException => InvalidTemplateException::invalidLiteral(offset: 7), HateoasCode::InvalidTemplate, Configuration::class, '[HA_4403] The URI template breaks RFC 6570 at character 7: a literal holds no space, control character, double quote, "%" outside a triplet, "<", ">", "\\", "^", "`", "|" or "}".', ['offset' => 7]];
        yield 'InvalidTemplateException::invalidVariable' => [static fn(): HateoasException => InvalidTemplateException::invalidVariable(offset: 7), HateoasCode::InvalidTemplate, Configuration::class, '[HA_4403] The URI template breaks RFC 6570 at character 7: a variable is a name of letters, digits, "_" and dots, with ":1" to ":9999" or "*" after it.', ['offset' => 7]];
        yield 'InvalidTemplateException::reservedOperator' => [static fn(): HateoasException => InvalidTemplateException::reservedOperator(offset: 7), HateoasCode::InvalidTemplate, Configuration::class, '[HA_4403] The URI template breaks RFC 6570 at character 7: the operators "=", ",", "!", "@" and "|" are reserved for future extensions.', ['offset' => 7]];
        yield 'InvalidTemplateException::emptyExpression' => [static fn(): HateoasException => InvalidTemplateException::emptyExpression(offset: 7), HateoasCode::InvalidTemplate, Configuration::class, '[HA_4403] The URI template breaks RFC 6570 at character 7: an expression names at least one variable.', ['offset' => 7]];
        yield 'InvalidTemplateValueException::prefixOnComposite' => [static fn(): HateoasException => InvalidTemplateValueException::prefixOnComposite(variable: 'list'), HateoasCode::InvalidTemplateValue, Configuration::class, '[HA_4404] The value of the template variable "list" takes no prefix: it is a list or a map.', ['variable' => 'list']];
        yield 'InvalidTemplateValueException::notExpandable' => [static fn(): HateoasException => InvalidTemplateValueException::notExpandable(variable: 'list'), HateoasCode::InvalidTemplateValue, Configuration::class, '[HA_4404] The value of the template variable "list" is a UTF-8 text, an integer or a finite number, or a list or a map of them.', ['variable' => 'list']];
        yield 'InvalidStateException::invalidPropertyName' => [static fn(): HateoasException => InvalidStateException::invalidPropertyName(), HateoasCode::InvalidState, Configuration::class, '[HA_4420] The state of a resource names each property with a non-empty UTF-8 text that is not an integer.', []];
        yield 'InvalidStateException::nestedTooDeep' => [static fn(): HateoasException => InvalidStateException::nestedTooDeep(), HateoasCode::InvalidState, Configuration::class, '[HA_4420] The state of a resource nests arrays at most 64 levels deep.', []];
        yield 'InvalidStateException::memberNameNotUtf8' => [static fn(): HateoasException => InvalidStateException::memberNameNotUtf8(), HateoasCode::InvalidState, Configuration::class, '[HA_4420] The state of a resource names its members in UTF-8.', []];
        yield 'InvalidStateException::notAJsonValue' => [static fn(): HateoasException => InvalidStateException::notAJsonValue(), HateoasCode::InvalidState, Configuration::class, '[HA_4420] The state of a resource holds only null, booleans, integers, finite numbers, UTF-8 texts and arrays of them.', []];
        yield 'InvalidEmbeddedException::notRelationsToResources' => [static fn(): HateoasException => InvalidEmbeddedException::notRelationsToResources(), HateoasCode::InvalidEmbedded, Configuration::class, '[HA_4421] The embedded resources map link relations to a Resource or a list of Resource.', []];
        yield 'InvalidEmbeddedException::itemsNotResources' => [static fn(): HateoasException => InvalidEmbeddedException::itemsNotResources(), HateoasCode::InvalidEmbedded, Configuration::class, '[HA_4421] The items of a collection are a list of Resource, named by a link relation.', []];
        yield 'InvalidIdentityException::invalidType' => [static fn(): HateoasException => InvalidIdentityException::invalidType(), HateoasCode::InvalidIdentity, Configuration::class, '[HA_4422] The type of a resource is letters and digits, with "-" or "_" inside, up to 128 characters.', []];
        yield 'InvalidIdentityException::invalidId' => [static fn(): HateoasException => InvalidIdentityException::invalidId(), HateoasCode::InvalidIdentity, Configuration::class, '[HA_4422] The id of a resource is 1 to 1024 characters without control characters.', []];
        yield 'InvalidIdentityException::idWithoutType' => [static fn(): HateoasException => InvalidIdentityException::idWithoutType(), HateoasCode::InvalidIdentity, Configuration::class, '[HA_4422] A resource gives its id a type.', []];
        yield 'InvalidPageException::numberBelowOne' => [static fn(): HateoasException => InvalidPageException::numberBelowOne(number: 0), HateoasCode::InvalidPage, Configuration::class, '[HA_4423] The number of a page is 1 or more.', ['number' => 0]];
        yield 'InvalidPageException::sizeBelowOne' => [static fn(): HateoasException => InvalidPageException::sizeBelowOne(size: 0), HateoasCode::InvalidPage, Configuration::class, '[HA_4423] The size of a page is 1 or more.', ['size' => 0]];
        yield 'InvalidPageException::totalBelowZero' => [static fn(): HateoasException => InvalidPageException::totalBelowZero(total: -1), HateoasCode::InvalidPage, Configuration::class, '[HA_4423] The total of a page is 0 or more.', ['total' => -1]];
        yield 'InvalidPageException::extentAmbiguous' => [static fn(): HateoasException => InvalidPageException::extentAmbiguous(), HateoasCode::InvalidPage, Configuration::class, '[HA_4423] A page knows its total or whether more pages follow: one of the two.', []];
        yield 'InvalidLinksException::notALinkList' => [static fn(): HateoasException => InvalidLinksException::notALinkList(), HateoasCode::InvalidLinks, Configuration::class, '[HA_4424] The links of a resource, a collection or a Link header are a list of Link.', []];
        yield 'InvalidPageQueryException::nestedTooDeep' => [static fn(): HateoasException => InvalidPageQueryException::nestedTooDeep(), HateoasCode::InvalidPageQuery, Validation::class, '[HA_4425] The query of a page nests arrays at most 8 levels deep.', []];
        yield 'InvalidPageQueryException::notAQueryValue' => [static fn(): HateoasException => InvalidPageQueryException::notAQueryValue(), HateoasCode::InvalidPageQuery, Validation::class, '[HA_4425] The query of a page holds only texts, numbers, booleans, null and arrays of them.', []];
        yield 'UnrenderableLinkException::templateInLinkHeader' => [static fn(): HateoasException => UnrenderableLinkException::templateInLinkHeader(), HateoasCode::UnrenderableLink, Configuration::class, '[HA_4440] A Link header takes no URI template.', []];
        yield 'UnrenderableLinkException::templateInJsonApi' => [static fn(): HateoasException => UnrenderableLinkException::templateInJsonApi(), HateoasCode::UnrenderableLink, Configuration::class, '[HA_4440] JSON:API takes no URI template in a links object.', []];
        yield 'UnrenderableLinkException::relationRepeatedInJsonApi' => [static fn(): HateoasException => UnrenderableLinkException::relationRepeatedInJsonApi(relation: 'item'), HateoasCode::UnrenderableLink, Configuration::class, '[HA_4440] JSON:API takes one link per relation in a links object.', ['relation' => 'item']];
        yield 'UnrenderableLinkException::curiesRelationInHal' => [static fn(): HateoasException => UnrenderableLinkException::curiesRelationInHal(), HateoasCode::UnrenderableLink, Configuration::class, '[HA_4440] HAL reserves the relation "curies" for the CURIEs of the renderer.', []];
        yield 'MissingIdentityException::inJsonApi' => [static fn(): HateoasException => MissingIdentityException::inJsonApi(), HateoasCode::MissingIdentity, Configuration::class, '[HA_4441] A JSON:API document needs a type and an id on every resource.', []];
        yield 'InvalidMemberNameException::notAMemberName' => [static fn(): HateoasException => InvalidMemberNameException::notAMemberName(object: JsonApiObject::Attributes, member: '_secret'), HateoasCode::InvalidMemberName, Configuration::class, '[HA_4442] A member name of the attributes is letters, digits and characters beyond ASCII, with "-", "_" or spaces inside.', ['object' => JsonApiObject::Attributes, 'member' => '_secret']];
        yield 'InvalidMemberNameException::relationNotAMemberName' => [static fn(): HateoasException => InvalidMemberNameException::relationNotAMemberName(object: JsonApiObject::Attributes, member: '_secret'), HateoasCode::InvalidMemberName, Configuration::class, '[HA_4442] A relation in the attributes is one JSON:API can name a member with, such as "self" or "next": letters, digits and characters beyond ASCII, with "-", "_" or spaces inside.', ['object' => JsonApiObject::Attributes, 'member' => '_secret']];
        yield 'InvalidMemberNameException::sharedNamespace' => [static fn(): HateoasException => InvalidMemberNameException::sharedNamespace(member: '_secret'), HateoasCode::InvalidMemberName, Configuration::class, '[HA_4442] A member name of a JSON:API resource is used once among the attributes, the relationships, "type" and "id", which share one namespace.', ['member' => '_secret']];
        yield 'InvalidMemberNameException::identityAttribute' => [static fn(): HateoasException => InvalidMemberNameException::identityAttribute(member: '_secret'), HateoasCode::InvalidMemberName, Configuration::class, '[HA_4442] A JSON:API attribute is not "type" or "id", unless it holds the identity of the resource.', ['member' => '_secret']];
        yield 'InvalidMemberNameException::reservedByHal' => [static fn(): HateoasException => InvalidMemberNameException::reservedByHal(member: '_secret'), HateoasCode::InvalidMemberName, Configuration::class, '[HA_4442] A property of a HAL resource is not "_links" or "_embedded", which HAL reserves.', ['member' => '_secret']];
        yield 'ConflictingResourceException::sameTypeAndId' => [static fn(): HateoasException => ConflictingResourceException::sameTypeAndId(), HateoasCode::ConflictingResource, Configuration::class, '[HA_4443] The JSON:API document holds two different resources with one type and id.', []];
        yield 'UnrenderableResourceException::emptyInHal' => [static fn(): HateoasException => UnrenderableResourceException::emptyInHal(), HateoasCode::UnrenderableResource, Configuration::class, '[HA_4444] HAL writes each resource as an object: give it a property, a link or an embedded resource.', []];
        yield 'HypermediaConfigurationException::notAParameterName' => [static fn(): HateoasException => HypermediaConfigurationException::notAParameterName(setting: 'numberParameter'), HateoasCode::InvalidSetting, Configuration::class, '[HA_4470] The setting "numberParameter" is a query parameter name, with up to three bracketed keys, such as "page[number]".', ['setting' => 'numberParameter']];
        yield 'HypermediaConfigurationException::pageParametersOverlap' => [static fn(): HateoasException => HypermediaConfigurationException::pageParametersOverlap(), HateoasCode::InvalidSetting, Configuration::class, '[HA_4470] The setting "sizeParameter" is not numberParameter, nor a key inside it or around it.', ['setting' => 'sizeParameter']];
        yield 'HypermediaConfigurationException::curiesNotAList' => [static fn(): HateoasException => HypermediaConfigurationException::curiesNotAList(), HateoasCode::InvalidSetting, Configuration::class, '[HA_4470] The setting "curies" is a list of Curie.', ['setting' => 'curies']];
        yield 'HypermediaConfigurationException::notACurie' => [static fn(): HateoasException => HypermediaConfigurationException::notACurie(), HateoasCode::InvalidSetting, Configuration::class, '[HA_4470] The setting "curies" holds only Curie.', ['setting' => 'curies']];
        yield 'HypermediaConfigurationException::curieNamedTwice' => [static fn(): HateoasException => HypermediaConfigurationException::curieNamedTwice(name: '1st'), HateoasCode::InvalidSetting, Configuration::class, '[HA_4470] The setting "curies" names each CURIE once.', ['setting' => 'curies', 'name' => '1st']];
        yield 'HypermediaConfigurationException::curieName' => [static fn(): HateoasException => HypermediaConfigurationException::curieName(name: '1st'), HateoasCode::InvalidSetting, Configuration::class, '[HA_4470] A CURIE is named by a letter or "_", then letters, digits, "_", "." and "-".', ['setting' => 'curie', 'name' => '1st']];
        yield 'HypermediaConfigurationException::curieTemplate' => [static fn(): HateoasException => HypermediaConfigurationException::curieTemplate(previous: InvalidTemplateException::unclosedExpression(5)), HateoasCode::InvalidSetting, Configuration::class, '[HA_4470] The href of a CURIE is a URI template of RFC 6570.', ['setting' => 'curie']];
        yield 'HypermediaConfigurationException::curieScheme' => [static fn(): HateoasException => HypermediaConfigurationException::curieScheme(), HateoasCode::InvalidSetting, Configuration::class, '[HA_4470] The href of a CURIE names no "javascript", "vbscript" or "data" scheme, which a client would run.', ['setting' => 'curie']];
        yield 'HypermediaConfigurationException::curieWithoutRel' => [static fn(): HateoasException => HypermediaConfigurationException::curieWithoutRel(), HateoasCode::InvalidSetting, Configuration::class, '[HA_4470] The href template of a CURIE has the one variable {rel}.', ['setting' => 'curie']];
    }

    /**
     * @param \Closure(): HateoasException $build
     * @param class-string $family
     * @param array<string, mixed> $data
     */
    #[Test]
    #[DataProvider('constructors')]
    public function eachNamedConstructorCarriesItsCodeFamilyMessageAndData(\Closure $build, HateoasCode $code, string $family, string $message, array $data): void
    {
        $exception = $build();

        self::assertInstanceOf($family, $exception);
        self::assertSame($code, $exception->errorCode);
        self::assertSame($code->value, $exception->getCode());
        self::assertSame($message, $exception->getMessage());

        foreach ($data as $property => $value) {
            self::assertSame($value, (new ReflectionProperty($exception, $property))->getValue($exception), $property);
        }
    }
}
