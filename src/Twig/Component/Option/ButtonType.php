<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
enum ButtonType: string
{
    case Button = 'button';
    case Submit = 'submit';
}
