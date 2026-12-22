<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option;

/**
 * How the Slider component displays its current value: 'none' doesn't display it
 * and 'inline' displays it next to the slider.
 */
enum SliderValueDisplay: string
{
    case None = 'none';
    case Inline = 'inline';
}
