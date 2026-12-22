<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Event;

use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final readonly class AfterEntityBuiltEvent
{
    public function __construct(private EntityDto $entityDto)
    {
    }

    public function getEntity(): EntityDto
    {
        return $this->entityDto;
    }
}
