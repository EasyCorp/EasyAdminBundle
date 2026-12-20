<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Csrf\CsrfToken;

/**
 * Rendering tests for the <twig:ea:ActionMenu:ActionList:Item> component.
 */
final class ActionMenuItemTest extends AbstractFieldFunctionalTestCase
{
    /**
     * @param array<string, string> $context
     */
    private function renderItem(string $template, array $context = []): string
    {
        return static::getContainer()->get('twig')->createTemplate($template)->render($context);
    }

    public function testRegularItemIsRenderedAsLinkInsideListItem(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Edit" url="/edit" />');

        self::assertStringContainsString('<li>', $html);
        self::assertStringContainsString('href="/edit"', $html);
        self::assertMatchesRegularExpression('/<span\s*>Edit<\/span>/', $html);
        self::assertStringNotContainsString('<form', $html);
    }

    public function testFormItemRendersFormWithGeneratedUniqueId(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Delete" url="/delete" renderAsForm="true" />');

        self::assertMatchesRegularExpression('/<form action="\/delete" method="POST" id="ea-form-[0-9A-HJKMNP-TV-Z]{26}"><\/form>/', $html);
        self::assertSame(1, preg_match('/id="(ea-form-[^"]+)"/', $html, $matches));
        self::assertStringContainsString(sprintf('data-ea-action-form-id="%s"', $matches[1]), $html);
        self::assertStringContainsString('href="#"', $html);
    }

    #[DataProvider('provideEmptyLabels')]
    public function testEmptyLabelRendersNoSpan(string $labelAttribute): void
    {
        $html = $this->renderItem(sprintf('<twig:ea:ActionMenu:ActionList:Item %s url="/edit" :showBlankIcons="false" />', $labelAttribute));

        self::assertStringNotContainsString('<span', $html);
    }

    public static function provideEmptyLabels(): iterable
    {
        yield 'no label' => [''];
        yield 'empty string label' => ['label=""'];
        yield 'null label' => ['label="{{ null }}"'];
        yield 'false label' => ['label="{{ false }}"'];
    }

    public function testWithoutListItemWrapper(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Edit" url="/edit" :wrapInListItem="false" />');

        self::assertStringNotContainsString('<li>', $html);
        self::assertStringNotContainsString('</li>', $html);
        self::assertStringContainsString('href="/edit"', $html);
    }

    public function testCustomClassIsMergedWithDefaults(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Edit" url="/edit" class="my-item" />');

        self::assertStringContainsString('class="dropdown-item my-item"', $html);
    }

    public function testDisabledItemHasNoUrlAndIsSkippedByKeyboard(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Export" url="/export" disabled />');

        self::assertStringContainsString('class="dropdown-item disabled"', $html);
        self::assertStringContainsString('role="link"', $html);
        self::assertStringContainsString('aria-disabled="true"', $html);
        self::assertStringContainsString('tabindex="-1"', $html);
        self::assertStringNotContainsString('href=', $html);
        self::assertStringNotContainsString('/export', $html);
    }

    public function testDisabledFormItemRendersNoForm(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Delete" url="/delete" renderAsForm disabled csrfTokenId="delete-order" />');

        self::assertStringNotContainsString('<form', $html);
        self::assertStringNotContainsString('data-ea-action-form-id', $html);
        self::assertStringNotContainsString('href=', $html);
        self::assertStringContainsString('aria-disabled="true"', $html);
    }

    public function testEnabledItemHasNoDisabledAttributes(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Edit" url="/edit" disabled="{{ false }}" />');

        self::assertStringContainsString('class="dropdown-item"', $html);
        self::assertStringContainsString('href="/edit"', $html);
        self::assertStringNotContainsString('aria-disabled', $html);
        self::assertStringNotContainsString('tabindex', $html);
        self::assertStringNotContainsString('role=', $html);
    }

    public function testDangerColor(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Delete" icon="internal:delete" url="/delete" color="danger" />');

        self::assertStringContainsString('class="dropdown-item dropdown-item-variant-danger"', $html);
        self::assertStringNotContainsString('color=', $html);
    }

    public function testUnknownColorIsIgnored(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Edit" url="/edit" color="purple" />');

        self::assertStringContainsString('class="dropdown-item"', $html);
        self::assertStringNotContainsString('purple', $html);
    }

