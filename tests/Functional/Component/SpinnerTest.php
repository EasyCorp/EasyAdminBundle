<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\SpinnerVariant;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Rendering tests for the <twig:ea:Spinner> component.
 */
final class SpinnerTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultSpinnerIsAnnouncedAsLoading(): void
    {
        self::assertSame(
            '<span class="ea-spinner ea-spinner-ring" role="status"><span class="visually-hidden">Loading</span></span>',
            $this->renderSpinner('<twig:ea:Spinner />')
        );
    }

    public function testDefaultLabelIsTranslated(): void
    {
        static::getContainer()->get('translator')->setLocale('es');

        self::assertSame(
            '<span class="ea-spinner ea-spinner-ring" role="status"><span class="visually-hidden">Cargando</span></span>',
            $this->renderSpinner('<twig:ea:Spinner />')
        );
    }

    #[DataProvider('provideVariants')]
    public function testVariants(string|SpinnerVariant $variant, string $expectedCssClass): void
    {
        self::assertSame(
            sprintf('<span class="ea-spinner %s" role="status"><span class="visually-hidden">Loading</span></span>', $expectedCssClass),
            $this->renderSpinner('<twig:ea:Spinner variant="{{ variant }}" />', ['variant' => $variant])
        );
    }

    public static function provideVariants(): iterable
    {
        foreach (SpinnerVariant::cases() as $variant) {
            yield $variant->value.' as string' => [$variant->value, 'ea-spinner-'.$variant->value];
            yield $variant->value.' as enum' => [$variant, 'ea-spinner-'.$variant->value];
        }

        yield 'unknown variants use the default one' => ['unknown', 'ea-spinner-ring'];
    }

    #[DataProvider('provideSizes')]
    public function testSizes(string $size, string $expectedCssClass): void
    {
        self::assertSame(
            sprintf('<span class="%s" role="status"><span class="visually-hidden">Loading</span></span>', $expectedCssClass),
            $this->renderSpinner(sprintf('<twig:ea:Spinner size="%s" />', $size))
        );
    }

    public static function provideSizes(): iterable
    {
        yield 'small' => ['sm', 'ea-spinner ea-spinner-ring ea-spinner-sm'];
        yield 'medium emits no class' => ['md', 'ea-spinner ea-spinner-ring'];
        yield 'large' => ['lg', 'ea-spinner ea-spinner-ring ea-spinner-lg'];
        yield 'unknown sizes are ignored' => ['xl', 'ea-spinner ea-spinner-ring'];
    }

    public function testSizeAcceptsTheSizeEnum(): void
    {
        self::assertSame(
            '<span class="ea-spinner ea-spinner-ring ea-spinner-lg" role="status"><span class="visually-hidden">Loading</span></span>',
            $this->renderSpinner('<twig:ea:Spinner size="{{ size }}" />', ['size' => Size::Large])
        );
    }

    public function testCustomLabel(): void
    {
        self::assertSame(
            '<span class="ea-spinner ea-spinner-ring" role="status"><span class="visually-hidden">Loading recent orders</span></span>',
            $this->renderSpinner('<twig:ea:Spinner label="Loading recent orders" />')
        );
    }

    public function testNullLabelUsesTheDefaultLabel(): void
    {
        self::assertSame(
            '<span class="ea-spinner ea-spinner-ring" role="status"><span class="visually-hidden">Loading</span></span>',
            $this->renderSpinner('<twig:ea:Spinner label="{{ label }}" />', ['label' => null])
        );
    }

    public function testTranslatableLabelIsTranslated(): void
    {
        static::getContainer()->get('translator')->setLocale('es');

        self::assertSame(
            '<span class="ea-spinner ea-spinner-ring" role="status"><span class="visually-hidden">Cargando</span></span>',
            $this->renderSpinner('<twig:ea:Spinner label="{{ label }}" />', ['label' => new TranslatableMessage('label.loading', [], 'EasyAdminBundle')])
        );
    }

    public function testLabelIsEscaped(): void
    {
        self::assertSame(
            '<span class="ea-spinner ea-spinner-ring" role="status"><span class="visually-hidden">&lt;b&gt;&quot;Orders&quot;&lt;/b&gt;</span></span>',
            $this->renderSpinner('<twig:ea:Spinner label="{{ label }}" />', ['label' => '<b>"Orders"</b>'])
        );
    }

    #[DataProvider('provideEmptyLabels')]
    public function testEmptyLabelMakesTheSpinnerDecorative(string $template, array $context): void
    {
        self::assertSame(
            '<span class="ea-spinner ea-spinner-ring ea-spinner-sm" aria-hidden="true"></span>',
            $this->renderSpinner($template, $context)
        );
    }

    public static function provideEmptyLabels(): iterable
    {
        yield 'empty string' => ['<twig:ea:Spinner size="sm" label="" />', []];
        yield 'blank string' => ['<twig:ea:Spinner size="sm" label=" " />', []];
        yield 'false' => ['<twig:ea:Spinner size="sm" label="{{ label }}" />', ['label' => false]];
    }

    public function testLabelZeroIsNotTreatedAsEmpty(): void
    {
        self::assertSame(
            '<span class="ea-spinner ea-spinner-ring" role="status"><span class="visually-hidden">0</span></span>',
            $this->renderSpinner('<twig:ea:Spinner label="{{ label }}" />', ['label' => '0'])
        );
    }

    public function testExtraAttributesAreMergedIntoTheRootElement(): void
    {
        self::assertSame(
            '<span class="ea-spinner ea-spinner-ring text-primary" role="status" id="orders-spinner"><span class="visually-hidden">Loading</span></span>',
            $this->renderSpinner('<twig:ea:Spinner class="text-primary" id="orders-spinner" />')
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderSpinner(string $template, array $context = []): string
    {
        return trim(static::getContainer()->get('twig')->createTemplate($template)->render($context));
    }
}
