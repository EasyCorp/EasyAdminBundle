<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Color;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Orientation;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\SliderValueDisplay;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Rendering tests for the <twig:ea:Slider> component.
 */
final class SliderTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultSlider(): void
    {
        self::assertSame(
            '<span class="ea-slider"><input type="range" class="ea-slider-input" min="0" max="100" step="1" data-ea-slider-fill="0.5"></span>',
            $this->renderSlider('<twig:ea:Slider />')
        );
    }

    public function testNameAndValue(): void
    {
        self::assertSame(
            '<span class="ea-slider"><input type="range" class="ea-slider-input" name="settings[volume]" value="30" min="0" max="100" step="1" data-ea-slider-fill="0.3"></span>',
            $this->renderSlider('<twig:ea:Slider name="settings[volume]" value="{{ 30 }}" />')
        );
    }

    public function testZeroStringNameIsRendered(): void
    {
        self::assertStringContainsString(' name="0"', $this->renderSlider('<twig:ea:Slider name="0" />'));
    }

    public function testEmptyNameIsNotRendered(): void
    {
        self::assertStringNotContainsString(' name=', $this->renderSlider('<twig:ea:Slider name="" />'));
    }

    public function testZeroValueIsRendered(): void
    {
        self::assertStringContainsString(' value="0" ', $this->renderSlider('<twig:ea:Slider value="{{ 0 }}" />'));
    }

    public function testRangeAndStep(): void
    {
        self::assertSame(
            '<span class="ea-slider"><input type="range" class="ea-slider-input" value="0.5" min="0" max="1" step="0.05" data-ea-slider-fill="0.5"></span>',
            $this->renderSlider('<twig:ea:Slider value="{{ 0.5 }}" min="{{ 0 }}" max="{{ 1 }}" step="{{ 0.05 }}" />')
        );
    }

    public function testAnyStep(): void
    {
        self::assertStringContainsString(' step="any"', $this->renderSlider('<twig:ea:Slider step="any" />'));
    }

    public function testDisabledSlider(): void
    {
        self::assertSame(
            '<span class="ea-slider ea-slider-disabled"><input type="range" class="ea-slider-input" min="0" max="100" step="1" disabled data-ea-slider-fill="0.5"></span>',
            $this->renderSlider('<twig:ea:Slider disabled />')
        );
    }

    #[TestWith(['sm', 'ea-slider ea-slider-sm'])]
    #[TestWith(['md', 'ea-slider'])]
    #[TestWith(['lg', 'ea-slider ea-slider-lg'])]
    #[TestWith(['xl', 'ea-slider'])]
    public function testSizeAsString(string $size, string $expectedCssClass): void
    {
        self::assertStringStartsWith(
            sprintf('<span class="%s">', $expectedCssClass),
            $this->renderSlider(sprintf('<twig:ea:Slider size="%s" />', $size))
        );
    }

    public function testVerticalSlider(): void
    {
        self::assertSame(
            '<span class="ea-slider ea-slider-vertical"><input type="range" class="ea-slider-input" min="0" max="100" step="1" aria-orientation="vertical" data-ea-slider-fill="0.5"></span>',
            $this->renderSlider('<twig:ea:Slider orientation="vertical" />')
        );
    }

    public function testVerticalSliderAsEnum(): void
    {
        self::assertStringStartsWith(
            '<span class="ea-slider ea-slider-vertical">',
            $this->renderSlider('<twig:ea:Slider orientation="{{ orientation }}" />', ['orientation' => Orientation::Vertical])
        );
    }

    #[TestWith(['horizontal'])]
    #[TestWith(['diagonal'])]
    public function testHorizontalOrUnknownOrientation(string $orientation): void
    {
        $html = $this->renderSlider(sprintf('<twig:ea:Slider orientation="%s" />', $orientation));

        self::assertStringStartsWith('<span class="ea-slider">', $html);
        self::assertStringNotContainsString('aria-orientation', $html);
    }

    public function testSizeAsEnum(): void
    {
        self::assertStringStartsWith(
            '<span class="ea-slider ea-slider-lg">',
            $this->renderSlider('<twig:ea:Slider size="{{ size }}" />', ['size' => Size::Large])
        );
        self::assertStringStartsWith(
            '<span class="ea-slider">',
            $this->renderSlider('<twig:ea:Slider size="{{ size }}" />', ['size' => Size::Medium])
        );
    }

    #[TestWith(['primary'])]
    #[TestWith(['success'])]
    #[TestWith(['warning'])]
    #[TestWith(['danger'])]
    #[TestWith(['info'])]
    public function testColor(string $color): void
    {
        self::assertStringStartsWith(
            sprintf('<span class="ea-slider ea-slider-%s">', $color),
            $this->renderSlider(sprintf('<twig:ea:Slider color="%s" />', $color))
        );
    }

    public function testColorAsEnum(): void
    {
        self::assertStringStartsWith(
            '<span class="ea-slider ea-slider-info">',
            $this->renderSlider('<twig:ea:Slider color="{{ color }}" />', ['color' => Color::Info])
        );
    }

    public function testUnknownColorUsesTheDefaultLook(): void
    {
        self::assertStringStartsWith(
            '<span class="ea-slider">',
            $this->renderSlider('<twig:ea:Slider color="purple" />')
        );
    }

    public function testAriaLabelAttributeIsRenderedOnTheInput(): void
    {
        self::assertSame(
            '<span class="ea-slider"><input type="range" class="ea-slider-input" min="0" max="100" step="1" data-ea-slider-fill="0.5" aria-label="Volume"></span>',
            $this->renderSlider('<twig:ea:Slider aria-label="Volume" />')
        );
    }

    #[TestWith(['none'])]
    #[TestWith(['unknown'])]
    public function testValueIsNotDisplayed(string $valueDisplay): void
    {
        self::assertStringNotContainsString('<output', $this->renderSlider('<twig:ea:Slider valueDisplay="{{ value_display }}" />', ['value_display' => $valueDisplay]));
    }

    public function testInlineValueAsEnum(): void
    {
        self::assertStringContainsString('<output', $this->renderSlider('<twig:ea:Slider valueDisplay="{{ value_display }}" />', ['value_display' => SliderValueDisplay::Inline]));
    }

    public function testInlineValue(): void
    {
        self::assertSame(
            '<span class="ea-slider"><input type="range" class="ea-slider-input" value="30" min="0" max="100" step="1" data-ea-slider-fill="0.3"><output class="ea-slider-value" aria-hidden="true" data-ea-slider-width-hint="100">30</output></span>',
            $this->renderSlider('<twig:ea:Slider value="{{ 30 }}" valueDisplay="inline" />')
        );
    }

    public function testInlineValueWithoutValueDisplaysTheMiddleOfTheRange(): void
    {
        self::assertStringContainsString(
            '>150</output>',
            $this->renderSlider('<twig:ea:Slider min="{{ 100 }}" max="{{ 200 }}" valueDisplay="inline" />')
        );
    }

    #[TestWith(['value="{{ 30 }}"', '0.3', '30'])]
    #[TestWith(['value="{{ 150 }}"', '1', '100'])]
    #[TestWith(['value="{{ -20 }}"', '0', '0'])]
    #[TestWith(['value="{{ 33 }}" step="{{ 5 }}"', '0.35', '35'])]
    #[TestWith(['value="{{ 0.7 }}" min="{{ 0 }}" max="{{ 1 }}" step="{{ 0.1 }}"', '0.7', '0.7'])]
    #[TestWith(['value="{{ 3.3 }}" min="{{ -10 }}" max="{{ 10 }}" step="{{ 0.25 }}"', '0.6625', '3.25'])]
    #[TestWith(['value="{{ 33.333 }}" step="any"', '0.3333', '33.333'])]
    #[TestWith(['min="{{ 0 }}" max="{{ 5 }}" step="{{ 2 }}"', '0.4', '2'])]
    #[TestWith(['min="{{ 100 }}" max="{{ 10 }}"', '0', '100'])]
    #[TestWith(['value="{{ 0.3 }}" min="{{ 0 }}" max="{{ 0.3 }}" step="{{ 0.1 }}"', '1', '0.3'])]
    #[TestWith(['min="{{ 0 }}" max="{{ 1 }}" step="any"', '0.5', '0.5'])]
    #[TestWith(['value="{{ 0.15 }}" min="{{ 0 }}" max="{{ 1 }}" step="{{ 0.1 }}"', '0.2', '0.2'])]
    #[TestWith(['value="{{ 33.6 }}" step="{{ 0 }}"', '0.34', '34'])]
    #[TestWith(['value="{{ 33.6 }}" step="invalid"', '0.34', '34'])]
    #[TestWith(['min="{{ 0 }}" max="{{ 3 }}" value="{{ 1 / 3 }}" step="{{ 0.01 }}"', '0.11', '0.33'])]
    #[TestWith(['value="{{ 0.95 }}" min="{{ 0 }}" max="{{ 0.98 }}" step="any"', '0.9694', '0.95'])]
    public function testInitialFillAndValueMatchWhatBrowsersDisplay(string $props, string $expectedFill, string $expectedValue): void
    {
        $html = $this->renderSlider(sprintf('<twig:ea:Slider %s valueDisplay="inline" />', $props));

        self::assertStringContainsString(sprintf(' data-ea-slider-fill="%s">', $expectedFill), $html);
        self::assertStringContainsString(sprintf('>%s</output>', $expectedValue), $html);
    }

    #[TestWith(['value="" aria-label="Volume"'])]
    #[TestWith(['value="{{ null }}" aria-label="Volume"'])]
    public function testEmptyValueIsTheSameAsNoValue(string $props): void
    {
        self::assertSame(
            $this->renderSlider('<twig:ea:Slider aria-label="Volume" />'),
            $this->renderSlider(sprintf('<twig:ea:Slider %s />', $props))
        );
    }

    public function testDecimalsAreLimitedWhenAnyValueIsAllowed(): void
    {
        self::assertStringContainsString(
            ' data-ea-slider-width-hint="1.99" data-ea-slider-decimals="2">0.5</output>',
            $this->renderSlider('<twig:ea:Slider max="{{ 1 }}" step="any" valueDisplay="inline" />')
        );
    }

    #[TestWith(['min="{{ 0 }}" max="{{ 100 }}"', '100'])]
    #[TestWith(['min="{{ -100 }}" max="{{ 0 }}"', '-100'])]
    #[TestWith(['min="{{ -5 }}" max="{{ 50 }}"', '-50'])]
    #[TestWith(['min="{{ 0 }}" max="{{ 1 }}" step="{{ 0.05 }}"', '1.99'])]
    public function testValueWidthHintHoldsTheWidestValue(string $props, string $expectedHint): void
    {
        self::assertStringContainsString(
            sprintf('data-ea-slider-width-hint="%s"', $expectedHint),
            $this->renderSlider(sprintf('<twig:ea:Slider %s valueDisplay="inline" />', $props))
        );
    }

    public function testExtraAttributesAreRenderedOnTheInput(): void
    {
        self::assertSame(
            '<span class="ea-slider"><input type="range" class="ea-slider-input mt-2" min="0" max="100" step="1" data-ea-slider-fill="0.5" id="volume" aria-valuetext="30 percent"></span>',
            $this->renderSlider('<twig:ea:Slider class="mt-2" id="volume" aria-valuetext="30 percent" />')
        );
    }

    public function testRootAttributesAreRenderedOnTheWrapper(): void
    {
        self::assertSame(
            '<span class="ea-slider ea-slider-lg mb-3" data-setting="volume"><input type="range" class="ea-slider-input" min="0" max="100" step="1" data-ea-slider-fill="0.5" id="volume"></span>',
            $this->renderSlider('<twig:ea:Slider size="lg" id="volume" root:class="mb-3" root:data-setting="volume" />')
        );
    }

    public function testTextPropsAreEscaped(): void
    {
        $html = $this->renderSlider('<twig:ea:Slider name="{{ name }}" aria-label="{{ label }}" />', [
            'name' => '"><script>alert(1)</script>',
            'label' => 'Volume "loud" <b>',
        ]);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('name="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', $html);
        self::assertStringContainsString('aria-label="Volume &quot;loud&quot; &lt;b&gt;"', $html);
    }

    /**
     * @param array<string, mixed> $context
     */
    /**
     * TwigComponent 2.x renders boolean attributes as 'disabled' and 3.x as 'disabled=""',
     * so the output is normalized to the first form.
     *
     * @param array<string, mixed> $context
     */
    private function renderSlider(string $template, array $context = []): string
    {
        return str_replace(' disabled=""', ' disabled', trim(static::getContainer()->get('twig')->createTemplate($template)->render($context)));
    }
}
