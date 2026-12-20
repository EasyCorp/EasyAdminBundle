<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Radius;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Spacing;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Rendering tests for the <twig:ea:ToggleGroup> and <twig:ea:ToggleGroup:Item> components.
 */
final class ToggleGroupTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultGroup(): void
    {
        self::assertSame(
            '<div class="ea-toggle-group" role="group" data-ea-toggle-group="single"></div>',
            $this->render('<twig:ea:ToggleGroup />')
        );
    }

    public function testGroupProps(): void
    {
        self::assertSame(
            '<div class="ea-toggle-group ea-toggle-group-separated ea-toggle-group-gap-sm ea-toggle-group-sm ea-rounded-full" role="group" data-ea-toggle-group="multiple" aria-label="Text alignment"></div>',
            $this->render('<twig:ea:ToggleGroup aria-label="Text alignment" gap="sm" size="sm" radius="full" multiple />')
        );
    }

    public function testGroupAcceptsEnumsForSizeAndRadius(): void
    {
        self::assertSame(
            '<div class="ea-toggle-group ea-toggle-group-lg ea-rounded-none" role="group" data-ea-toggle-group="single"></div>',
            $this->render('<twig:ea:ToggleGroup size="{{ size }}" radius="{{ radius }}" />', ['size' => Size::Large, 'radius' => Radius::None])
        );
    }

    #[TestWith(['none', 'ea-toggle-group'])]
    #[TestWith([Spacing::None, 'ea-toggle-group'])]
    #[TestWith(['xs', 'ea-toggle-group ea-toggle-group-separated ea-toggle-group-gap-xs'])]
    #[TestWith(['md', 'ea-toggle-group ea-toggle-group-separated ea-toggle-group-gap-md'])]
    #[TestWith([Spacing::ExtraLarge, 'ea-toggle-group ea-toggle-group-separated ea-toggle-group-gap-xl'])]
    public function testGroupGap(string|Spacing $gap, string $expectedCssClass): void
    {
        self::assertSame(
            sprintf('<div class="%s" role="group" data-ea-toggle-group="single"></div>', $expectedCssClass),
            $this->render('<twig:ea:ToggleGroup gap="{{ gap }}" />', ['gap' => $gap])
        );
    }

    public function testGroupIgnoresUnknownOptionValues(): void
    {
        self::assertSame(
            '<div class="ea-toggle-group" role="group" data-ea-toggle-group="single"></div>',
            $this->render('<twig:ea:ToggleGroup gap="huge" size="md" radius="huge" />')
        );
    }

    public function testExtraAttributesAreMergedIntoTheGroup(): void
    {
        self::assertSame(
            '<div class="ea-toggle-group mb-3" role="group" data-ea-toggle-group="single" id="view-mode"></div>',
            $this->render('<twig:ea:ToggleGroup class="mb-3" id="view-mode" />')
        );
    }

    public function testGroupEscapesItsAriaLabel(): void
    {
        self::assertSame(
            '<div class="ea-toggle-group" role="group" data-ea-toggle-group="single" aria-label="&lt;b&gt;Alignment&lt;/b&gt;"></div>',
            $this->render('<twig:ea:ToggleGroup aria-label="{{ label }}" />', ['label' => '<b>Alignment</b>'])
        );
    }

    public function testGroupRendersItsItems(): void
    {
        self::assertSame(
            '<div class="ea-toggle-group" role="group" data-ea-toggle-group="single">'
            .'<button class="ea-toggle-group-item" type="button" aria-pressed="true">Day</button>'
            .'<button class="ea-toggle-group-item" type="button" aria-pressed="false">Week</button>'
            .'</div>',
            $this->render('<twig:ea:ToggleGroup><twig:ea:ToggleGroup:Item selected>Day</twig:ea:ToggleGroup:Item><twig:ea:ToggleGroup:Item>Week</twig:ea:ToggleGroup:Item></twig:ea:ToggleGroup>')
        );
    }

    public function testButtonItem(): void
    {
        self::assertSame(
            '<button class="ea-toggle-group-item" type="button" aria-pressed="false">Bold</button>',
            $this->render('<twig:ea:ToggleGroup:Item>Bold</twig:ea:ToggleGroup:Item>')
        );
    }

    public function testSelectedDisabledButtonItemWithValue(): void
    {
        self::assertSame(
            '<button class="ea-toggle-group-item" type="button" aria-pressed="true" value="bold" disabled>Bold</button>',
            $this->render('<twig:ea:ToggleGroup:Item value="bold" selected disabled>Bold</twig:ea:ToggleGroup:Item>')
        );
    }

    public function testLinkItem(): void
    {
        self::assertSame(
            '<a class="ea-toggle-group-item" href="/admin/product?status=draft">Drafts</a>',
            $this->render('<twig:ea:ToggleGroup:Item href="/admin/product?status=draft">Drafts</twig:ea:ToggleGroup:Item>')
        );
    }

    public function testSelectedLinkItem(): void
    {
        self::assertSame(
            '<a class="ea-toggle-group-item" href="/admin/product" aria-current="true">All</a>',
            $this->render('<twig:ea:ToggleGroup:Item href="/admin/product" selected>All</twig:ea:ToggleGroup:Item>')
        );
    }

    public function testSelectedLinkItemCanChangeTheTypeOfCurrentItem(): void
    {
        self::assertSame(
            '<a class="ea-toggle-group-item" href="/admin/product" aria-current="page">All</a>',
            $this->render('<twig:ea:ToggleGroup:Item href="/admin/product" selected aria-current="page">All</twig:ea:ToggleGroup:Item>')
        );
    }

    public function testDisabledLinkItemHasNoUrl(): void
    {
        self::assertSame(
            '<a class="ea-toggle-group-item" aria-disabled="true" tabindex="-1">Archived</a>',
            $this->render('<twig:ea:ToggleGroup:Item href="/admin/product?status=archived" disabled>Archived</twig:ea:ToggleGroup:Item>')
        );
    }

    public function testRadioItem(): void
    {
        self::assertSame(
            '<label class="ea-toggle-group-item"><input class="ea-toggle-group-input" type="radio" name="view" value="list">List</label>',
            $this->render('<twig:ea:ToggleGroup:Item name="view" value="list">List</twig:ea:ToggleGroup:Item>')
        );
    }

    public function testSelectedDisabledCheckboxItem(): void
    {
        self::assertSame(
            '<label class="ea-toggle-group-item"><input class="ea-toggle-group-input" type="checkbox" name="days[]" value="mon" checked disabled>Monday</label>',
            $this->render('<twig:ea:ToggleGroup:Item name="days[]" type="checkbox" value="mon" selected disabled>Monday</twig:ea:ToggleGroup:Item>')
        );
    }

    public function testUnknownInputTypeIsRenderedAsRadio(): void
    {
        self::assertSame(
            '<label class="ea-toggle-group-item"><input class="ea-toggle-group-input" type="radio" name="view">List</label>',
            $this->render('<twig:ea:ToggleGroup:Item name="view" type="text">List</twig:ea:ToggleGroup:Item>')
        );
    }

    public function testInputItemMovesItsAccessibleNameAndInputAttributesToTheInput(): void
    {
        self::assertSame(
            '<label class="ea-toggle-group-item view-option" title="Grid"><input class="ea-toggle-group-input" type="radio" name="view" value="grid" aria-label="Grid" id="view-grid" required></label>',
            $this->render('<twig:ea:ToggleGroup:Item name="view" value="grid" aria-label="Grid" class="view-option" title="Grid" input:id="view-grid" input:required />')
        );
    }

    public function testItemWithIcon(): void
    {
        $html = $this->render('<twig:ea:ToggleGroup:Item icon="fa-solid fa-table-cells" aria-label="Grid" />');

        self::assertStringStartsWith('<button class="ea-toggle-group-item" type="button" aria-pressed="false" aria-label="Grid"><span ', $html);
        self::assertStringContainsString('ea-toggle-group-item-icon', $html);
        self::assertStringEndsWith('</span></button>', $html);
    }

    public function testExtraAttributesAreMergedIntoTheItem(): void
    {
        self::assertSame(
            '<button class="ea-toggle-group-item fw-bold" type="button" aria-pressed="false" data-format="bold">Bold</button>',
            $this->render('<twig:ea:ToggleGroup:Item class="fw-bold" data-format="bold">Bold</twig:ea:ToggleGroup:Item>')
        );
    }

    public function testItemEscapesItsTextProps(): void
    {
        self::assertSame(
            '<label class="ea-toggle-group-item"><input class="ea-toggle-group-input" type="radio" name="a&quot;b" value="&lt;x&gt;">X</label>',
            $this->render('<twig:ea:ToggleGroup:Item name="{{ name }}" value="{{ value }}">X</twig:ea:ToggleGroup:Item>', ['name' => 'a"b', 'value' => '<x>'])
        );
    }

    public function testAriaLabelNamesTheGroupAndEachKindOfItem(): void
    {
        self::assertSame(
            '<div class="ea-toggle-group" role="group" data-ea-toggle-group="single" aria-label="Color scheme">'
            .'<button class="ea-toggle-group-item" type="button" aria-pressed="false" aria-label="Light"></button>'
            .'<a class="ea-toggle-group-item" href="/dark" aria-label="Dark"></a>'
            .'<label class="ea-toggle-group-item"><input class="ea-toggle-group-input" type="radio" name="scheme" aria-label="System"></label>'
            .'</div>',
            $this->render('<twig:ea:ToggleGroup aria-label="Color scheme"><twig:ea:ToggleGroup:Item aria-label="Light" /><twig:ea:ToggleGroup:Item href="/dark" aria-label="Dark" /><twig:ea:ToggleGroup:Item name="scheme" aria-label="System" /></twig:ea:ToggleGroup>')
        );
    }

    public function testItemEscapesItsAriaLabel(): void
    {
        self::assertSame(
            '<button class="ea-toggle-group-item" type="button" aria-pressed="false" aria-label="&quot;Bold&quot; &lt;b&gt;"></button>',
            $this->render('<twig:ea:ToggleGroup:Item aria-label="{{ label }}" />', ['label' => '"Bold" <b>'])
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    private function render(string $template, array $context = []): string
    {
        $html = static::getContainer()->get('twig')->createTemplate($template)->render($context);

        // depending on the TwigComponent version, boolean attributes are rendered with or without an empty value
        $html = preg_replace('/ (checked|disabled|required)=""/', ' $1', $html);

        return trim(preg_replace('/>\s+</', '><', $html));
    }
}
