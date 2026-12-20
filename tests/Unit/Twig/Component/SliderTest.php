<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Twig\Component;

use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Color;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Orientation;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Slider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SliderTest extends TestCase
{
    #[DataProvider('provideMountValues')]
    public function testMountValue(int|float|string|null $value, int|float|null $expectedValue): void
    {
        $slider = new Slider();
        $slider->mount(value: $value);

        $this->assertSame($expectedValue, $slider->value);
    }

    public static function provideMountValues(): iterable
    {
        yield [null, null];
        yield ['', null];
        yield ['invalid', null];
        yield ['0', 0];
        yield ['2.5', 2.5];
        yield [40, 40];
    }

    #[DataProvider('provideSizes')]
    public function testMountSize(string|Size $size, Size $expectedSize): void
    {
        $slider = new Slider();
        $slider->mount(size: $size);

        $this->assertSame($expectedSize, $slider->size);
    }

    public static function provideSizes(): iterable
    {
        yield ['sm', Size::Small];
        yield ['lg', Size::Large];
        yield ['xl', Size::Medium];
        yield [Size::Large, Size::Large];
    }

    #[DataProvider('provideOrientations')]
    public function testMountOrientation(string|Orientation $orientation, Orientation $expectedOrientation, string $expectedCssClass): void
    {
        $slider = new Slider();
        $slider->mount(orientation: $orientation);

        $this->assertSame($expectedOrientation, $slider->orientation);
        $this->assertSame($expectedCssClass, $slider->getDefaultCssClass());
    }

    public static function provideOrientations(): iterable
    {
        yield ['vertical', Orientation::Vertical, 'ea-slider ea-slider-vertical'];
        yield [Orientation::Vertical, Orientation::Vertical, 'ea-slider ea-slider-vertical'];
        yield ['horizontal', Orientation::Horizontal, 'ea-slider'];
        yield ['diagonal', Orientation::Horizontal, 'ea-slider'];
    }

    #[DataProvider('provideColors')]
    public function testMountColor(string $color): void
    {
        $slider = new Slider();
        $slider->mount(color: $color);

        $this->assertSame(Color::from($color), $slider->color);
        $this->assertSame('ea-slider ea-slider-'.$color, $slider->getDefaultCssClass());
    }

    public static function provideColors(): iterable
    {
        yield ['primary'];
        yield ['success'];
        yield ['warning'];
        yield ['danger'];
        yield ['info'];
    }

    public function testMountColorAsEnum(): void
    {
        $slider = new Slider();
        $slider->mount(color: Color::Warning);

        $this->assertSame(Color::Warning, $slider->color);
        $this->assertSame('ea-slider ea-slider-warning', $slider->getDefaultCssClass());
    }

    #[DataProvider('provideNoColors')]
    public function testMountWithoutColor(?string $color): void
    {
        $slider = new Slider();
        $slider->mount(color: $color);

        $this->assertNull($slider->color);
        $this->assertSame('ea-slider', $slider->getDefaultCssClass());
    }

    public static function provideNoColors(): iterable
    {
        yield [null];
        yield ['purple'];
    }

    /**
     * @param array<string, mixed> $props
     */
    #[DataProvider('provideValues')]
    public function testCurrentValueAndFill(array $props, int|float $expectedValue, float $expectedFill): void
    {
        $slider = new Slider();
        foreach ($props as $name => $value) {
            $slider->{$name} = $value;
        }

        $this->assertSame($expectedValue, $slider->getCurrentValue());
        $this->assertSame($expectedFill, $slider->getFill());
    }

    public static function provideValues(): iterable
    {
        yield 'middle of the default range' => [[], 50, 0.5];
        yield 'clamped to max' => [['value' => 150], 100, 1.0];
        yield 'clamped to min' => [['value' => -20], 0, 0.0];
        yield 'snapped to the closest step' => [['value' => 33, 'step' => 5], 35, 0.35];
        yield 'last step below max' => [['max' => 5, 'step' => 2], 2, 0.4];
        yield 'max reachable despite float noise' => [['value' => 0.3, 'max' => 0.3, 'step' => 0.1], 0.3, 1.0];
        yield 'halfway value despite float noise' => [['value' => 0.15, 'max' => 1, 'step' => 0.1], 0.2, 0.2];
        yield 'invalid steps are the default one' => [['value' => 33.6, 'step' => -5], 34, 0.34];
        yield 'decimal steps' => [['value' => 3.3, 'min' => -10, 'max' => 10, 'step' => 0.25], 3.25, 0.6625];
        yield 'any step keeps the middle of the range' => [['max' => 1, 'step' => 'any'], 0.5, 0.5];
        yield 'any step keeps decimals' => [['value' => 0.95, 'max' => 0.98, 'step' => 'any'], 0.95, 0.9694];
        yield 'max lower than min' => [['min' => 100, 'max' => 10], 100, 0.0];
    }

    /**
     * @param array<string, mixed> $props
     */
    #[DataProvider('provideWidthHints')]
    public function testValueWidthHint(array $props, string $expectedHint): void
    {
        $slider = new Slider();
        foreach ($props as $name => $value) {
            $slider->{$name} = $value;
        }

        $this->assertSame($expectedHint, $slider->getValueWidthHint());
    }

    public static function provideWidthHints(): iterable
    {
        yield [[], '100'];
        yield [['min' => -100, 'max' => 0], '-100'];
        yield [['min' => -5, 'max' => 50], '-50'];
        yield [['max' => 1, 'step' => 0.05], '1.99'];
        yield [['max' => 1, 'step' => 0.00001], '1.99999'];
        yield [['min' => 1000.1, 'max' => 1010, 'step' => 0.1], '1010.9'];
        yield [['max' => 1, 'step' => 2.5e-7], '1.99999999'];
        yield [['max' => 1, 'step' => 'any'], '1.99'];
        yield [['max' => 100, 'step' => 'any'], '100'];
        yield [['max' => 100, 'value' => 33.333, 'step' => 'any'], '100.999'];
        yield [['max' => 1e20, 'step' => 1e19], '100000000000000000000'];
    }
}
