<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Csrf\CsrfToken;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;

/**
 * Rendering tests for the <twig:ea:Button> component.
 */
final class ButtonTest extends AbstractFieldFunctionalTestCase
{
    /**
     * TwigComponent 2.x renders boolean attributes as 'disabled' and 3.x as 'disabled=""',
     * so the output is normalized to the first form.
     *
     * @param array<string, mixed> $context
     */
    private function renderButton(string $template, array $context = []): string
    {
        return str_replace(' disabled=""', ' disabled', trim(static::getContainer()->get('twig')->createTemplate($template)->render($context)));
    }

    public function testDefaultButton(): void
    {
        $html = $this->renderButton('<twig:ea:Button>Save</twig:ea:Button>');

        self::assertStringContainsString('<button class="btn btn-secondary btn-outline" type="submit">', $html);
        self::assertStringContainsString('<span class="btn-label">Save</span>', $html);
        self::assertStringContainsString('</button>', $html);
    }

    public function testVariantAndCustomClassAreMerged(): void
    {
        $html = $this->renderButton('<twig:ea:Button color="danger" variant="solid" class="my-button">x</twig:ea:Button>');

        self::assertStringContainsString('class="btn btn-danger btn-solid my-button"', $html);
    }

    public function testLinkWithHref(): void
    {
        $html = $this->renderButton('<twig:ea:Button htmlElement="a" href="https://example.com">Go</twig:ea:Button>');

        self::assertStringContainsString('<a class="btn btn-secondary btn-outline" role="button" href="https://example.com">', $html);
        self::assertStringContainsString('</a>', $html);
    }

    public function testHrefWithoutHtmlElementRendersALink(): void
    {
        $html = $this->renderButton('<twig:ea:Button href="https://example.com">Go</twig:ea:Button>');

        self::assertStringContainsString('<a class="btn btn-secondary btn-outline" role="button" href="https://example.com">', $html);
        self::assertStringNotContainsString('<button', $html);
        self::assertStringNotContainsString('type="submit"', $html);
    }

    public function testDisabledHrefWithoutHtmlElementRendersADisabledLink(): void
    {
        $html = $this->renderButton('<twig:ea:Button href="https://example.com" disabled>Go</twig:ea:Button>');

        self::assertStringContainsString('<a class="btn btn-secondary btn-outline disabled" role="button" aria-disabled="true" tabindex="-1">', $html);
        self::assertStringNotContainsString('href', $html);
    }

    public function testExplicitHtmlElementWinsOverHref(): void
    {
        $html = $this->renderButton('<twig:ea:Button htmlElement="button" href="https://example.com">Go</twig:ea:Button>');

        self::assertStringContainsString('<button class="btn btn-secondary btn-outline" type="submit">', $html);
        self::assertStringNotContainsString('href', $html);
    }

    public function testEmptyHrefAndActionRenderAButton(): void
    {
        $html = $this->renderButton('<twig:ea:Button href="" action="{{ null }}">Go</twig:ea:Button>');

        self::assertStringContainsString('<button class="btn btn-secondary btn-outline" type="submit">', $html);
        self::assertStringNotContainsString('<form', $html);
    }

    public function testActionWithoutHtmlElementRendersAForm(): void
    {
        $html = $this->renderButton('<twig:ea:Button action="/delete" method="delete">Delete</twig:ea:Button>');

        self::assertStringContainsString('<form action="/delete" method="POST">', $html);
        self::assertStringContainsString('<input type="hidden" name="_method" value="DELETE">', $html);
        self::assertStringContainsString('<button class="btn btn-secondary btn-outline" type="submit">', $html);
    }

    public function testExplicitHtmlElementWinsOverAction(): void
    {
        $html = $this->renderButton('<twig:ea:Button htmlElement="button" action="/delete">Delete</twig:ea:Button>');

        self::assertStringNotContainsString('<form', $html);
    }

    public function testHrefWinsOverActionWhenThereIsNoHtmlElement(): void
    {
        $html = $this->renderButton('<twig:ea:Button href="/orders" action="/delete">Orders</twig:ea:Button>');

        self::assertStringContainsString('<a class="btn btn-secondary btn-outline" role="button" href="/orders">', $html);
        self::assertStringNotContainsString('<form', $html);
    }

