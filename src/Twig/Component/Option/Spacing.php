<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option;

/**
 * Shared spacing token for EasyAdmin components ('none'/'xs'/'sm'/'md'/'lg'/'xl'
 * scale), used by layout options such as the gap between the items of a Stack.
 * The steps map to the theme spacing scale: 0, --ea-sp-2 (4px), --ea-sp-4 (8px),
 * --ea-sp-6 (12px), --ea-sp-8 (16px) and --ea-sp-12 (24px) with the default
 * base unit. The default spacing of each component emits no CSS class. Like the
 * size scale, spacing CSS classes are component-specific (e.g. 'ea-stack-gap-lg');
 * every component that uses this scale must map each case to the same step,
 * so the same value means the same space everywhere.
 */
enum Spacing: string
{
    case None = 'none';
    case ExtraSmall = 'xs';
    case Small = 'sm';
    case Medium = 'md';
    case Large = 'lg';
    case ExtraLarge = 'xl';
}
