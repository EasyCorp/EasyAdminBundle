<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option;

/**
 * Shared color token for EasyAdmin components ('primary'/'success'/'warning'/'danger'/'info').
 * A null color means the base look of each component, which emits no CSS class. Each
 * component builds its own CSS class from the enum value, maps every case to the same
 * --button-*-tone token, and may support only a subset of the scale.
 */
enum Color: string
{
    case Primary = 'primary';
    case Success = 'success';
    case Warning = 'warning';
    case Danger = 'danger';
    case Info = 'info';
}