    public function testZeroStringPropsAreRendered(): void
    {
        self::assertStringContainsString(' href="0"', $this->renderButton('<twig:ea:Button href="0">Button 1</twig:ea:Button>'));
        self::assertStringContainsString(' name="0"', $this->renderButton('<twig:ea:Button name="0">Button 1</twig:ea:Button>'));
    }

    public function testEmptyPropsAreNotRendered(): void
    {
        self::assertStringNotContainsString(' href=', $this->renderButton('<twig:ea:Button htmlElement="a" href="">Button 1</twig:ea:Button>'));
        self::assertStringNotContainsString(' name=', $this->renderButton('<twig:ea:Button name="">Button 1</twig:ea:Button>'));
    }

    public function testLinkWithoutHrefOmitsTheAttribute(): void
    {
        $html = $this->renderButton('<twig:ea:Button htmlElement="a">Go</twig:ea:Button>');

        self::assertStringNotContainsString('href', $html);
        self::assertStringContainsString('role="button"', $html);
    }

    public function testDisabledLinkHasNoHref(): void
    {
        $html = $this->renderButton('<twig:ea:Button htmlElement="a" href="https://example.com" disabled>Go</twig:ea:Button>');

        self::assertStringNotContainsString('href', $html);
        self::assertStringContainsString('aria-disabled="true"', $html);
        self::assertStringContainsString('tabindex="-1"', $html);
        self::assertStringContainsString('class="btn btn-secondary btn-outline disabled"', $html);
    }

    public function testDisabledButton(): void
    {
        $html = $this->renderButton('<twig:ea:Button disabled>x</twig:ea:Button>');

        self::assertStringContainsString('<button class="btn btn-secondary btn-outline" type="submit" disabled>', $html);
    }

    public function testDisabledPropAcceptsDynamicValues(): void
    {
        $html = $this->renderButton('<twig:ea:Button disabled="{{ false }}">x</twig:ea:Button>');

        self::assertStringContainsString('<button class="btn btn-secondary btn-outline" type="submit">', $html);
    }

    public function testDisabledFormButton(): void
    {
        $html = $this->renderButton('<twig:ea:Button action="/delete" disabled>Delete</twig:ea:Button>');

        self::assertStringContainsString('<form action="/delete" method="POST">', $html);
        self::assertStringContainsString('<button class="btn btn-secondary btn-outline" type="submit" disabled>', $html);
    }

    #[IgnoreDeprecations]
    #[DataProvider('provideButtonsRenderedWithTheTemplateOfPreviousVersions')]
    public function testOverriddenTemplatesThatOnlyCheckTheInactivePropStillDisableTheButton(string $template, string $expectedHtml): void
    {
        $twig = static::getContainer()->get('twig');
        $loader = $twig->getLoader();
        $templateName = '@EasyAdmin/components/Button.html.twig';
        // the relevant part of the template published before 'disabled' was a prop
        $oldTemplate = <<<'TWIG'
            {% if this.htmlElement.isLink %}
                <a {{- attributes.defaults(this.inactive ? {'aria-disabled': 'true'} : {href: this.href}) }}></a>
            {% else %}
                <button {{- attributes.defaults(this.inactive ? {disabled: true} : {}) }}></button>
            {% endif %}
            TWIG;

        $twig->setCache(false);
        $twig->setLoader(new ChainLoader([new ArrayLoader([
            $templateName => $oldTemplate,
            str_replace('@EasyAdmin', '@ea', $templateName) => $oldTemplate,
        ]), $loader]));

        self::assertSame($expectedHtml, $this->renderButton($template));
    }

    public static function provideButtonsRenderedWithTheTemplateOfPreviousVersions(): iterable
    {
        yield 'inactive button' => ['<twig:ea:Button inactive />', '<button disabled></button>'];
        yield 'disabled button' => ['<twig:ea:Button disabled />', '<button disabled></button>'];
        yield 'inactive link' => ['<twig:ea:Button href="/export" inactive />', '<a aria-disabled="true"></a>'];
        yield 'disabled link' => ['<twig:ea:Button href="/export" disabled />', '<a aria-disabled="true"></a>'];
        yield 'enabled link' => ['<twig:ea:Button href="/export" inactive disabled="{{ false }}" />', '<a href="/export"></a>'];
    }

