<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use Composer\InstalledVersions;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Rendering tests for the <twig:ea:Icon> component.
 */
final class IconTest extends AbstractFieldFunctionalTestCase
{
    public function testWithoutSize(): void
    {
        $html = $this->renderIcon('<twig:ea:Icon name="fa-solid fa-user"/>');

        $this->assertWrapperCssClass('icon', $html);
        self::assertStringContainsString('<i class="fa-solid fa-user"></i>', $html);
    }

    public function testSize(): void
    {
        $this->assertWrapperCssClass('icon ea-icon-lg', $this->renderIcon('<twig:ea:Icon name="fa-solid fa-user" size="lg"/>'));
    }

    public function testSizeAsEnum(): void
    {
        $this->assertWrapperCssClass('icon ea-icon-sm', $this->renderIcon('<twig:ea:Icon name="fa-solid fa-user" size="{{ size }}"/>', ['size' => Size::Small]));
    }

    public function testUnknownSizeRendersNoSizeClass(): void
    {
        $this->assertWrapperCssClass('icon', $this->renderIcon('<twig:ea:Icon name="fa-solid fa-user" size="xl"/>'));
    }

    public function testSizeIsMergedWithCustomCssClass(): void
    {
        $this->assertWrapperCssClass('icon ea-icon-md text-danger', $this->renderIcon('<twig:ea:Icon name="fa-solid fa-user" size="md" class="text-danger"/>'));
    }

    public function testSizeOfInternalIcon(): void
    {
        $html = $this->renderIcon('<twig:ea:Icon name="filetypes:document" size="lg"/>');

        $this->assertWrapperCssClass('icon ea-icon-lg', $html);
        self::assertStringContainsString('<svg', $html);
    }

    #[DataProvider('filetypeIconProvider')]
    public function testFiletypeIconDoesNotEmbedStyles(string $iconName): void
    {
        $html = $this->renderIcon(sprintf('<twig:ea:Icon name="filetypes:%s"/>', $iconName));
        $icon = new Crawler($html);

        self::assertCount(1, $icon->filter('svg'));
        self::assertCount(0, $icon->filter('style, [style]'), sprintf('The "%s" filetype icon has inline styles that a strict CSP blocks.', $iconName));
    }

    public static function filetypeIconProvider(): iterable
    {
        foreach ((array) glob(__DIR__.'/../../../assets/icons/filetypes/*.svg') as $path) {
            $iconName = basename($path, '.svg');
            yield $iconName => [$iconName];
        }
    }

    public function testSizeOfDropdownItemIcon(): void
    {
        $html = $this->renderIcon('<twig:ea:ActionMenu:ActionList:Item label="Edit" url="/edit" icon="fa-solid fa-user" icon:size="lg"/>');

        self::assertMatchesRegularExpression('/<span\s+class="icon ea-icon-lg" aria-hidden="true">\s*<i class="fa-solid fa-user"><\/i>/', $html);
    }

    public function testIconIsDecorativeByDefault(): void
    {
        $icon = $this->renderIconElement('<twig:ea:Icon name="fa-solid fa-user"/>');

        self::assertSame('true', $icon->attr('aria-hidden'));
        self::assertNull($icon->attr('role'));
        self::assertNull($icon->attr('aria-label'));
    }

    #[DataProvider('iconNameProvider')]
    public function testLabel(string $iconName): void
    {
        $icon = $this->renderIconElement(sprintf('<twig:ea:Icon name="%s" label="Warning"/>', $iconName));

        self::assertSame('img', $icon->attr('role'));
        self::assertSame('Warning', $icon->attr('aria-label'));
        self::assertNull($icon->attr('aria-hidden'));
    }

    public static function iconNameProvider(): iterable
    {
        yield 'FontAwesome icon' => ['fa-solid fa-triangle-exclamation'];
        yield 'internal icon' => ['internal:circle-exclamation'];
    }

    public function testLabelIsEscaped(): void
    {
        $html = $this->renderIcon('<twig:ea:Icon name="fa-solid fa-user" label="{{ label }}"/>', ['label' => '"><script>alert(1)</script>']);

        self::assertStringNotContainsString('<script>', $html);
        self::assertSame('"><script>alert(1)</script>', (new Crawler($html))->filter('span.icon')->attr('aria-label'));
    }

    public function testTranslatableLabelIsTranslated(): void
    {
        $icon = $this->renderIconElement('<twig:ea:Icon name="fa-solid fa-user" label="{{ t(\'action.close\', {}, \'EasyAdminBundle\') }}"/>');

        self::assertSame('img', $icon->attr('role'));
        self::assertSame('Close', $icon->attr('aria-label'));
        self::assertNull($icon->attr('aria-hidden'));
    }

    public function testStringLabelIsNotTranslated(): void
    {
        $icon = $this->renderIconElement('<twig:ea:Icon name="fa-solid fa-user" label="action.close"/>');

        self::assertSame('action.close', $icon->attr('aria-label'));
    }

