<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\EventListener;

use EasyCorp\Bundle\EasyAdminBundle\EventListener\TranslatableComponentAttributesListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\TwigComponent\AnonymousComponent;
use Symfony\UX\TwigComponent\ComponentMetadata;
use Symfony\UX\TwigComponent\Event\PreMountEvent;

final class TranslatableComponentAttributesListenerTest extends TestCase
{
    public function testStringableTranslatablesAreTranslatedInEasyAdminComponents(): void
    {
        $event = $this->dispatch('ea:Switch', ['aria-label' => $this->createStringableTranslatable(), 'size' => 'sm', 'checked' => true]);

        self::assertSame(['aria-label' => 'translated', 'size' => 'sm', 'checked' => true], $event->getData());
    }

    public function testComponentsOfTheApplicationAreNotChanged(): void
    {
        $label = $this->createStringableTranslatable();

        self::assertSame(['aria-label' => $label], $this->dispatch('ProductCard', ['aria-label' => $label])->getData());
    }

    /**
     * @param array<string, mixed> $props
     */
    private function dispatch(string $componentName, array $props): PreMountEvent
    {
        $event = new PreMountEvent(new AnonymousComponent(), $props, new ComponentMetadata(['key' => $componentName, 'template' => 'component.html.twig']));
        (new TranslatableComponentAttributesListener(new IdentityTranslator()))($event);

        return $event;
    }

    private function createStringableTranslatable(): TranslatableInterface
    {
        return new class implements TranslatableInterface, \Stringable {
            public function trans(TranslatorInterface $translator, ?string $locale = null): string
            {
                return 'translated';
            }

            public function __toString(): string
            {
                return 'message_id';
            }
        };
    }
}
