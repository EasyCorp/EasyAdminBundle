<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Event;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 *
 * @template TEntity of object
 *
 * @extends AbstractLifecycleEvent<TEntity>
 */
final class AfterEntityPersistedEvent extends AbstractLifecycleEvent
{
    use StoppableEventTrait;
}
