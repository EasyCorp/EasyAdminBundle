<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Orientation;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Rendering tests for the <twig:ea:DescriptionList> component and its items.
 */
final class DescriptionListTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultListIsHorizontal(): void
    {
        self::assertSame(
            '<dl class="ea-description-list"></dl>',
            $this->render('<twig:ea:DescriptionList></twig:ea:DescriptionList>')
        );
    }

    public function testItemRendersItsLabelAndValue(): void
    {
        self::assertSame(
            '<dl class="ea-description-list"><div class="ea-description-list-item"><dt class="ea-description-list-label">Status</dt><dd class="ea-description-list-value">Paid</dd></div></dl>',
            $this->render('<twig:ea:DescriptionList><twig:ea:DescriptionList:Item label="Status">Paid</twig:ea:DescriptionList:Item></twig:ea:DescriptionList>')
        );
    }

    public function testVerticalOrientation(): void
    {
        self::assertSame(
            '<dl class="ea-description-list ea-description-list-vertical"></dl>',
            $this->render('<twig:ea:DescriptionList orientation="vertical"></twig:ea:DescriptionList>')
        );
    }

    #[TestWith([Orientation::Horizontal, '<dl class="ea-description-list"></dl>'])]
    #[TestWith([Orientation::Vertical, '<dl class="ea-description-list ea-description-list-vertical"></dl>'])]
    public function testOrientationAsEnum(Orientation $orientation, string $expectedHtml): void
    {
        self::assertSame(
            $expectedHtml,
            $this->render('<twig:ea:DescriptionList orientation="{{ orientation }}"></twig:ea:DescriptionList>', ['orientation' => $orientation])
        );
    }

    public function testUnknownOrientationIsRenderedAsHorizontal(): void
    {
        self::assertSame(
            '<dl class="ea-description-list"></dl>',
            $this->render('<twig:ea:DescriptionList orientation="grid"></twig:ea:DescriptionList>')
        );
    }

    #[TestWith(['sm', 'ea-description-list ea-description-list-sm'])]
    #[TestWith(['md', 'ea-description-list'])]
    #[TestWith(['lg', 'ea-description-list ea-description-list-lg'])]
    #[TestWith(['xl', 'ea-description-list'])]
    public function testSize(string $size, string $expectedCssClass): void
    {
        self::assertSame(
            sprintf('<dl class="%s"></dl>', $expectedCssClass),
            $this->render(sprintf('<twig:ea:DescriptionList size="%s"></twig:ea:DescriptionList>', $size))
        );
    }

    public function testSizeAsEnum(): void
    {
        self::assertSame(
            '<dl class="ea-description-list ea-description-list-lg"></dl>',
            $this->render('<twig:ea:DescriptionList size="{{ size }}"></twig:ea:DescriptionList>', ['size' => Size::Large])
        );
    }

    public function testDividedList(): void
    {
        self::assertSame(
            '<dl class="ea-description-list ea-description-list-sm ea-description-list-vertical ea-description-list-divided"></dl>',
            $this->render('<twig:ea:DescriptionList orientation="vertical" size="sm" divided></twig:ea:DescriptionList>')
        );
    }

    public function testLabelBlockReplacesTheLabelProp(): void
    {
        self::assertSame(
            '<dl class="ea-description-list"><div class="ea-description-list-item"><dt class="ea-description-list-label"><strong>Invoice</strong></dt><dd class="ea-description-list-value">INV-1</dd></div></dl>',
            $this->render('<twig:ea:DescriptionList><twig:ea:DescriptionList:Item label="Ignored"><twig:block name="label"><strong>Invoice</strong></twig:block>INV-1</twig:ea:DescriptionList:Item></twig:ea:DescriptionList>')
        );
    }

    public function testLabelPropIsEscaped(): void
    {
        self::assertStringContainsString(
            '<dt class="ea-description-list-label">&lt;script&gt;alert(1)&lt;/script&gt;</dt>',
            $this->render('<twig:ea:DescriptionList:Item label="{{ label }}">Value 1</twig:ea:DescriptionList:Item>', ['label' => '<script>alert(1)</script>'])
        );
    }

    public function testLabelPropAcceptsTranslatableObjects(): void
    {
        self::assertStringContainsString(
            '<dt class="ea-description-list-label">Edit</dt>',
            $this->render('<twig:ea:DescriptionList:Item label="{{ label }}">Value 1</twig:ea:DescriptionList:Item>', ['label' => new TranslatableMessage('action.edit', [], 'EasyAdminBundle')])
        );
    }

    public function testValueVariablesAreEscaped(): void
    {
        self::assertStringContainsString(
            '<dd class="ea-description-list-value">&lt;b&gt;O&#039;Reilly&lt;/b&gt;</dd>',
            $this->render('<twig:ea:DescriptionList:Item label="Author">{{ author }}</twig:ea:DescriptionList:Item>', ['author' => '<b>O\'Reilly</b>'])
        );
    }

    public function testListsCanBeNestedInsideValues(): void
    {
        self::assertSame(
            '<dl class="ea-description-list"><div class="ea-description-list-item"><dt class="ea-description-list-label">Server</dt><dd class="ea-description-list-value"><dl class="ea-description-list ea-description-list-vertical"><div class="ea-description-list-item"><dt class="ea-description-list-label">Hostname</dt><dd class="ea-description-list-value">web-03</dd></div></dl></dd></div></dl>',
            $this->render('<twig:ea:DescriptionList><twig:ea:DescriptionList:Item label="Server"><twig:ea:DescriptionList orientation="vertical"><twig:ea:DescriptionList:Item label="Hostname">{{ hostname }}</twig:ea:DescriptionList:Item></twig:ea:DescriptionList></twig:ea:DescriptionList:Item></twig:ea:DescriptionList>', ['hostname' => 'web-03'])
        );
    }

    public function testValueContentsAreNotEscaped(): void
    {
        self::assertStringContainsString(
            '<dd class="ea-description-list-value"><a href="/invoice">Invoice 1</a></dd>',
            $this->render('<twig:ea:DescriptionList:Item label="Invoice"><a href="/invoice">Invoice 1</a></twig:ea:DescriptionList:Item>')
        );
    }

    #[TestWith(['<twig:ea:DescriptionList:Item label="Notes"></twig:ea:DescriptionList:Item>'])]
    #[TestWith(['<twig:ea:DescriptionList:Item label="Notes" />'])]
    #[TestWith(['<twig:ea:DescriptionList:Item label="Notes">   </twig:ea:DescriptionList:Item>'])]
    #[TestWith(['<twig:ea:DescriptionList:Item label="Notes">{{ null }}</twig:ea:DescriptionList:Item>'])]
    #[TestWith(['<twig:ea:DescriptionList:Item label="Notes">{{ \'\' }}</twig:ea:DescriptionList:Item>'])]
    #[TestWith(['<twig:ea:DescriptionList:Item label="Notes">{{ false }}</twig:ea:DescriptionList:Item>'])]
    public function testEmptyValueDisplaysTheNullPlaceholder(string $template): void
    {
        self::assertSame(
            '<div class="ea-description-list-item"><dt class="ea-description-list-label">Notes</dt><dd class="ea-description-list-value"><span class="badge badge-secondary badge-variant-outline">Null</span></dd></div>',
            $this->render($template)
        );
    }

    public function testZeroIsNotAnEmptyValue(): void
    {
        self::assertStringContainsString(
            '<dd class="ea-description-list-value">0</dd>',
            $this->render('<twig:ea:DescriptionList:Item label="Stock">{{ 0 }}</twig:ea:DescriptionList:Item>')
        );
    }

    public function testNonBreakingSpaceIsNotAnEmptyValue(): void
    {
        self::assertStringContainsString(
            '<dd class="ea-description-list-value">&nbsp;</dd>',
            $this->render('<twig:ea:DescriptionList:Item label="Notes">&nbsp;</twig:ea:DescriptionList:Item>')
        );
    }

    public function testExtraAttributesAreMergedIntoTheRootElements(): void
    {
        self::assertSame(
            '<dl class="ea-description-list mb-3" id="order-details"><div class="ea-description-list-item is-highlighted" data-field="status"><dt class="ea-description-list-label">Status</dt><dd class="ea-description-list-value">Paid</dd></div></dl>',
            $this->render('<twig:ea:DescriptionList class="mb-3" id="order-details"><twig:ea:DescriptionList:Item label="Status" class="is-highlighted" data-field="status">Paid</twig:ea:DescriptionList:Item></twig:ea:DescriptionList>')
        );
    }

    public function testItemsCanBeRenderedInALoop(): void
    {
        $template = '<twig:ea:DescriptionList>{% for label, value in details %}<twig:ea:DescriptionList:Item label="{{ label }}">{{ value }} ({{ details|length }})</twig:ea:DescriptionList:Item>{% endfor %}</twig:ea:DescriptionList>';

        self::assertSame(
            '<dl class="ea-description-list"><div class="ea-description-list-item"><dt class="ea-description-list-label">Label 1</dt><dd class="ea-description-list-value">Value 1 (2)</dd></div><div class="ea-description-list-item"><dt class="ea-description-list-label">Label 2</dt><dd class="ea-description-list-value">Value 2 (2)</dd></div></dl>',
            $this->render($template, ['details' => ['Label 1' => 'Value 1', 'Label 2' => 'Value 2']])
        );
    }

    /**
     * The whitespace between tags is removed to compare the HTML structure,
     * because the component templates are indented.
     */
    private function render(string $template, array $context = []): string
    {
        $html = static::getContainer()->get('twig')->createTemplate($template)->render($context);

        return trim(preg_replace('/>\s+</', '><', $html));
    }
}
