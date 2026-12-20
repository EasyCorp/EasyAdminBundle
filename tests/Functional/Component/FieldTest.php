<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Rendering tests for the <twig:ea:Field> component.
 */
final class FieldTest extends AbstractFieldFunctionalTestCase
{
    public function testFieldRendersTheMarkupOfTheFormThemeRows(): void
    {
        self::assertSame(
            '<div class="ea-field form-group"><label class="form-control-label" for="email">Email</label><div class="form-widget"><input id="email"></div></div>',
            $this->renderField('<twig:ea:Field label="Email" for="email"><input id="email"></twig:ea:Field>')
        );
    }

    public function testRequiredFieldDisplaysTheRequiredMarkInTheLabel(): void
    {
        self::assertSame(
            '<div class="ea-field form-group"><label class="form-control-label required" for="email">Email</label><div class="form-widget"><input id="email"></div></div>',
            $this->renderField('<twig:ea:Field label="Email" for="email" required><input id="email"></twig:ea:Field>')
        );
    }

    public function testHelpTextIsRenderedBelowTheControlWithAnId(): void
    {
        self::assertSame(
            '<div class="ea-field form-group"><label class="form-control-label" for="email">Email</label><div class="form-widget"><input id="email"><small class="form-text form-help" id="email_help">We never share it.</small></div></div>',
            $this->renderField('<twig:ea:Field label="Email" for="email" help="We never share it."><input id="email"></twig:ea:Field>')
        );
    }

    public function testErrorMessageDisplaysTheFieldWithTheErrorStyle(): void
    {
        self::assertSame(
            '<div class="ea-field form-group has-error"><label class="form-control-label" for="email">Email</label><div class="form-widget"><input id="email"><div class="invalid-feedback d-block" id="email_error">This value is not valid.</div></div></div>',
            $this->renderField('<twig:ea:Field label="Email" for="email" error="This value is not valid."><input id="email"></twig:ea:Field>')
        );
    }

    public function testFieldWithoutForRendersAFieldsetWithALegend(): void
    {
        self::assertSame(
            '<fieldset class="ea-field form-group"><legend class="col-form-label required">Plan</legend><div class="form-widget">radios</div></fieldset>',
            $this->renderField('<twig:ea:Field label="Plan" required>radios</twig:ea:Field>')
        );
    }

    public function testFieldsetIsDescribedByItsHelpAndErrorMessages(): void
    {
        self::assertSame(
            '<fieldset class="ea-field form-group has-error" id="plan" aria-describedby="plan_help plan_error"><legend class="col-form-label required">Plan</legend><div class="form-widget">radios<small class="form-text form-help" id="plan_help">Billed every month.</small><div class="invalid-feedback d-block" id="plan_error">Select a plan.</div></div></fieldset>',
            $this->renderField('<twig:ea:Field label="Plan" id="plan" required help="Billed every month." error="Select a plan.">radios</twig:ea:Field>')
        );
    }

    public function testFieldsetGeneratesAnIdForItsHelpMessageWhenItHasNone(): void
    {
        $html = $this->renderField('<twig:ea:Field label="Plan" help="Billed every month.">radios</twig:ea:Field>');

        self::assertMatchesRegularExpression('#^<fieldset class="ea-field form-group" id="(ea-field-\d+)" aria-describedby="\1_help"><legend class="col-form-label">Plan</legend><div class="form-widget">radios<small class="form-text form-help" id="\1_help">Billed every month.</small></div></fieldset>$#', $html);
    }

    #[TestWith(['{{ null }}'])]
    #[TestWith([''])]
    public function testEmptyIdOfAFieldsetIsReplacedByAGeneratedId(string $id): void
    {
        $html = $this->renderField(sprintf('<twig:ea:Field label="Plan" id="%s" error="Select a plan.">radios</twig:ea:Field>', $id));

        self::assertMatchesRegularExpression('#^<fieldset class="ea-field form-group has-error" id="(ea-field-\d+)" aria-describedby="\1_error">.*<div class="invalid-feedback d-block" id="\1_error">#', $html);
    }

    public function testBlocksWithOnlyWhitespaceAreNotRendered(): void
    {
        self::assertSame(
            '<div class="ea-field form-group"><div class="form-widget"><input id="email"></div></div>',
            $this->renderField(<<<'TWIG'
                <twig:ea:Field for="email">
                    <twig:block name="label">
                        {{ '' }}
                    </twig:block>
                    <twig:block name="content"><input id="email"></twig:block>
                    <twig:block name="help">
                        {{ '' }}
                    </twig:block>
                    <twig:block name="error">
                        {{ '' }}
                    </twig:block>
                </twig:ea:Field>
                TWIG)
        );
    }

    public function testBlocksAreEvaluatedOnlyOnce(): void
    {
        $evaluations = new class implements \Stringable {
            public int $count = 0;

            public function __toString(): string
            {
                return 'evaluation '.++$this->count;
            }
        };

        static::getContainer()->get('twig')->createTemplate(<<<'TWIG'
            <twig:ea:Field for="email">
                <twig:block name="label">{{ evaluations }}</twig:block>
                <twig:block name="help">{{ evaluations }}</twig:block>
                <twig:block name="error">{{ evaluations }}</twig:block>
            </twig:ea:Field>
            <twig:ea:Checkbox>{{ evaluations }}</twig:ea:Checkbox>
            <twig:ea:Radio>{{ evaluations }}</twig:ea:Radio>
            TWIG)->render(['evaluations' => $evaluations]);

        self::assertSame(5, $evaluations->count);
    }

