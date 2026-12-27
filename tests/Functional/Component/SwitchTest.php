<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Color;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Translation\TranslatableMessage;

final class SwitchTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultSizeEmitsNoSizeClass(): void
    {
        $html = $this->renderSwitch('<twig:ea:Switch />');

        self::assertStringContainsString('class="ea-switch"', $html);
        self::assertStringNotContainsString('ea-switch-sm', $html);
        self::assertStringNotContainsString('ea-switch-md', $html);
    }

    public function testSmallSizeAsString(): void
    {
        self::assertStringContainsString(
            'class="ea-switch ea-switch-sm"',
            $this->renderSwitch('<twig:ea:Switch size="sm" />')
        );
    }

    public function testSmallSizeAsEnum(): void
    {
        self::assertStringContainsString(
            'class="ea-switch ea-switch-sm"',
            $this->renderSwitch('<twig:ea:Switch size="{{ size }}" />', ['size' => Size::Small])
        );
    }

    public function testMediumSizeAsEnumEmitsNoSizeClass(): void
    {
        self::assertStringContainsString(
            'class="ea-switch"',
            $this->renderSwitch('<twig:ea:Switch size="{{ size }}" />', ['size' => Size::Medium])
        );
    }

    public function testExtraAttributesAreRenderedOnTheInput(): void
    {
        $html = $this->renderSwitch('<twig:ea:Switch data-foo="bar" />');

        self::assertMatchesRegularExpression('/<input[^>]+data-foo="bar"/', $html);
    }

    public function testCustomClassIsMergedIntoTheInputClass(): void
    {
        $html = $this->renderSwitch('<twig:ea:Switch class="custom" />');

        self::assertMatchesRegularExpression('/<input[^>]+class="ea-switch-input custom"/', $html);
        self::assertStringContainsString('<span class="ea-switch">', $html);
    }

    #[DataProvider('provideColors')]
    public function testColor(string $color): void
    {
        self::assertStringContainsString(
            sprintf('class="ea-switch ea-switch-%s"', $color),
            $this->renderSwitch(sprintf('<twig:ea:Switch color="%s" />', $color))
        );
    }

    public static function provideColors(): iterable
    {
        yield ['primary'];
        yield ['success'];
        yield ['warning'];
        yield ['danger'];
        yield ['info'];
    }

    public function testColorAsEnum(): void
    {
        self::assertStringContainsString(
            'class="ea-switch ea-switch-info"',
            $this->renderSwitch('<twig:ea:Switch color="{{ color }}" />', ['color' => Color::Info])
        );
    }

    public function testUnknownColorEmitsNoColorClass(): void
    {
        self::assertStringContainsString(
            'class="ea-switch"',
            $this->renderSwitch('<twig:ea:Switch color="purple" />')
        );
    }

    public function testNullColorEmitsNoColorClass(): void
    {
        self::assertStringContainsString(
            'class="ea-switch"',
            $this->renderSwitch('<twig:ea:Switch color="{{ color }}" />', ['color' => null])
        );
    }

    #[IgnoreDeprecations]
    public function testColorInVariantStillWorks(): void
    {
        self::assertStringContainsString(
            'class="ea-switch ea-switch-warning"',
            $this->renderSwitch('<twig:ea:Switch variant="warning" />')
        );
    }

    #[IgnoreDeprecations]
    public function testVariantDoesNotAcceptTheNewColors(): void
    {
        self::assertStringContainsString(
            'class="ea-switch"',
            $this->renderSwitch('<twig:ea:Switch variant="info" />')
        );
    }

    #[IgnoreDeprecations]
    public function testColorWinsOverVariant(): void
    {
        self::assertStringContainsString(
            'class="ea-switch ea-switch-danger"',
            $this->renderSwitch('<twig:ea:Switch color="danger" variant="success" />')
        );
    }

    public function testOnlyVariantTriggersADeprecation(): void
    {
        $deprecations = [];
        set_error_handler(static function (int $level, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, \E_USER_DEPRECATED);

        try {
            $this->renderSwitch('<twig:ea:Switch variant="success" />');
            $this->renderSwitch('<twig:ea:Switch color="success" />');
            $this->renderSwitch('<twig:ea:Switch variant="{{ variant }}" />', ['variant' => null]);
        } finally {
            restore_error_handler();
        }

        self::assertCount(1, $deprecations);
        self::assertStringContainsString('Since easycorp/easyadmin-bundle 5.12.0', $deprecations[0]);
        self::assertStringContainsString('"variant" prop of the "ea:Switch" component is deprecated', $deprecations[0]);
    }

    public function testNoLabelRendersNoLabelElement(): void
    {
        $html = $this->renderSwitch('<twig:ea:Switch ariaLabel="Switch 1" />');

        self::assertStringNotContainsString('<label', $html);
        self::assertStringNotContainsString('ea-switch-label', $html);
        self::assertStringStartsWith('<span class="ea-switch">', trim($html));
    }

    public function testLabelWrapsTheSwitchAndTheText(): void
    {
        $html = trim($this->renderSwitch('<twig:ea:Switch label="Switch 1" />'));

        self::assertStringStartsWith('<label class="ea-switch-field"><span class="ea-switch">', $html);
        self::assertStringEndsWith('</span><span class="ea-switch-label">Switch 1</span></label>', $html);
        self::assertMatchesRegularExpression('/<label class="ea-switch-field">.*<input[^>]+role="switch".*<\/label>/s', $html);
    }

    public function testLabelIsEscaped(): void
    {
        $html = $this->renderSwitch('<twig:ea:Switch label="{{ label }}" />', ['label' => '<b>Switch</b> & 1']);

        self::assertStringContainsString('<span class="ea-switch-label">&lt;b&gt;Switch&lt;/b&gt; &amp; 1</span>', $html);
    }

    public function testTranslatableLabelIsTranslated(): void
    {
        $html = $this->renderSwitch('<twig:ea:Switch label="{{ label }}" />', ['label' => new TranslatableMessage('action.save', [], 'EasyAdminBundle')]);

        self::assertStringContainsString('<span class="ea-switch-label">Save changes</span></label>', $html);
    }

    public function testTranslatableAriaLabelIsTranslated(): void
    {
        $html = $this->renderSwitch('<twig:ea:Switch ariaLabel="{{ label }}" />', ['label' => new TranslatableMessage('action.save', [], 'EasyAdminBundle')]);

        self::assertMatchesRegularExpression('/<input[^>]+aria-label="Save changes"/', $html);
    }

    #[DataProvider('provideEmptyLabels')]
    public function testEmptyLabelRendersNoLabelElement(string $template, array $context): void
    {
        self::assertStringNotContainsString('<label', $this->renderSwitch($template, $context));
    }

    public static function provideEmptyLabels(): iterable
    {
        yield 'null prop' => ['<twig:ea:Switch label="{{ label }}" />', ['label' => null]];
        yield 'empty prop' => ['<twig:ea:Switch label="" />', []];
        yield 'empty block' => ['<twig:ea:Switch><twig:block name="label"></twig:block></twig:ea:Switch>', []];
        yield 'block with only white space' => ["<twig:ea:Switch>\n    <twig:block name=\"label\">\n        {% if false %}Switch 1{% endif %}\n    </twig:block>\n</twig:ea:Switch>", []];
    }

    public function testZeroStringPropsAreRendered(): void
    {
        $html = $this->renderSwitch('<twig:ea:Switch id="0" name="0" ariaLabel="0" />');

        self::assertStringContainsString(' id="0"', $html);
        self::assertStringContainsString(' name="0"', $html);
        self::assertStringContainsString(' aria-label="0"', $html);
    }

    public function testEmptyPropsAreNotRendered(): void
    {
        $html = $this->renderSwitch('<twig:ea:Switch id="" name="" ariaLabel="" />');

        self::assertStringNotContainsString(' id=', $html);
        self::assertStringNotContainsString(' name=', $html);
        self::assertStringNotContainsString(' aria-label=', $html);
    }

    public function testLabelBlockAllowsRichContents(): void
    {
        $html = $this->renderSwitch(<<<'TWIG'
            <twig:ea:Switch name="switch_1">
                <twig:block name="label">Switch <a href="/page-1">1</a></twig:block>
            </twig:ea:Switch>
            TWIG);

        self::assertStringContainsString('<label class="ea-switch-field">', $html);
        self::assertStringContainsString('<span class="ea-switch-label">Switch <a href="/page-1">1</a></span></label>', $html);
    }

    public function testLabelBlockIsRenderedOnce(): void
    {
        $words = (static function (): iterable {
            yield 'Switch';
            yield '1';
        })();

        $html = $this->renderSwitch(
            '<twig:ea:Switch><twig:block name="label">{% for word in words %}<b>{{ word }}</b>{% endfor %}</twig:block></twig:ea:Switch>',
            ['words' => $words]
        );

        self::assertStringContainsString('<span class="ea-switch-label"><b>Switch</b><b>1</b></span></label>', $html);
    }

    public function testCallerVariablesDoNotReachTheProps(): void
    {
        $deprecations = [];
        set_error_handler(static function (int $level, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, \E_USER_DEPRECATED);

        try {
            $html = $this->renderSwitch(
                '<twig:ea:Switch ariaLabel="Switch 1"></twig:ea:Switch>',
                ['label' => 'Label 1', 'variant' => 'success', 'color' => 'danger']
            );
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertStringNotContainsString('ea-switch-field', $html);
        self::assertStringContainsString('<span class="ea-switch">', $html);
    }

    public function testExtraAttributesStayOnTheInputWhenThereIsALabel(): void
    {
        $html = $this->renderSwitch('<twig:ea:Switch label="Switch 1" class="custom" data-foo="bar" />');

        self::assertStringContainsString('<label class="ea-switch-field">', $html);
        self::assertMatchesRegularExpression('/<input[^>]+class="ea-switch-input custom"/', $html);
        self::assertMatchesRegularExpression('/<input[^>]+data-foo="bar"/', $html);
    }

    #[DataProvider('provideAriaLabelTemplates')]
    public function testAriaLabelIsRenderedOnTheInput(string $template): void
    {
        self::assertMatchesRegularExpression('/<input[^>]+aria-label="Switch 1"/', $this->renderSwitch($template));
    }

    public static function provideAriaLabelTemplates(): iterable
    {
        yield 'without label' => ['<twig:ea:Switch ariaLabel="Switch 1" />'];
        yield 'with label' => ['<twig:ea:Switch label="Visible text" ariaLabel="Switch 1" />'];
    }

    public function testDisabledSwitchWithLabel(): void
    {
        $html = $this->renderSwitch('<twig:ea:Switch label="Switch 1" disabled />');

        self::assertStringContainsString('<label class="ea-switch-field"><span class="ea-switch ea-switch-disabled">', $html);
        self::assertMatchesRegularExpression('/<input[^>]+disabled/', $html);
    }

    #[DataProvider('provideFormThemeColors')]
    public function testFormThemeRendersTheSwitchColor(string $labelClass, string $expectedClass): void
    {
        $form = static::getContainer()->get('form.factory')
            ->createNamedBuilder('device', options: ['csrf_protection' => false])
            ->add('monoblock', CheckboxType::class, ['label_attr' => ['class' => $labelClass]])
            ->getForm();

        self::assertStringContainsString(
            sprintf('<span class="%s">', $expectedClass),
            $this->renderCheckboxThroughFormTheme($form)
        );
    }

    public static function provideFormThemeColors(): iterable
    {
        yield ['checkbox-switch', 'ea-switch'];
        yield ['checkbox-switch checkbox-switch-success', 'ea-switch ea-switch-success'];
        yield ['checkbox-switch checkbox-switch-warning', 'ea-switch ea-switch-warning'];
        yield ['checkbox-switch checkbox-switch-danger', 'ea-switch ea-switch-danger'];
    }

    public function testFormAttrOptionIsRenderedOnTheSwitchInput(): void
    {
        $html = $this->renderCheckboxThroughFormTheme($this->createSwitchForm());

        self::assertMatchesRegularExpression('/<input[^>]+role="switch"/', $html);
        self::assertMatchesRegularExpression('/<input[^>]+data-device-target="monoblock"/', $html);
    }

    public function testInvalidSwitchInputGetsTheInvalidClass(): void
    {
        $form = $this->createSwitchForm();
        $form->submit(['monoblock' => '1']);
        $form->get('monoblock')->addError(new FormError('Some error'));

        $html = $this->renderCheckboxThroughFormTheme($form);

        self::assertMatchesRegularExpression('/<input[^>]+class="ea-switch-input is-invalid"/', $html);
    }

    private function createSwitchForm(): FormInterface
    {
        return static::getContainer()->get('form.factory')
            ->createNamedBuilder('device', options: ['csrf_protection' => false])
            ->add('monoblock', CheckboxType::class, [
                'label_attr' => ['class' => 'checkbox-switch'],
                'attr' => ['data-device-target' => 'monoblock'],
            ])
            ->getForm();
    }

    private function renderCheckboxThroughFormTheme(FormInterface $form): string
    {
        $template = <<<'TWIG'
            {% form_theme form '@EasyAdmin/symfony-form-themes/bootstrap_5_layout.html.twig' %}
            {{ form_widget(form.monoblock) }}
            TWIG;

        return $this->renderSwitch($template, ['form' => $form->createView()]);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderSwitch(string $template, array $context = []): string
    {
        return static::getContainer()->get('twig')->createTemplate($template)->render($context);
    }
}
