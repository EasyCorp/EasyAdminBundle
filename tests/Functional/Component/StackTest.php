<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Orientation;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Spacing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Rendering tests for the <twig:ea:Stack> component.
 */
final class StackTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultStackIsVerticalWithTheMediumGap(): void
    {
        self::assertSame(
            '<div class="ea-stack"><p>Billing address</p><p>Shipping address</p></div>',
            $this->renderStack('<twig:ea:Stack><p>Billing address</p><p>Shipping address</p></twig:ea:Stack>')
        );
    }

    public function testHorizontalStack(): void
    {
        self::assertSame(
            '<div class="ea-stack ea-stack-horizontal"></div>',
            $this->renderStack('<twig:ea:Stack orientation="horizontal" />')
        );
    }

    public function testExplicitVerticalOrientationEmitsNoClass(): void
    {
        self::assertSame(
            '<div class="ea-stack"></div>',
            $this->renderStack('<twig:ea:Stack orientation="vertical" />')
        );
    }

    public function testOrientationAsEnum(): void
    {
        self::assertSame(
            '<div class="ea-stack ea-stack-horizontal"></div>',
            $this->renderStack('<twig:ea:Stack orientation="{{ orientation }}" />', ['orientation' => Orientation::Horizontal])
        );
        self::assertSame(
            '<div class="ea-stack"></div>',
            $this->renderStack('<twig:ea:Stack orientation="{{ orientation }}" />', ['orientation' => Orientation::Vertical])
        );
    }

    #[DataProvider('provideGaps')]
    public function testGapAsString(string $gap, string $expectedClass): void
    {
        self::assertSame(
            sprintf('<div class="%s"></div>', $expectedClass),
            $this->renderStack(sprintf('<twig:ea:Stack gap="%s" />', $gap))
        );
    }

    #[DataProvider('provideGaps')]
    public function testGapAsEnum(string $gap, string $expectedClass): void
    {
        self::assertSame(
            sprintf('<div class="%s"></div>', $expectedClass),
            $this->renderStack('<twig:ea:Stack gap="{{ gap }}" />', ['gap' => Spacing::from($gap)])
        );
    }

    public static function provideGaps(): iterable
    {
        yield 'none' => ['none', 'ea-stack ea-stack-gap-none'];
        yield 'xs' => ['xs', 'ea-stack ea-stack-gap-xs'];
        yield 'sm' => ['sm', 'ea-stack ea-stack-gap-sm'];
        yield 'md emits no class' => ['md', 'ea-stack'];
        yield 'lg' => ['lg', 'ea-stack ea-stack-gap-lg'];
        yield 'xl' => ['xl', 'ea-stack ea-stack-gap-xl'];
    }

    #[DataProvider('provideAlignments')]
    public function testAlign(string $align): void
    {
        self::assertSame(
            sprintf('<div class="ea-stack ea-stack-align-%s"></div>', $align),
            $this->renderStack(sprintf('<twig:ea:Stack align="%s" />', $align))
        );
    }

    public static function provideAlignments(): iterable
    {
        foreach (['start', 'center', 'end', 'stretch', 'baseline'] as $align) {
            yield $align => [$align];
        }
    }

    #[DataProvider('provideJustifications')]
    public function testJustify(string $justify): void
    {
        self::assertSame(
            sprintf('<div class="ea-stack ea-stack-justify-%s"></div>', $justify),
            $this->renderStack(sprintf('<twig:ea:Stack justify="%s" />', $justify))
        );
    }

    public static function provideJustifications(): iterable
    {
        foreach (['start', 'center', 'end', 'between'] as $justify) {
            yield $justify => [$justify];
        }
    }

    public function testWrap(): void
    {
        self::assertSame(
            '<div class="ea-stack ea-stack-wrap"></div>',
            $this->renderStack('<twig:ea:Stack wrap />')
        );
    }

    public function testUnknownValuesEmitNoClass(): void
    {
        self::assertSame(
            '<div class="ea-stack"></div>',
            $this->renderStack('<twig:ea:Stack orientation="diagonal" gap="huge" align="middle" justify="around" />')
        );
    }

    public function testNullValuesEmitNoClass(): void
    {
        self::assertSame(
            '<div class="ea-stack"></div>',
            $this->renderStack('<twig:ea:Stack orientation="{{ value }}" gap="{{ value }}" align="{{ value }}" justify="{{ value }}" wrap="{{ value }}" />', ['value' => null])
        );
    }

    public function testExtraAttributesAreMergedIntoTheRootElement(): void
    {
        self::assertSame(
            '<div class="ea-stack ea-stack-horizontal toolbar" id="product-actions" role="toolbar" aria-label="Product actions"></div>',
            $this->renderStack('<twig:ea:Stack orientation="horizontal" class="toolbar" id="product-actions" role="toolbar" aria-label="Product actions" />')
        );
    }

    public function testExtraAttributesAreEscaped(): void
    {
        self::assertSame(
            '<div class="ea-stack" title="&lt;script&gt;alert(1)&lt;/script&gt;"></div>',
            $this->renderStack('<twig:ea:Stack title="{{ title }}" />', ['title' => '<script>alert(1)</script>'])
        );
    }

    public function testNestedStackDoesNotInheritThePropsOfItsParent(): void
    {
        self::assertSame(
            '<div class="ea-stack ea-stack-horizontal ea-stack-gap-lg ea-stack-align-center ea-stack-justify-between ea-stack-wrap"><div class="ea-stack"><span>Name</span></div></div>',
            $this->renderStack('<twig:ea:Stack orientation="horizontal" gap="lg" align="center" justify="between" wrap><twig:ea:Stack><span>Name</span></twig:ea:Stack></twig:ea:Stack>')
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderStack(string $template, array $context = []): string
    {
        return trim(static::getContainer()->get('twig')->createTemplate($template)->render($context));
    }
}