    #[IgnoreDeprecations]
    public function testDeprecatedInactivePropStillDisablesTheButton(): void
    {
        $this->expectUserDeprecationMessage('Since easycorp/easyadmin-bundle 5.12.0: The "inactive" prop of the <twig:ea:Button> component is deprecated, use the "disabled" prop instead. It will be removed in EasyAdmin 6.0.');

        $html = $this->renderButton('<twig:ea:Button inactive>x</twig:ea:Button>');

        self::assertStringContainsString('<button class="btn btn-secondary btn-outline disabled" type="submit" disabled>', $html);
        self::assertStringNotContainsString('inactive', $html);
    }

    #[IgnoreDeprecations]
    public function testDeprecatedInactivePropStillDisablesTheLink(): void
    {
        $html = $this->renderButton('<twig:ea:Button href="https://example.com" inactive>Go</twig:ea:Button>');

        self::assertStringContainsString('<a class="btn btn-secondary btn-outline disabled" role="button" aria-disabled="true" tabindex="-1">', $html);
        self::assertStringNotContainsString('href', $html);
    }

    #[IgnoreDeprecations]
    #[DataProvider('provideFalseValuesOfTheDeprecatedInactiveProp')]
    public function testFalseValuesOfTheDeprecatedInactivePropDontDisableTheButton(string $template): void
    {
        $html = $this->renderButton($template);

        self::assertStringContainsString('<button class="btn btn-secondary btn-outline" type="submit">', $html);
    }

    public static function provideFalseValuesOfTheDeprecatedInactiveProp(): iterable
    {
        yield 'zero as a string' => ['<twig:ea:Button inactive="0">x</twig:ea:Button>'];
        yield 'empty string' => ['<twig:ea:Button inactive="">x</twig:ea:Button>'];
        yield 'false' => ['<twig:ea:Button inactive="{{ false }}">x</twig:ea:Button>'];
    }

    #[IgnoreDeprecations]
    public function testDisabledPropWinsOverTheDeprecatedInactiveProp(): void
    {
        $html = $this->renderButton('<twig:ea:Button href="/export" inactive disabled="{{ false }}">Export</twig:ea:Button>');

        self::assertStringContainsString('<a class="btn btn-secondary btn-outline" role="button" href="/export">', $html);
    }

    public function testLoadingButton(): void
    {
        $html = $this->renderButton('<twig:ea:Button color="primary" loading>Save</twig:ea:Button>');

        self::assertStringContainsString('<button class="btn btn-primary btn-solid btn-loading" type="submit" aria-busy="true" disabled>', $html);
        self::assertStringContainsString('<span class="btn-icon btn-spinner" aria-hidden="true"></span><span class="btn-label">Save</span>', $html);
        self::assertStringNotContainsString(' disabled"', $html);
    }

    public function testLoadingSpinnerReplacesTheLeadingIcon(): void
    {
        $html = $this->renderButton('<twig:ea:Button icon="internal:check" endIcon="internal:chevron-right" loading>Save</twig:ea:Button>');

        self::assertSame(1, substr_count($html, 'btn-spinner'));
        self::assertSame(1, substr_count($html, 'class="icon btn-icon'));
        self::assertStringContainsString('btn-icon-trailing', $html);
        self::assertLessThan(strpos($html, 'Save'), strpos($html, 'btn-spinner'));
    }

    public function testLoadingIconOnlyButtonKeepsItsAccessibleName(): void
    {
        $html = $this->renderButton('<twig:ea:Button icon="internal:download" aria-label="Download" loading />');

        self::assertStringContainsString('aria-label="Download"', $html);
        self::assertStringContainsString('btn-spinner', $html);
        self::assertStringNotContainsString('btn-label', $html);
    }

    public function testLoadingLinkCantBeClicked(): void
    {
        $html = $this->renderButton('<twig:ea:Button href="https://example.com" loading>Export</twig:ea:Button>');

        self::assertStringContainsString('<a class="btn btn-secondary btn-outline btn-loading" role="button" aria-busy="true" aria-disabled="true" tabindex="-1">', $html);
        self::assertStringNotContainsString('href', $html);
    }

    public function testLoadingAndDisabledButton(): void
    {
        $html = $this->renderButton('<twig:ea:Button loading disabled>x</twig:ea:Button>');

        self::assertStringContainsString('class="btn btn-secondary btn-outline disabled btn-loading"', $html);
    }

    public function testLoadingFormButtonCantSubmitTheForm(): void
    {
        $html = $this->renderButton('<twig:ea:Button action="/export" loading>Export</twig:ea:Button>');

        self::assertStringContainsString('<button class="btn btn-secondary btn-outline btn-loading" type="submit" aria-busy="true" disabled>', $html);
    }

