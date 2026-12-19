<?php

namespace EasyCorp\Bundle\EasyAdminBundle\EventListener;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\TwigComponent\Event\PreMountEvent;

/**
 * TwigComponent casts the stringable values of the HTML attributes to strings before
 * rendering the component. In Symfony versions older than 8.0, TranslatableMessage is
 * stringable, so attributes like 'aria-label' would contain its message ID instead of
 * the translation.
 *
 * @internal
 *
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final readonly class TranslatableComponentAttributesListener
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    public function __invoke(PreMountEvent $event): void
    {
        if (!str_starts_with($event->getMetadata()?->getName() ?? '', 'ea:')) {
            return;
        }

        $data = $event->getData();
        foreach ($data as $name => $value) {
            if ($value instanceof TranslatableInterface && $value instanceof \Stringable) {
                $data[$name] = $value->trans($this->translator);
            }
        }

        $event->setData($data);
    }
}