    #[TestWith([''])]
    #[TestWith(['   '])]
    public function testEmptyLabelKeepsIconDecorative(string $label): void
    {
        $icon = $this->renderIconElement(sprintf('<twig:ea:Icon name="fa-solid fa-user" label="%s"/>', $label));

        self::assertSame('true', $icon->attr('aria-hidden'));
        self::assertNull($icon->attr('role'));
        self::assertNull($icon->attr('aria-label'));
    }

    public function testCustomAriaHiddenAttributeWins(): void
    {
        $html = $this->renderIcon('<twig:ea:Icon name="fa-solid fa-user" aria-hidden="false"/>');

        self::assertSame(1, substr_count($html, 'aria-hidden='));
        self::assertSame('false', (new Crawler($html))->filter('span.icon')->attr('aria-hidden'));
    }

    #[DataProvider('ariaLabellingAttributeProvider')]
    public function testIconLabelledWithAriaAttributeIsNotHidden(string $attribute): void
    {
        $icon = $this->renderIconElement(sprintf('<twig:ea:Icon name="fa-solid fa-user" %s="Warning"/>', $attribute));

        self::assertSame('img', $icon->attr('role'));
        self::assertSame('Warning', $icon->attr($attribute));
        self::assertNull($icon->attr('aria-hidden'));
    }

    public static function ariaLabellingAttributeProvider(): iterable
    {
        yield ['aria-label'];
        yield ['aria-labelledby'];
        yield ['title'];
    }

    public function testIconLabelledByMultipleElementsIsNotHidden(): void
    {
        $this->skipIfNonScalarAttributesAreNotSupported();

        $icon = $this->renderIconElement('<twig:ea:Icon name="fa-solid fa-user" aria-labelledby="{{ [\'status\', \'invoice\'] }}"/>');

        self::assertSame('img', $icon->attr('role'));
        self::assertSame('status invoice', $icon->attr('aria-labelledby'));
        self::assertNull($icon->attr('aria-hidden'));
    }

    public function testIconNamedWithRoleAndTitleIsNotHidden(): void
    {
        $icon = $this->renderIconElement('<twig:ea:Icon name="internal:circle-exclamation" role="img" title="Payment overdue"/>');

        self::assertSame('img', $icon->attr('role'));
        self::assertSame('Payment overdue', $icon->attr('title'));
        self::assertNull($icon->attr('aria-hidden'));
    }

    public function testLabelZeroIsNotEmpty(): void
    {
        $icon = $this->renderIconElement('<twig:ea:Icon name="fa-solid fa-user" label="0"/>');

        self::assertSame('img', $icon->attr('role'));
        self::assertSame('0', $icon->attr('aria-label'));
        self::assertNull($icon->attr('aria-hidden'));
    }

    #[TestWith(['aria-label=""'])]
    #[TestWith(['aria-label="{{ null }}"'])]
    #[TestWith(['aria-labelledby=""'])]
    #[TestWith(['aria-labelledby="{{ [] }}"'])]
    #[TestWith(['aria-labelledby="{{ [\'\', \' \'] }}"'])]
    #[TestWith(['aria-label="   "'])]
    #[TestWith(['title=" "'])]
    public function testIconWithEmptyAriaLabellingAttributeStaysDecorative(string $attribute): void
    {
        if (str_contains($attribute, '{{')) {
            $this->skipIfNonScalarAttributesAreNotSupported();
        }

        $icon = $this->renderIconElement(sprintf('<twig:ea:Icon name="fa-solid fa-user" %s/>', $attribute));

        self::assertSame('true', $icon->attr('aria-hidden'));
        self::assertNull($icon->attr('role'));
    }

    public function testLabelWithComponentFunction(): void
    {
        $icon = $this->renderIconElement("{{ component('ea:Icon', {name: 'internal:user', label: 'Account'}) }}");

        self::assertSame('img', $icon->attr('role'));
        self::assertSame('Account', $icon->attr('aria-label'));
        self::assertNull($icon->attr('aria-hidden'));
    }

    public function testLabelIsMergedWithCustomAttributes(): void
    {
        $icon = $this->renderIconElement('<twig:ea:Icon name="fa-solid fa-user" size="sm" label="Account" class="text-success" data-test="icon"/>');

        self::assertSame('icon ea-icon-sm text-success', $icon->attr('class'));
        self::assertSame('Account', $icon->attr('aria-label'));
        self::assertSame('icon', $icon->attr('data-test'));
    }

    private function skipIfNonScalarAttributesAreNotSupported(): void
    {
        if (version_compare(InstalledVersions::getVersion('symfony/ux-twig-component'), '3.0', '<')) {
            self::markTestSkipped('TwigComponent 2.x only supports scalar attributes.');
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderIcon(string $template, array $context = []): string
    {
        return static::getContainer()->get('twig')->createTemplate($template)->render($context);
    }

    private function renderIconElement(string $template): Crawler
    {
        return (new Crawler($this->renderIcon($template)))->filter('span.icon');
    }

    private function assertWrapperCssClass(string $expectedCssClass, string $html): void
    {
        self::assertMatchesRegularExpression(sprintf('/^<span\s+class="%s"[\s>]/', preg_quote($expectedCssClass, '/')), $html);
    }
}
