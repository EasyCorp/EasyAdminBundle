<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Orientation;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Rendering tests for the <twig:ea:ButtonGroup> component and its sub-components.
 */
final class ButtonGroupTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultButtonGroupIsHorizontal(): void
    {
        self::assertSame(
            '<div class="ea-button-group" role="group"></div>',
            $this->render('<twig:ea:ButtonGroup></twig:ea:ButtonGroup>')
        );
    }

    public function testVerticalButtonGroup(): void
    {
        self::assertSame(
            '<div class="ea-button-group ea-button-group-vertical" role="group"></div>',
            $this->render('<twig:ea:ButtonGroup orientation="vertical"></twig:ea:ButtonGroup>')
        );
    }

    public function testVerticalButtonGroupWithOrientationEnum(): void
    {
        self::assertSame(
            '<div class="ea-button-group ea-button-group-vertical" role="group"></div>',
            $this->render('<twig:ea:ButtonGroup orientation="{{ orientation }}"></twig:ea:ButtonGroup>', ['orientation' => Orientation::Vertical])
        );
    }

    public function testUnknownOrientationIsHorizontal(): void
    {
        self::assertSame(
            '<div class="ea-button-group" role="group"></div>',
            $this->render('<twig:ea:ButtonGroup orientation="diagonal"></twig:ea:ButtonGroup>')
        );
    }

    public function testVerticalGroupHasNoAriaOrientation(): void
    {
        self::assertStringNotContainsString('aria-orientation', $this->render('<twig:ea:ButtonGroup orientation="vertical"></twig:ea:ButtonGroup>'));
    }

    public function testAriaLabelAttributeIsTheAccessibleNameOfTheGroup(): void
    {
        self::assertSame(
            '<div class="ea-button-group" role="group" aria-label="Pagination"></div>',
            $this->render('<twig:ea:ButtonGroup aria-label="Pagination"></twig:ea:ButtonGroup>')
        );
    }

    public function testAriaLabelAttributeIsEscaped(): void
    {
        self::assertSame(
            '<div class="ea-button-group" role="group" aria-label="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"></div>',
            $this->render('<twig:ea:ButtonGroup aria-label="{{ label }}"></twig:ea:ButtonGroup>', ['label' => '"><script>alert(1)</script>'])
        );
    }

    public function testExtraAttributesAreMergedIntoTheRootElement(): void
    {
        self::assertSame(
            '<div class="ea-button-group my-3" role="toolbar" id="invoice-actions"></div>',
            $this->render('<twig:ea:ButtonGroup class="my-3" role="toolbar" id="invoice-actions"></twig:ea:ButtonGroup>')
        );
    }

    public function testButtonsAreRenderedInsideTheGroup(): void
    {
        $html = $this->render(<<<'TWIG'
            <twig:ea:ButtonGroup aria-label="Invoice actions">
                <twig:ea:Button type="button">Previous</twig:ea:Button>
                <twig:ea:Button href="/invoices">View all</twig:ea:Button>
                <twig:ea:Button action="/invoices/1" method="DELETE">Delete</twig:ea:Button>
                <twig:ea:ButtonGroup:Text>Page 3 of 12</twig:ea:ButtonGroup:Text>
            </twig:ea:ButtonGroup>
            TWIG);

        self::assertStringStartsWith('<div class="ea-button-group" role="group" aria-label="Invoice actions">', $html);
        self::assertStringEndsWith('</div>', $html);
        self::assertStringContainsString('<button class="btn btn-secondary btn-outline" type="button"><span class="btn-label">Previous</span></button>', $html);
        self::assertStringContainsString('<a class="btn btn-secondary btn-outline" role="button" href="/invoices"><span class="btn-label">View all</span></a>', $html);
        self::assertStringContainsString('<form action="/invoices/1" method="POST">', $html);
        self::assertStringContainsString('<div class="ea-button-group-text">Page 3 of 12</div>', $html);
    }

    public function testActionMenuInsideTheGroup(): void
    {
        $html = $this->render(<<<'TWIG'
            <twig:ea:ButtonGroup aria-label="Save options">
                <twig:ea:Button color="primary" variant="solid" type="submit">Save</twig:ea:Button>
                <twig:ea:ActionMenu>
                    <twig:ea:ActionMenu:Button class="btn btn-primary btn-solid" aria-label="More save options" />
                    <twig:ea:ActionMenu:Overlay>
                        <twig:ea:ActionMenu:ActionList>
                            <twig:ea:ActionMenu:ActionList:Item label="Save and add another" url="/invoices/new" />
                        </twig:ea:ActionMenu:ActionList>
                    </twig:ea:ActionMenu:Overlay>
                </twig:ea:ActionMenu>
            </twig:ea:ButtonGroup>
            TWIG);

        // the CSS of the group joins the '.dropdown > .btn' children, so the menu must keep that structure
        self::assertMatchesRegularExpression('#<div\s+class="dropdown">\s*<a\s+class="dropdown-toggle btn btn-primary btn-solid"#', $html);
    }

    public function testNestedButtonGroups(): void
    {
        $html = $this->render(<<<'TWIG'
            <twig:ea:ButtonGroup aria-label="Message actions">
                <twig:ea:ButtonGroup aria-label="Navigation"></twig:ea:ButtonGroup>
            </twig:ea:ButtonGroup>
            TWIG);

        self::assertMatchesRegularExpression('#^<div class="ea-button-group" role="group" aria-label="Message actions">\s*<div class="ea-button-group" role="group" aria-label="Navigation"></div>\s*</div>$#', $html);
    }

    public function testDefaultText(): void
    {
        self::assertSame(
            '<div class="ea-button-group-text">Page 3 of 12</div>',
            $this->render('<twig:ea:ButtonGroup:Text>Page 3 of 12</twig:ea:ButtonGroup:Text>')
        );
    }

    #[TestWith(['sm', 'ea-button-group-text ea-button-group-text-sm'])]
    #[TestWith(['md', 'ea-button-group-text'])]
    #[TestWith(['lg', 'ea-button-group-text ea-button-group-text-lg'])]
    #[TestWith(['xl', 'ea-button-group-text'])]
    public function testTextSize(string $size, string $expectedCssClass): void
    {
        self::assertSame(
            sprintf('<div class="%s">100%%</div>', $expectedCssClass),
            $this->render(sprintf('<twig:ea:ButtonGroup:Text size="%s">100%%</twig:ea:ButtonGroup:Text>', $size))
        );
    }

    public function testTextSizeAcceptsTheSizeEnum(): void
    {
        self::assertSame(
            '<div class="ea-button-group-text ea-button-group-text-sm">100%</div>',
            $this->render('<twig:ea:ButtonGroup:Text size="{{ size }}">100%</twig:ea:ButtonGroup:Text>', ['size' => Size::Small])
        );
    }

    public function testTextWithNullSizeIsMedium(): void
    {
        self::assertSame(
            '<div class="ea-button-group-text">100%</div>',
            $this->render('<twig:ea:ButtonGroup:Text size="{{ size }}">100%</twig:ea:ButtonGroup:Text>', ['size' => null])
        );
    }

    public function testTextExtraAttributesAreMergedIntoTheRootElement(): void
    {
        self::assertSame(
            '<div class="ea-button-group-text text-muted" id="current-page">Page 3 of 12</div>',
            $this->render('<twig:ea:ButtonGroup:Text class="text-muted" id="current-page">Page 3 of 12</twig:ea:ButtonGroup:Text>')
        );
    }

    public function testStylesDontChangeBootstrapButtonGroups(): void
    {
        $css = file_get_contents(__DIR__.'/../../../assets/css/easyadmin-theme/button-groups.css');
        $css = preg_replace('#/\*.*?\*/#s', '', $css);
        preg_match_all('#([^{}]+)\{#', $css, $matches);

        foreach ($matches[1] as $selectorList) {
            // only the commas outside parentheses separate selectors
            $depth = 0;
            $selector = '';
            foreach (str_split($selectorList.',') as $char) {
                $depth += match ($char) {
                    '(' => 1, ')' => -1, default => 0,
                };
                if (',' === $char && 0 === $depth) {
                    self::assertStringStartsWith('.ea-button-group', trim($selector));
                    $selector = '';
                    continue;
                }
                $selector .= $char;
            }
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    private function render(string $template, array $context = []): string
    {
        return trim(static::getContainer()->get('twig')->createTemplate($template)->render($context));
    }
}
