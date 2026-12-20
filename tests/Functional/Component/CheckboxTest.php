<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Rendering tests for the <twig:ea:Checkbox> component.
 */
final class CheckboxTest extends AbstractFieldFunctionalTestCase
{
    public function testCheckboxUsesTheMarkupOfTheFormTheme(): void
    {
        self::assertSame(
            '<div class="form-check ea-checkbox"><input type="checkbox" id="newsletter" class="form-check-input" value="1"><label class="form-check-label" for="newsletter">Subscribe to the newsletter</label></div>',
            $this->renderCheckbox('<twig:ea:Checkbox id="newsletter" label="Subscribe to the newsletter" />')
        );
    }

    public function testLabelIsLinkedToAGeneratedIdWhenThereIsNoId(): void
    {
        $html = $this->renderCheckbox('<twig:ea:Checkbox label="Subscribe" />');

        self::assertMatchesRegularExpression('/<input type="checkbox" id="(ea-checkbox-\d+)" class="form-check-input" value="1"><label class="form-check-label" for="\1">Subscribe<\/label>/', $html);
    }

    #[TestWith(['{{ null }}'])]
    #[TestWith([''])]
    public function testEmptyIdIsReplacedByAGeneratedId(string $id): void
    {
        $html = $this->renderCheckbox(sprintf('<twig:ea:Checkbox id="%s" label="Subscribe" />', $id));

        self::assertMatchesRegularExpression('/<input type="checkbox" id="(ea-checkbox-\d+)" class="form-check-input" value="1"><label class="form-check-label" for="\1">Subscribe<\/label>/', $html);
    }

    public function testContentWithOnlyWhitespaceDoesNotRenderTheLabelElement(): void
    {
        self::assertSame(
            '<div class="form-check ea-checkbox"><input type="checkbox" id="terms" class="form-check-input" value="1"></div>',
            $this->renderCheckbox("<twig:ea:Checkbox id=\"terms\">\n    {{ '' }}\n</twig:ea:Checkbox>")
        );
    }

    public function testASpaceSeparatesTheInputAndTheLabel(): void
    {
        // this space is part of the gap between them, so the output can't be normalized
        $html = static::getContainer()->get('twig')->createTemplate('<twig:ea:Checkbox id="terms" label="Terms" />')->render();

        self::assertStringContainsString('> <label class="form-check-label" for="terms">', $html);
    }

    public function testCheckboxAttributes(): void
    {
        self::assertSame(
            '<div class="form-check ea-checkbox"><input type="checkbox" id="terms" class="form-check-input" value="yes" name="terms" checked disabled required></div>',
            $this->renderCheckbox('<twig:ea:Checkbox id="terms" name="terms" value="yes" checked disabled required />')
        );
    }

    public function testInvalidCheckboxHasTheErrorStyleAndAriaInvalid(): void
    {
        self::assertSame(
            '<div class="form-check ea-checkbox"><input type="checkbox" id="terms" class="form-check-input is-invalid" value="1" aria-invalid="true"></div>',
            $this->renderCheckbox('<twig:ea:Checkbox id="terms" invalid />')
        );
    }

    public function testContentReplacesTheLabelProp(): void
    {
        self::assertSame(
            '<div class="form-check ea-checkbox"><input type="checkbox" id="terms" class="form-check-input" value="1"><label class="form-check-label" for="terms">I accept the <a href="/terms">terms</a></label></div>',
            $this->renderCheckbox('<twig:ea:Checkbox id="terms" label="Ignored">I accept the <a href="/terms">terms</a></twig:ea:Checkbox>')
        );
    }

    public function testExtraAttributesAreAddedToTheInput(): void
    {
        self::assertSame(
            '<div class="form-check ea-checkbox"><input type="checkbox" id="terms" class="form-check-input batch-checkbox" value="1" data-row-id="42"></div>',
            $this->renderCheckbox('<twig:ea:Checkbox id="terms" class="batch-checkbox" data-row-id="42" />')
        );
    }

    public function testTextPropsAreEscaped(): void
    {
        self::assertSame(
            '<div class="form-check ea-checkbox"><input type="checkbox" id="terms" class="form-check-input" value="&quot;&gt;" name="a&quot;b"><label class="form-check-label" for="terms">&lt;b&gt;Terms&lt;/b&gt;</label></div>',
            $this->renderCheckbox('<twig:ea:Checkbox id="terms" name="{{ \'a"b\' }}" value="{{ \'">\' }}" label="{{ \'<b>Terms</b>\' }}" />')
        );
    }

    public function testLabelAcceptsATranslatableMessage(): void
    {
        self::assertSame(
            '<div class="form-check ea-checkbox"><input type="checkbox" id="remember" class="form-check-input" value="1"><label class="form-check-label" for="remember">Save changes</label></div>',
            $this->renderCheckbox('<twig:ea:Checkbox id="remember" label="{{ t(\'action.save\', {}, \'EasyAdminBundle\') }}" />')
        );
    }

    public function testTranslatedLabelIsEscaped(): void
    {
        self::assertSame(
            '<div class="form-check ea-checkbox"><input type="checkbox" id="remember" class="form-check-input" value="1"><label class="form-check-label" for="remember">&lt;b&gt;Remember&lt;/b&gt;</label></div>',
            $this->renderCheckbox('<twig:ea:Checkbox id="remember" label="{{ t(\'<b>Remember</b>\') }}" />')
        );
    }

    /**
     * TwigComponent 2.x renders boolean attributes as 'disabled' and 3.x as 'disabled=""',
     * so the output is normalized to the first form.
     */
    private function renderCheckbox(string $template): string
    {
        $html = static::getContainer()->get('twig')->createTemplate($template)->render();

        return trim(preg_replace('/>\s+</', '><', preg_replace('/ (checked|disabled|multiple|readonly|required)=""/', ' $1', $html)));
    }
}