    public function testFormItemWithCsrfTokenId(): void
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        static::getContainer()->get('request_stack')->push($request);

        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Archive" url="/archive" renderAsForm csrfTokenId="archive-order" />');

        self::assertMatchesRegularExpression('/<form action="\/archive" method="POST" id="ea-form-[^"]+"><input type="hidden" name="token" value="[^"]+"><\/form>/', $html);
        self::assertSame(1, preg_match('/name="token" value="([^"]+)"/', $html, $matches));
        self::assertTrue(static::getContainer()->get('security.csrf.token_manager')->isTokenValid(new CsrfToken('archive-order', html_entity_decode($matches[1]))));
    }

    public function testCsrfTokenIdIsIgnoredWhenItemIsNotForm(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Edit" url="/edit" csrfTokenId="edit-order" />');

        self::assertStringNotContainsString('<form', $html);
        self::assertStringNotContainsString('<input', $html);
        self::assertStringNotContainsString('edit-order', $html);
    }

    public function testLabelOfDisabledItemIsEscaped(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="{{ label }}" url="/edit" disabled />', ['label' => '<b>Edit</b>']);

        self::assertStringContainsString('&lt;b&gt;Edit&lt;/b&gt;', $html);
    }

    public function testDisabledDangerItemKeepsBothClasses(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Delete" url="/delete" color="danger" disabled class="order-delete" />');

        self::assertStringContainsString('class="dropdown-item dropdown-item-variant-danger disabled order-delete"', $html);
        self::assertStringNotContainsString('href=', $html);
    }

    public function testDisabledSelectableItemKeepsCheckedState(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Dark" url="/dark" selected="{{ true }}" disabled />');

        self::assertStringContainsString('aria-checked="true"', $html);
        self::assertStringContainsString('aria-disabled="true"', $html);
        self::assertStringNotContainsString('href=', $html);
    }

    public function testEnabledFormItemWithoutCsrfTokenIdHasNoToken(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Archive" url="/archive" renderAsForm disabled="{{ false }}" />');

        self::assertMatchesRegularExpression('/<form action="\/archive" method="POST" id="ea-form-[^"]+"><\/form>/', $html);
        self::assertStringContainsString('data-ea-action-form-id=', $html);
    }

    #[DataProvider('provideConflictingAttributes')]
    public function testCustomAttributesDontOverrideDisabledState(string $attributes): void
    {
        $html = $this->renderItem(sprintf('<twig:ea:ActionMenu:ActionList:Item label="Export" url="/export" color="danger" disabled %s />', $attributes));

        self::assertStringNotContainsString('href=', $html);
        self::assertSame(1, substr_count($html, 'tabindex='));
        self::assertStringContainsString('tabindex="-1"', $html);
        self::assertSame(1, substr_count($html, 'aria-disabled='));
        self::assertStringContainsString('aria-disabled="true"', $html);
        self::assertSame(1, substr_count($html, 'role='));
        self::assertStringContainsString('role="link"', $html);
        self::assertStringContainsString('class="dropdown-item dropdown-item-variant-danger disabled custom"', $html);
        self::assertStringContainsString('data-order-id="42"', $html);
    }

    public static function provideConflictingAttributes(): iterable
    {
        yield 'component attributes' => ['class="custom" href="/export" tabindex="0" role="button" aria-disabled="false" data-order-id="42"'];
        yield 'htmlAttributes prop' => [':htmlAttributes="{class: \'custom\', href: \'/export\', tabindex: \'0\', role: \'button\', \'aria-disabled\': \'false\', \'data-order-id\': \'42\'}"'];
    }

    public function testClassOfHtmlAttributesIsMergedWithDefaults(): void
    {
        $html = $this->renderItem('<twig:ea:ActionMenu:ActionList:Item label="Edit" url="/edit" class="my-item" :htmlAttributes="{class: \'custom\', tabindex: \'0\'}" />');

        self::assertStringContainsString('class="dropdown-item custom my-item"', $html);
        self::assertStringContainsString('tabindex="0"', $html);
        self::assertStringContainsString('href="/edit"', $html);
    }
}