    #[TestWith([null, '<input type="text" class="form-control ea-input" id="price" aria-describedby="">'])]
    #[TestWith(['Not valid.', '<input type="text" class="form-control ea-input is-invalid" aria-invalid="true" id="price" aria-describedby="price_error"><div class="invalid-feedback d-block" id="price_error">Not valid.</div>'])]
    public function testDocumentedWayOfReferencingAnOptionalError(?string $error, string $expectedWidget): void
    {
        $html = static::getContainer()->get('twig')->createTemplate(<<<'TWIG'
            <twig:ea:Field for="price" error="{{ price_error }}">
                <twig:ea:Input id="price" invalid="{{ price_error is not empty }}"
                    aria-describedby="{{ price_error ? 'price_error' }}"/>
            </twig:ea:Field>
            TWIG)->render(['price_error' => $error]);

        self::assertStringContainsString('<div class="form-widget">'.$expectedWidget.'</div>', preg_replace('/>\s+</', '><', $html));
    }

    public function testTextPropsAcceptTranslatableMessages(): void
    {
        $html = static::getContainer()->get('twig')->createTemplate('<twig:ea:Field label="{{ t(\'action.save\', {}, \'EasyAdminBundle\') }}" for="name" help="{{ t(\'action.cancel\', {}, \'EasyAdminBundle\') }}" error="{{ t(\'action.delete\', {}, \'EasyAdminBundle\') }}"><input id="name"></twig:ea:Field>')->render();

        self::assertSame(
            '<div class="ea-field form-group has-error"><label class="form-control-label" for="name">Save changes</label><div class="form-widget"><input id="name"><small class="form-text form-help" id="name_help">Cancel</small><div class="invalid-feedback d-block" id="name_error">Delete</div></div></div>',
            trim(preg_replace('/>\s+</', '><', $html))
        );
    }

    public function testFieldWithoutLabelDoesNotRenderTheLabelElement(): void
    {
        self::assertSame(
            '<div class="ea-field form-group"><div class="form-widget"><input id="email"></div></div>',
            $this->renderField('<twig:ea:Field for="email"><input id="email"></twig:ea:Field>')
        );
    }

    public function testBlocksReplaceTheLabelHelpAndErrorProps(): void
    {
        self::assertSame(
            '<div class="ea-field form-group has-error"><label class="form-control-label" for="email">Email <em>address</em></label><div class="form-widget"><input id="email"><small class="form-text form-help" id="email_help">Read the <a href="#">privacy policy</a>.</small><div class="invalid-feedback d-block" id="email_error"><strong>Error:</strong> not valid.</div></div></div>',
            $this->renderField(<<<'TWIG'
                <twig:ea:Field for="email">
                    <twig:block name="label">Email <em>address</em></twig:block>
                    <twig:block name="content"><input id="email"></twig:block>
                    <twig:block name="help">Read the <a href="#">privacy policy</a>.</twig:block>
                    <twig:block name="error"><strong>Error:</strong> not valid.</twig:block>
                </twig:ea:Field>
                TWIG)
        );
    }

    public function testExtraAttributesAreMergedIntoTheRootElement(): void
    {
        self::assertSame(
            '<div class="ea-field form-group col-md-6" id="email-row" data-section="contact"><label class="form-control-label" for="email">Email</label><div class="form-widget"><input id="email"></div></div>',
            $this->renderField('<twig:ea:Field label="Email" for="email" class="col-md-6" id="email-row" data-section="contact"><input id="email"></twig:ea:Field>')
        );
    }

    public function testTextPropsAreEscaped(): void
    {
        self::assertSame(
            '<div class="ea-field form-group has-error"><label class="form-control-label" for="a&quot;b">&lt;b&gt;Email&lt;/b&gt;</label><div class="form-widget"><small class="form-text form-help" id="a&quot;b_help">&lt;i&gt;help&lt;/i&gt;</small><div class="invalid-feedback d-block" id="a&quot;b_error">&lt;script&gt;</div></div></div>',
            $this->renderField('<twig:ea:Field label="{{ \'<b>Email</b>\' }}" for="{{ \'a"b\' }}" help="{{ \'<i>help</i>\' }}" error="{{ \'<script>\' }}" />')
        );
    }

    public function testPropsOfTheFieldDoNotReachTheControlsInsideIt(): void
    {
        self::assertSame(
            '<div class="ea-field form-group"><label class="form-control-label required" for="bio">Biography</label><div class="form-widget"><textarea class="form-control ea-textarea" id="bio"></textarea></div></div>',
            $this->renderField('<twig:ea:Field label="Biography" for="bio" required><twig:ea:Textarea id="bio" /></twig:ea:Field>')
        );
    }

    private function renderField(string $template): string
    {
        $html = static::getContainer()->get('twig')->createTemplate($template)->render();

        return trim(preg_replace('/>\s+</', '><', $html));
    }
}
