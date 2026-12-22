<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option;

enum SpinnerVariant: string
{
    // these match the spinner variants defined in the EasyAdmin theme
    // see assets/css/easyadmin-theme/spinners.css
    case Ring = 'ring';
    case Braille = 'braille';
    case Spokes = 'spokes';
    case Dots = 'dots';
    case Bars = 'bars';
}
