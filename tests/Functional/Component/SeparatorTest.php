<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Orientation;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Rendering tests for the <twig:ea:Separator> component.
 */
final class SeparatorTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultSeparatorIsHorizontalAndDecorative(): void
    {
        self::assertSame(
            '<div class="ea-separator" role="none"></div>',
            $this->renderSeparator('<twig:ea:Separator />')
        );
    }

    public function testVerticalSeparator(): void
    {
        self::assertSame(
            '<span class="ea-separator ea-separator-vertical" role="none"></span>',
            $this->renderSeparator('<twig:ea:Separator orientation="vertical" />')
        );
    }

    public function testVerticalSeparatorAsEnum(): void
    {
        self::assertSame(
            '<span class="ea-separator ea-separator-vertical" role="none"></span>',
            $this->renderSeparator('<twig:ea:Separator orientation="{{ orientation }}" />', ['orientation' => Orientation::Vertical])
        );
    }

    public function testHorizontalSeparatorAsEnum(): void
    {
        self::assertSame(
            '<div class="ea-separator" role="none"></div>',
            $this->renderSeparator('<twig:ea:Separator orientation="{{ orientation }}" />', ['orientation' => Orientation::Horizontal])
        );
    }

    public function testSemanticSeparator(): void
    {
        self::assertSame(
            '<div class="ea-separator" role="separator"></div>',
            $this->renderSeparator('<twig:ea:Separator decorative="{{ false }}" />')
        );
    }

    public function testSemanticVerticalSeparatorExposesItsOrientation(): void
    {
        self::assertSame(
            '<span class="ea-separator ea-separator-vertical" role="separator" aria-orientation="vertical"></span>',
            $this->renderSeparator('<twig:ea:Separator orientation="vertical" decorative="{{ false }}" />')
        );
    }

    public function testSeparatorWithLabel(): void
    {
        self::assertSame(
            '<div class="ea-separator ea-separator-with-label" role="none"><span class="ea-separator-label">or</span></div>',
            $this->renderSeparator('<twig:ea:Separator>or</twig:ea:Separator>')
        );
    }

    public function testWhitespaceOnlyContentIsNotALabel(): void
    {
        self::assertSame(
            '<div class="ea-separator" role="none"></div>',
            $this->renderSeparator('<twig:ea:Separator>{{ "  \n  " }}</twig:ea:Separator>')
        );
    }

    public function testSemanticSeparatorUsesItsLabelAsAccessibleName(): void
    {
        $html = $this->renderSeparator('<twig:ea:Separator orientation="vertical" decorative="{{ false }}">or</twig:ea:Separator>');

        self::assertMatchesRegularExpression(
            '#^<span class="ea-separator ea-separator-vertical ea-separator-with-label" role="separator" aria-orientation="vertical" aria-labelledby="(ea-separator-label-\d+)"><span class="ea-separator-label" id="\1">or</span></span>$#',
            $html
        );
    }

    public function testVerticalSeparatorCanBeUsedInsideAParagraph(): void
    {
        $crawler = new Crawler($this->renderSeparator('<p>Profile <twig:ea:Separator orientation="vertical" /> Security</p>'));

        self::assertSame('Profile Security', $crawler->filter('p')->text());
        self::assertCount(1, $crawler->filter('p > .ea-separator'));
    }

    public function testAriaLabelOfTheCallerIsTheAccessibleName(): void
    {
        self::assertSame(
            '<div class="ea-separator ea-separator-with-label" role="separator" aria-label="Archived records"><span class="ea-separator-label">Archive</span></div>',
            $this->renderSeparator('<twig:ea:Separator decorative="{{ false }}" aria-label="Archived records">Archive</twig:ea:Separator>')
        );
    }

    public function testTranslatableAriaLabel(): void
    {
        self::assertSame(
            '<div class="ea-separator" role="separator" aria-label="Archived records"></div>',
            $this->renderSeparator('<twig:ea:Separator decorative="{{ false }}" aria-label="{{ name }}" />', ['name' => new TranslatableMessage('Archived records')])
        );
    }

    public function testDecorativeSeparatorIgnoresTheAccessibleNameOfTheCaller(): void
    {
        self::assertSame(
            '<div class="ea-separator" role="none"></div>',
            $this->renderSeparator('<twig:ea:Separator aria-label="Archived records" aria-labelledby="archive-heading" />')
        );
    }

    public function testLabelIsRenderedOnlyOnce(): void
    {
        self::assertSame(
            '<div class="ea-separator ea-separator-with-label" role="none"><span class="ea-separator-label">1</span></div>',
            $this->renderSeparator('<twig:ea:Separator>{{ counter.next }}</twig:ea:Separator>', ['counter' => new class {
                private int $calls = 0;

                public function next(): int
                {
                    return ++$this->calls;
                }
            }])
        );
    }

    public function testAriaLabelledbyOfTheCallerIsTheAccessibleName(): void
    {
        self::assertSame(
            '<div class="ea-separator ea-separator-with-label" role="separator" aria-labelledby="archive-heading"><span class="ea-separator-label">Archive</span></div>',
            $this->renderSeparator('<twig:ea:Separator decorative="{{ false }}" aria-labelledby="archive-heading">Archive</twig:ea:Separator>')
        );
    }

    #[DataProvider('provideEmptyAccessibleNames')]
    public function testEmptyAccessibleNameOfTheCallerIsIgnored(string $attributes): void
    {
        $html = $this->renderSeparator(sprintf('<twig:ea:Separator decorative="{{ false }}" %s>Archive</twig:ea:Separator>', $attributes));

        self::assertMatchesRegularExpression('# aria-labelledby="(ea-separator-label-\d+)".* id="\1">Archive</span>#', $html);
    }

    public static function provideEmptyAccessibleNames(): iterable
    {
        yield 'null aria-label' => ['aria-label="{{ null }}"'];
        yield 'null aria-labelledby' => ['aria-labelledby="{{ null }}"'];
        yield 'blank aria-label' => ['aria-label=" "'];
    }

    public function testDecorativeSeparatorWithLabelHasNoAccessibleName(): void
    {
        self::assertStringNotContainsString('aria-labelledby', $this->renderSeparator('<twig:ea:Separator>or</twig:ea:Separator>'));
    }

    public function testUnknownOrientationRendersAHorizontalSeparator(): void
    {
        self::assertSame(
            '<div class="ea-separator" role="separator"></div>',
            $this->renderSeparator('<twig:ea:Separator orientation="diagonal" decorative="{{ false }}" />')
        );
    }

    public function testExtraAttributesAreMergedIntoTheRootElement(): void
    {
        self::assertSame(
            '<div class="ea-separator my-3" role="none" id="billing-separator" data-turbo="false"></div>',
            $this->renderSeparator('<twig:ea:Separator class="my-3" id="billing-separator" data-turbo="false" />')
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderSeparator(string $template, array $context = []): string
    {
        return trim(static::getContainer()->get('twig')->createTemplate($template)->render($context));
    }
}
