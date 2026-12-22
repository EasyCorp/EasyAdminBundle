<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Config\Option;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final class ReplacedFileBehavior
{
    public const DELETE = 'delete';
    public const KEEP = 'keep';
    public const KEEP_OR_FAIL = 'keep_or_fail';
}