    #[DataProvider('provideDisabledValuesWrittenAsHtmlAttributes')]
    public function testDisabledValuesWrittenAsHtmlAttributesKeepTheirMeaning(string $template, bool $isDisabled): void
    {
        $html = $this->renderButton($template);

        self::assertSame($isDisabled, 1 === preg_match('/ disabled[ >]/', $html));
        self::assertStringNotContainsString('btn-outline disabled', $html);
    }

    public static function provideDisabledValuesWrittenAsHtmlAttributes(): iterable
    {
        yield 'attribute name as value' => ['<twig:ea:Button disabled="disabled">x</twig:ea:Button>', true];
        yield 'empty value' => ['<twig:ea:Button disabled>x</twig:ea:Button>', true];
        yield 'null value' => ['<twig:ea:Button disabled="{{ null }}">x</twig:ea:Button>', false];
        yield 'spread attributes' => ['<twig:ea:Button {{ ...{disabled: "disabled"} }}>x</twig:ea:Button>', true];
        yield 'spread attributes with false' => ['<twig:ea:Button {{ ...{disabled: false} }}>x</twig:ea:Button>', false];
        yield 'forwarded by another component' => ['<twig:ea:Modal:Trigger target="#confirm" disabled>x</twig:ea:Modal:Trigger>', true];
        yield 'zero as a number' => ['<twig:ea:Button disabled="{{ 0 }}">x</twig:ea:Button>', true];
        yield 'zero as a number with the shorthand syntax' => ['<twig:ea:Button :disabled="0">x</twig:ea:Button>', true];
    }

    #[IgnoreDeprecations]
    #[DataProvider('provideDisabledValuesOfTheDeprecatedHtmlAttributesProp')]
    public function testDisabledValuesOfTheDeprecatedHtmlAttributesPropKeepTheirMeaning(string $template, bool $isDisabled): void
    {
        $html = $this->renderButton($template);

        self::assertSame($isDisabled, 1 === preg_match('/ disabled[ >]/', $html));
        self::assertStringNotContainsString('btn-outline disabled', $html);
    }

    public static function provideDisabledValuesOfTheDeprecatedHtmlAttributesProp(): iterable
    {
        yield 'empty string' => ['<twig:ea:Button action="/delete" htmlAttributes="{{ {disabled: \'\'} }}">x</twig:ea:Button>', true];
        yield 'null' => ['<twig:ea:Button htmlAttributes="{{ {disabled: null} }}">x</twig:ea:Button>', true];
        yield 'false' => ['<twig:ea:Button htmlAttributes="{{ {disabled: false} }}">x</twig:ea:Button>', false];
        yield 'direct prop wins over the map' => ['<twig:ea:Button disabled="{{ false }}" htmlAttributes="{{ {disabled: \'\'} }}">x</twig:ea:Button>', false];
    }

    public function testFormButton(): void
    {
        $html = $this->renderButton('<twig:ea:Button htmlElement="form" action="/delete" class="action-delete" id="delete-button" data-foo="bar">Delete</twig:ea:Button>');

        // the wrapper <form> only keeps the CSS class; all the other attributes
        // are rendered once, in the inner <button>
        self::assertStringContainsString('<form action="/delete" method="POST" class="action-delete">', $html);
        self::assertSame(1, substr_count($html, 'id="delete-button"'));
        self::assertSame(1, substr_count($html, 'data-foo="bar"'));
        self::assertStringContainsString('<button class="btn btn-secondary btn-outline action-delete"', $html);
        self::assertStringNotContainsString('_method', $html);
    }

    public function testFormButtonWithoutRequestDoesNotIncludeCsrfToken(): void
    {
        $html = $this->renderButton('<twig:ea:Button action="/delete" csrfTokenId="delete-item">Delete</twig:ea:Button>');

        self::assertStringNotContainsString('name="token"', $html);
    }

    public function testFormButtonIncludesCsrfTokenWhenSessionIsAvailable(): void
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        $requestStack = static::getContainer()->get('request_stack');
        $requestStack->push($request);

