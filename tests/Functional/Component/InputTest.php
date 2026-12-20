<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Rendering tests for the <twig:ea:Input> component.
 */
final class InputTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultInputUsesTheClassesOfTheFormTheme(): void
    {
        self::assertSame(
            '<input type="text" class="form-control ea-input">',
            $this->renderInput('<twig:ea:Input />')
        );
    }

    public function testInputAttributes(): void
    {
        self::assertSame(
            '<input type="email" class="form-control ea-input" name="contact[email]" value="ana@example.com" placeholder="you@example.com" disabled readonly required>',
            $this->renderInput('<twig:ea:Input type="email" name="contact[email]" value="ana@example.com" placeholder="you@example.com" disabled readonly required />')
        );
    }

    public function testZeroIsRenderedAsAValue(): void
    {
        self::assertSame(
            '<input type="number" class="form-control ea-input" value="0">',
            $this->renderInput('<twig:ea:Input type="number" value="{{ 0 }}" />')
        );
    }

    public function testInvalidInputHasTheErrorStyleAndAriaInvalid(): void
    {
        self::assertSame(
            '<input type="text" class="form-control ea-input is-invalid" aria-invalid="true">',
            $this->renderInput('<twig:ea:Input invalid />')
        );
    }

    #[TestWith(['sm', 'form-control ea-input ea-input-sm'])]
    #[TestWith(['md', 'form-control ea-input'])]
    #[TestWith(['lg', 'form-control ea-input ea-input-lg'])]
    public function testSize(string $size, string $expectedCssClass): void
    {
        self::assertSame(
            sprintf('<input type="text" class="%s">', $expectedCssClass),
            $this->renderInput(sprintf('<twig:ea:Input size="%s" />', $size))
        );
    }

    public function testSizeAcceptsTheSizeEnum(): void
    {
        self::assertSame(
            '<input type="text" class="form-control ea-input ea-input-lg">',
            $this->renderInput('<twig:ea:Input size="{{ enum(\'EasyCorp\\\\Bundle\\\\EasyAdminBundle\\\\Twig\\\\Component\\\\Option\\\\Size\').Large }}" />')
        );
    }

    public function testExtraAttributesAreAddedToTheInput(): void
    {
        self::assertSame(
            '<input type="search" class="form-control ea-input w-auto" name="query" id="product-search" aria-describedby="product-search_help" autocomplete="off">',
            $this->renderInput('<twig:ea:Input type="search" name="query" class="w-auto" id="product-search" aria-describedby="product-search_help" autocomplete="off" />')
        );
    }

    public function testTextPropsAreEscaped(): void
    {
        self::assertSame(
            '<input type="text" class="form-control ea-input" name="a&quot;b" value="&quot;&gt;&lt;script&gt;" placeholder="&lt;b&gt;">',
            $this->renderInput('<twig:ea:Input name="{{ \'a"b\' }}" value="{{ \'"><script>\' }}" placeholder="{{ \'<b>\' }}" />')
        );
    }

    public function testPlaceholderAcceptsATranslatableMessage(): void
    {
        self::assertSame(
            '<input type="text" class="form-control ea-input" placeholder="Save changes">',
            $this->renderInput('<twig:ea:Input placeholder="{{ t(\'action.save\', {}, \'EasyAdminBundle\') }}" />')
        );
    }

    /**
     * TwigComponent 2.x renders boolean attributes as 'disabled' and 3.x as 'disabled=""',
     * so the output is normalized to the first form.
     */
    private function renderInput(string $template): string
    {
        $html = static::getContainer()->get('twig')->createTemplate($template)->render();

        return trim(preg_replace('/ (checked|disabled|multiple|readonly|required)=""/', ' $1', $html));
    }
}
