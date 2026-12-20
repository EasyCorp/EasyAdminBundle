<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Rendering tests for the <twig:ea:Radio> component.
 */
final class RadioTest extends AbstractFieldFunctionalTestCase
{
    public function testRadioUsesTheMarkupOfTheFormTheme(): void
    {
        self::assertSame(
            '<div class="form-check ea-radio"><input type="radio" id="plan-monthly" class="form-check-input" name="plan" value="monthly"><label class="form-check-label" for="plan-monthly">Monthly</label></div>',
            $this->renderRadio('<twig:ea:Radio id="plan-monthly" name="plan" value="monthly" label="Monthly" />')
        );
    }

    public function testRadioButtonsOfTheSameGroupGetDifferentGeneratedIds(): void
    {
        $html = $this->renderRadio('<twig:ea:Radio name="plan" value="monthly" label="Monthly" /><twig:ea:Radio name="plan" value="yearly" label="Yearly" />');

        preg_match_all('/<input type="radio" id="(ea-radio-\d+)"[^>]*><label class="form-check-label" for="\1">/', $html, $matches);
        self::assertCount(2, $matches[1]);
        self::assertNotSame($matches[1][0], $matches[1][1]);
    }

    #[TestWith(['{{ null }}'])]
    #[TestWith([''])]
    public function testEmptyIdIsReplacedByAGeneratedId(string $id): void
    {
        $html = $this->renderRadio(sprintf('<twig:ea:Radio id="%s" label="Subscribe" />', $id));

        self::assertMatchesRegularExpression('/<input type="radio" id="(ea-radio-\d+)" class="form-check-input"><label class="form-check-label" for="\1">Subscribe<\/label>/', $html);
    }

    public function testContentWithOnlyWhitespaceDoesNotRenderTheLabelElement(): void
    {
        self::assertSame(
            '<div class="form-check ea-radio"><input type="radio" id="terms" class="form-check-input"></div>',
            $this->renderRadio("<twig:ea:Radio id=\"terms\">\n    {{ '' }}\n</twig:ea:Radio>")
        );
    }

    public function testASpaceSeparatesTheInputAndTheLabel(): void
    {
        // this space is part of the gap between them, so the output can't be normalized
        $html = static::getContainer()->get('twig')->createTemplate('<twig:ea:Radio id="terms" label="Terms" />')->render();

        self::assertStringContainsString('> <label class="form-check-label" for="terms">', $html);
    }

    public function testRadioAttributes(): void
    {
        self::assertSame(
            '<div class="form-check ea-radio"><input type="radio" id="plan-yearly" class="form-check-input" name="plan" value="yearly" checked disabled required></div>',
            $this->renderRadio('<twig:ea:Radio id="plan-yearly" name="plan" value="yearly" checked disabled required />')
        );
    }

    public function testInvalidRadioHasTheErrorStyleAndAriaInvalid(): void
    {
        self::assertSame(
            '<div class="form-check ea-radio"><input type="radio" id="plan-yearly" class="form-check-input is-invalid" aria-invalid="true"></div>',
            $this->renderRadio('<twig:ea:Radio id="plan-yearly" invalid />')
        );
    }

    public function testContentReplacesTheLabelProp(): void
    {
        self::assertSame(
            '<div class="form-check ea-radio"><input type="radio" id="plan-yearly" class="form-check-input" value="yearly"><label class="form-check-label" for="plan-yearly">Yearly <strong>(save 20%)</strong></label></div>',
            $this->renderRadio('<twig:ea:Radio id="plan-yearly" value="yearly">Yearly <strong>(save 20%)</strong></twig:ea:Radio>')
        );
    }

    public function testExtraAttributesAreAddedToTheInput(): void
    {
        self::assertSame(
            '<div class="form-check ea-radio"><input type="radio" id="plan-yearly" class="form-check-input plan-option" value="yearly" data-price="99"></div>',
            $this->renderRadio('<twig:ea:Radio id="plan-yearly" value="yearly" class="plan-option" data-price="99" />')
        );
    }

    public function testTextPropsAreEscaped(): void
    {
        self::assertSame(
            '<div class="form-check ea-radio"><input type="radio" id="plan" class="form-check-input" name="a&quot;b" value="&quot;&gt;"><label class="form-check-label" for="plan">&lt;b&gt;Plan&lt;/b&gt;</label></div>',
            $this->renderRadio('<twig:ea:Radio id="plan" name="{{ \'a"b\' }}" value="{{ \'">\' }}" label="{{ \'<b>Plan</b>\' }}" />')
        );
    }

    public function testLabelAcceptsATranslatableMessage(): void
    {
        self::assertSame(
            '<div class="form-check ea-radio"><input type="radio" id="plan-yearly" class="form-check-input"><label class="form-check-label" for="plan-yearly">Save changes</label></div>',
            $this->renderRadio('<twig:ea:Radio id="plan-yearly" label="{{ t(\'action.save\', {}, \'EasyAdminBundle\') }}" />')
        );
    }

    /**
     * TwigComponent 2.x renders boolean attributes as 'disabled' and 3.x as 'disabled=""',
     * so the output is normalized to the first form.
     */
    private function renderRadio(string $template): string
    {
        $html = static::getContainer()->get('twig')->createTemplate($template)->render();

        return trim(preg_replace('/>\s+</', '><', preg_replace('/ (checked|disabled|multiple|readonly|required)=""/', ' $1', $html)));
    }
}
