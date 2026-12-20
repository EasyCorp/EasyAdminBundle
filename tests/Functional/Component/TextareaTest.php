<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Rendering tests for the <twig:ea:Textarea> component.
 */
final class TextareaTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultTextareaUsesTheClassesOfTheFormTheme(): void
    {
        self::assertSame(
            '<textarea class="form-control ea-textarea"></textarea>',
            $this->renderTextarea('<twig:ea:Textarea />')
        );
    }

    public function testTextareaAttributes(): void
    {
        self::assertSame(
            '<textarea class="form-control ea-textarea" name="product[description]" rows="6" placeholder="Describe the product" disabled readonly required></textarea>',
            $this->renderTextarea('<twig:ea:Textarea name="product[description]" rows="{{ 6 }}" placeholder="Describe the product" disabled readonly required />')
        );
    }

    public function testInvalidTextareaHasTheErrorStyleAndAriaInvalid(): void
    {
        self::assertSame(
            '<textarea class="form-control ea-textarea is-invalid" aria-invalid="true"></textarea>',
            $this->renderTextarea('<twig:ea:Textarea invalid />')
        );
    }

    public function testContentIsTheValueWithoutTheSurroundingWhitespace(): void
    {
        self::assertSame(
            "<textarea class=\"form-control ea-textarea\">First line\nSecond line</textarea>",
            $this->renderTextarea("<twig:ea:Textarea>\n    {{ \"First line\\nSecond line\" }}\n</twig:ea:Textarea>")
        );
    }

    public function testValuePropKeepsTheSurroundingWhitespace(): void
    {
        self::assertSame(
            "<textarea class=\"form-control ea-textarea\">  First line\n\n  Second line \n</textarea>",
            $this->renderTextareaWithValue("  First line\n\n  Second line \n")
        );
    }

    #[TestWith(["\nText"])]
    #[TestWith(["\r\nText"])]
    public function testLeadingLineBreakOfTheValuePropIsNotLost(string $value): void
    {
        // HTML parsers ignore the first line break after the opening tag
        self::assertSame(
            '<textarea class="form-control ea-textarea">'."\n".$value.'</textarea>',
            $this->renderTextareaWithValue($value)
        );
    }

    public function testZeroIsRenderedAsAValue(): void
    {
        self::assertSame('<textarea class="form-control ea-textarea">0</textarea>', $this->renderTextareaWithValue(0));
    }

    public function testValuePropIsEscaped(): void
    {
        self::assertSame(
            '<textarea class="form-control ea-textarea">&lt;/textarea&gt;&lt;script&gt;</textarea>',
            $this->renderTextareaWithValue('</textarea><script>')
        );
    }

    public function testContentReplacesTheValueProp(): void
    {
        self::assertSame(
            '<textarea class="form-control ea-textarea">Content</textarea>',
            $this->renderTextarea('<twig:ea:Textarea value="Ignored">Content</twig:ea:Textarea>')
        );
    }

    public function testContentIsEscaped(): void
    {
        // a template file is needed because string templates don't enable autoescaping
        $html = static::getContainer()->get('twig')->render('component_fixtures/textarea_value.html.twig', ['description' => '</textarea><script>']);

        self::assertSame(
            '<textarea class="form-control ea-textarea">&lt;/textarea&gt;&lt;script&gt;</textarea>',
            trim($html)
        );
    }

    public function testExtraAttributesAreAddedToTheTextarea(): void
    {
        self::assertSame(
            '<textarea class="form-control ea-textarea font-monospace" id="notes" maxlength="500"></textarea>',
            $this->renderTextarea('<twig:ea:Textarea class="font-monospace" id="notes" maxlength="500" />')
        );
    }

    public function testTextPropsAreEscaped(): void
    {
        self::assertSame(
            '<textarea class="form-control ea-textarea" name="a&quot;b" placeholder="&quot;&gt;&lt;b&gt;"></textarea>',
            $this->renderTextarea('<twig:ea:Textarea name="{{ \'a"b\' }}" placeholder="{{ \'"><b>\' }}" />')
        );
    }

    public function testPlaceholderAcceptsATranslatableMessage(): void
    {
        self::assertSame(
            '<textarea class="form-control ea-textarea" placeholder="Save changes"></textarea>',
            $this->renderTextarea('<twig:ea:Textarea placeholder="{{ t(\'action.save\', {}, \'EasyAdminBundle\') }}" />')
        );
    }

    private function renderTextareaWithValue(string|int $value): string
    {
        return trim(static::getContainer()->get('twig')->createTemplate('<twig:ea:Textarea value="{{ value }}" />')->render(['value' => $value]));
    }

    /**
     * TwigComponent 2.x renders boolean attributes as 'disabled' and 3.x as 'disabled=""',
     * so the output is normalized to the first form.
     */
    private function renderTextarea(string $template): string
    {
        $html = static::getContainer()->get('twig')->createTemplate($template)->render();

        return trim(preg_replace('/ (checked|disabled|multiple|readonly|required)=""/', ' $1', $html));
    }
}