        try {
            $html = $this->renderButton('<twig:ea:Button action="/delete" csrfTokenId="delete-item">Delete</twig:ea:Button>');
            self::assertSame(1, preg_match('/<input type="hidden" name="token" value="([^"]+)">/', $html, $matches));
            self::assertTrue(static::getContainer()->get('security.csrf.token_manager')->isTokenValid(new CsrfToken('delete-item', html_entity_decode($matches[1]))));

            $plainForm = $this->renderButton('<twig:ea:Button action="/delete">Delete</twig:ea:Button>');
            self::assertStringNotContainsString('name="token"', $plainForm);

            $getForm = $this->renderButton('<twig:ea:Button action="/search" method="get" csrfTokenId="search">Search</twig:ea:Button>');
            self::assertStringNotContainsString('name="token"', $getForm);
        } finally {
            $requestStack->pop();
        }
    }

    public function testFormButtonWithMethodOverride(): void
    {
        $html = $this->renderButton('<twig:ea:Button htmlElement="form" action="/delete" method="delete">Delete</twig:ea:Button>');

        self::assertStringContainsString('method="POST"', $html);
        self::assertStringContainsString('<input type="hidden" name="_method" value="DELETE">', $html);
    }

    public function testFormButtonWithNameAndValue(): void
    {
        $html = $this->renderButton('<twig:ea:Button htmlElement="form" action="/batch" name="batch" value="delete">x</twig:ea:Button>');

        self::assertStringContainsString('name="batch"', $html);
        self::assertStringContainsString('value="delete"', $html);
    }

    public function testSpreadAttributesLandOnTheRootElement(): void
    {
        $html = $this->renderButton("<twig:ea:Button {{ ...{'data-foo': 'bar'} }}>x</twig:ea:Button>");

        self::assertStringContainsString('data-foo="bar"', $html);
    }

    #[IgnoreDeprecations]
    public function testDeprecatedHtmlAttributesPropStillRenders(): void
    {
        $this->expectUserDeprecationMessage('Since easycorp/easyadmin-bundle 5.2.0: The "htmlAttributes" prop of the <twig:ea:Button> component is deprecated, pass the attributes directly on the component (or use the "{{ ... }}" spread syntax for dynamic maps) instead.');

        $html = $this->renderButton('<twig:ea:Button htmlAttributes="{{ {\'data-foo\': \'bar\'} }}">x</twig:ea:Button>');

        self::assertStringContainsString('data-foo="bar"', $html);
        self::assertStringNotContainsString('htmlattributes', $html);
    }

    public function testLabelNestedAttributesAreMergedIntoTheLabel(): void
    {
        $html = $this->renderButton('<twig:ea:Button label:class="visually-hidden">x</twig:ea:Button>');

        self::assertStringContainsString('<span class="btn-label visually-hidden">x</span>', $html);
        self::assertStringNotContainsString('label:class', $html);
    }

    public function testLeadingIconIsRenderedBeforeLabel(): void
    {
        $html = $this->renderButton('<twig:ea:Button icon="internal:check">Label</twig:ea:Button>');

        self::assertStringContainsString('btn-icon', $html);
        self::assertStringNotContainsString('btn-icon-trailing', $html);
        self::assertLessThan(strpos($html, 'Label'), strpos($html, 'btn-icon'));
    }

    public function testEndIconIsRenderedAfterLabel(): void
    {
        $html = $this->renderButton('<twig:ea:Button endIcon="internal:check">Label</twig:ea:Button>');

        self::assertSame(1, substr_count($html, 'class="icon btn-icon'));
        self::assertStringContainsString('btn-icon-trailing', $html);
        self::assertGreaterThan(strpos($html, 'Label'), strpos($html, 'btn-icon-trailing'));
    }

    public function testIconAndEndIconCanBeUsedTogether(): void
    {
        $html = $this->renderButton('<twig:ea:Button icon="internal:download" endIcon="internal:chevron-right">Export</twig:ea:Button>');

        self::assertSame(2, substr_count($html, 'class="icon btn-icon'));
        self::assertLessThan(strpos($html, 'Export'), strpos($html, 'btn-icon'));
        self::assertGreaterThan(strpos($html, 'Export'), strpos($html, 'btn-icon-trailing'));
    }

    #[IgnoreDeprecations]
    public function testDeprecatedWithTrailingIconPropStillRendersTheIconAfterLabel(): void
    {
        $this->expectUserDeprecationMessage('Since easycorp/easyadmin-bundle 5.12.0: The "withTrailingIcon" prop of the <twig:ea:Button> component is deprecated, use the "endIcon" prop instead (e.g. endIcon="fa-arrow-right" instead of icon="fa-arrow-right" withTrailingIcon). It will be removed in EasyAdmin 6.0.');

        $html = $this->renderButton('<twig:ea:Button icon="internal:check" withTrailingIcon>Label</twig:ea:Button>');

        self::assertSame(1, substr_count($html, 'class="icon btn-icon'));
        self::assertStringContainsString('btn-icon-trailing', $html);
        self::assertGreaterThan(strpos($html, 'Label'), strpos($html, 'btn-icon-trailing'));
    }

    #[IgnoreDeprecations]
    public function testEndIconWinsOverTheDeprecatedWithTrailingIconProp(): void
    {
        $html = $this->renderButton('<twig:ea:Button icon="internal:download" endIcon="internal:chevron-right" withTrailingIcon>Export</twig:ea:Button>');

        self::assertSame(2, substr_count($html, 'class="icon btn-icon'));
        self::assertLessThan(strpos($html, 'Export'), strpos($html, 'class="icon btn-icon"'));
        self::assertGreaterThan(strpos($html, 'Export'), strpos($html, 'btn-icon-trailing'));
    }

    #[IgnoreDeprecations]
    public function testDeprecatedWithTrailingIconPropWithAnEmptyEndIcon(): void
    {
        $html = $this->renderButton('<twig:ea:Button icon="internal:check" endIcon="" withTrailingIcon>Label</twig:ea:Button>');

        self::assertSame(1, substr_count($html, 'class="icon btn-icon'));
        self::assertGreaterThan(strpos($html, 'Label'), strpos($html, 'btn-icon-trailing'));
    }

    public function testNoLabelSpanWithoutContent(): void
    {
        $html = $this->renderButton('<twig:ea:Button icon="internal:check" aria-label="Close" />');

        self::assertStringNotContainsString('btn-label', $html);
        self::assertStringContainsString('aria-label="Close"', $html);
    }

    public function testNoLabelSpanWhenContentRendersEmpty(): void
    {
        $html = $this->renderButton(<<<'TWIG'
            <twig:ea:Button icon="internal:check">
                {% set label = '' %}
                {%- if label is not empty -%}<span class="action-label">{{ label }}</span>{%- endif -%}
            </twig:ea:Button>
            TWIG);

        self::assertStringContainsString('btn-icon', $html);
        self::assertStringNotContainsString('btn-label', $html);
    }

    public function testNoLabelSpanWhenContentIsOnlyWhiteSpace(): void
    {
        $html = $this->renderButton(<<<'TWIG'
            <twig:ea:Button icon="internal:check">
                <twig:block name="content">
                    {% if false %}Save{% endif %}
                </twig:block>
            </twig:ea:Button>
            TWIG);

        self::assertStringContainsString('btn-icon', $html);
        self::assertStringNotContainsString('btn-label', $html);
    }

    public function testContentIsRenderedOnce(): void
    {
        $words = (static function (): iterable {
            yield 'Save';
            yield 'changes';
        })();

        $html = $this->renderButton('<twig:ea:Button>{% for word in words %}<b>{{ word }}</b>{% endfor %}</twig:ea:Button>', ['words' => $words]);

        self::assertStringContainsString('<span class="btn-label"><b>Save</b><b>changes</b></span>', $html);
    }

    public function testAttributeValuesAreEscaped(): void
    {
        $html = $this->renderButton('<twig:ea:Button data-title="{{ \'a\' ~ \'"\' ~ \'b\' }}">x</twig:ea:Button>');

        self::assertStringNotContainsString('a"b', $html);
        self::assertStringContainsString('a&quot;b', $html);
    }

    public function testEnumValuesArePassedAsSingleExpressionAttributes(): void
    {
        $html = $this->renderButton(<<<'TWIG'
            {% set element = enum('EasyCorp\\Bundle\\EasyAdminBundle\\Twig\\Component\\Option\\ButtonElement').A %}
            {% set color = enum('EasyCorp\\Bundle\\EasyAdminBundle\\Twig\\Component\\Option\\ButtonColor').Danger %}
            {% set variant = enum('EasyCorp\\Bundle\\EasyAdminBundle\\Twig\\Component\\Option\\ButtonVariant').Ghost %}
            <twig:ea:Button htmlElement="{{ element }}" color="{{ color }}" variant="{{ variant }}" href="/foo">x</twig:ea:Button>
            TWIG);

        self::assertStringContainsString('<a class="btn btn-danger btn-ghost" role="button" href="/foo">', $html);
    }
}
