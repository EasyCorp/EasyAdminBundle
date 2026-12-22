<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option;

/**
 * Shared orientation token for EasyAdmin components ('horizontal'/'vertical').
 * Each component picks its own default orientation and builds its own CSS class
 * from the enum value.
 */
enum Orientation: string
{
    case Horizontal = 'horizontal';
    case Vertical = 'vertical';
}
