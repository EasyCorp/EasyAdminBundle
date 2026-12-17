<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Twig\Component;

use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Color;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Orientation;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\SliderValueDisplay;

/**
 * A styled native range input to select a number inside a range.
 * Based on shadcn's Slider: https://ui.shadcn.com/docs/components/base/slider.
 */
class Slider
{
    // differences beyond this precision are float noise (e.g. 0.3 / 0.1 = 2.9999999999999996)
    private const STEP_COUNT_PRECISION = 9;

    /**
     * The name attribute of the input (for form submission).
     */
    public ?string $name = null;
    /**
     * The initial value; when it's null, browsers select the middle of the range.
     */
    public int|float|null $value = null;
    /**
     * The lowest value that can be selected.
     */
    public int|float $min = 0;
    /**
     * The highest value that can be selected.
     */
    public int|float $max = 100;
    /**
     * The granularity of the values that can be selected ('any' allows any value).
     */
    public int|float|string $step = 1;
    /**
     * Whether the slider is disabled.
     */
    public bool $disabled = false;
    /**
     * The size of the slider: 'sm', 'md' or 'lg'.
     */
    public Size $size = Size::Medium;
    /**
     * The orientation of the slider: 'horizontal' or 'vertical' (vertical sliders grow from bottom to top).
     */
    public Orientation $orientation = Orientation::Horizontal;
    /**
     * The color of the filled part of the track: 'primary', 'success', 'warning', 'danger' or 'info'
     * (a string or a `Color` enum case); null keeps the default look (the primary color of the backend).
     */
    public ?Color $color = null;
    /**
     * How the current value is displayed: 'none' or 'inline' (next to the slider and updated while it changes).
     */
    public SliderValueDisplay $valueDisplay = SliderValueDisplay::None;

    public function mount(int|float|string|null $value = null, string|Size $size = Size::Medium, string|Color|null $color = null, string|Orientation $orientation = Orientation::Horizontal, string|SliderValueDisplay $valueDisplay = SliderValueDisplay::None): void
    {
        // form themes pass the value as a string, which is empty when there's no value
        $this->value = is_numeric($value) ? $value + 0 : null;
        $this->orientation = \is_string($orientation) ? (Orientation::tryFrom($orientation) ?? Orientation::Horizontal) : $orientation;
        // unknown sizes fall back to the base 'md' size, which emits no CSS class
        $this->size = \is_string($size) ? (Size::tryFrom($size) ?? Size::Medium) : $size;
        $this->color = \is_string($color) ? Color::tryFrom($color) : $color;
        $this->valueDisplay = \is_string($valueDisplay) ? (SliderValueDisplay::tryFrom($valueDisplay) ?? SliderValueDisplay::None) : $valueDisplay;
    }

    public function getDefaultCssClass(): string
    {
        $cssClasses = ['ea-slider'];

        if (Size::Medium !== $this->size) {
            $cssClasses[] = 'ea-slider-'.$this->size->value;
        }

        if (Orientation::Vertical === $this->orientation) {
            $cssClasses[] = 'ea-slider-vertical';
        }

        if (null !== $this->color) {
            $cssClasses[] = 'ea-slider-'.$this->color->value;
        }

        if ($this->disabled) {
            $cssClasses[] = 'ea-slider-disabled';
        }

        return implode(' ', $cssClasses);
    }

    public function isVertical(): bool
    {
        return Orientation::Vertical === $this->orientation;
    }

    /**
     * The value that browsers display: the middle of the range by default, clamped to
     * the range and snapped to the closest step (computed here so the first paint is
     * right without JavaScript).
     */
    public function getCurrentValue(): int|float
    {
        $rangeEnd = $this->getRangeEnd();
        $current = max($this->min, min($rangeEnd, $this->value ?? $this->min + ($rangeEnd - $this->min) / 2));

        $step = $this->getStepNumber();
        if (null === $step) {
            return $current;
        }

        $stepCount = round($this->countSteps($current, $step));
        $maxStepCount = floor($this->countSteps($rangeEnd, $step));
        $current = round($this->min + min($stepCount, $maxStepCount) * $step, $this->getDecimals());

        return \is_int($this->min) && \is_int($step) ? (int) $current : $current;
    }

    /**
     * The current value as it's displayed next to the slider. When any value is allowed,
     * the decimals are limited because dragging the slider selects values like 33.8461538.
     */
    public function getDisplayedValue(): int|float
    {
        $decimals = $this->getMaxDisplayedDecimals();

        return null === $decimals ? $this->getCurrentValue() : round($this->getCurrentValue(), $decimals);
    }

    /**
     * The maximum number of decimals to display, or null when the step already limits them.
     */
    public function getMaxDisplayedDecimals(): ?int
    {
        return null === $this->getStepNumber() ? $this->getDecimals() : null;
    }

    /**
     * The position of the current value inside the range, from 0 to 1.
     */
    public function getFill(): float
    {
        $rangeEnd = $this->getRangeEnd();
        if ($rangeEnd <= $this->min) {
            return 0;
        }

        return round(($this->getCurrentValue() - $this->min) / ($rangeEnd - $this->min), 4);
    }

    /**
     * The widest value that the slider can display (sign, integer digits and decimals),
     * used to reserve the width of the value output.
     */
    public function getValueWidthHint(): string
    {
        $decimals = $this->getDecimals();

        return ($this->min < 0 ? '-' : '')
            .number_format(floor(max(abs($this->min), abs($this->max))), 0, '', '')
            .($decimals > 0 ? '.'.str_repeat('9', $decimals) : '');
    }

    private function getRangeEnd(): int|float
    {
        return max($this->min, $this->max);
    }

    private function getStepNumber(): int|float|null
    {
        if (\is_string($this->step) && 'any' === strtolower($this->step)) {
            return null;
        }

        // browsers replace invalid steps by the default one
        return is_numeric($this->step) && $this->step > 0 ? $this->step + 0 : 1;
    }

    private function countSteps(int|float $value, int|float $step): float
    {
        return round(($value - $this->min) / $step, self::STEP_COUNT_PRECISION);
    }

    private function getDecimals(): int
    {
        $step = $this->getStepNumber();
        if (null !== $step) {
            return max(self::countDecimals($this->min), self::countDecimals($step));
        }

        // enough decimals to display at least 100 different values inside the range
        $range = $this->getRangeEnd() - $this->min;
        $rangeDecimals = $range > 0 ? max(0, (int) ceil(2 - log10($range))) : 0;

        return max($rangeDecimals, self::countDecimals($this->min), self::countDecimals($this->max), self::countDecimals($this->value ?? 0));
    }

    private static function countDecimals(int|float $number): int
    {
        if (\is_int($number)) {
            return 0;
        }

        // var_export() uses the shortest representation that round-trips (like JavaScript),
        // so 1000.1 has one decimal instead of the binary noise of sprintf('%.14F')
        $representation = var_export(abs($number), true);
        if (1 === preg_match('/^\d+(?:\.(\d+))?E([+-]\d+)$/', $representation, $matches)) {
            return max(0, \strlen(rtrim($matches[1], '0')) - (int) $matches[2]);
        }

        return \strlen(rtrim(explode('.', $representation)[1] ?? '', '0'));
    }
}
