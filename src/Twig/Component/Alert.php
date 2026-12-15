<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Twig\Component;

use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\AlertVariant;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Highlights important messages that require the user's attention, such as notifications and flash messages.
 * Inspired by https://primer.style/components/banner and https://ui.shadcn.com/docs/components/alert.
 */
class Alert
{
    /**
     * The color and meaning of the alert: the usual Bootstrap values ('info', 'success', 'warning', 'danger', etc.; 'notice' and 'error' are aliases of 'info' and 'danger'), and any other value is added as an 'alert-{variant}' CSS class.
     */
    public AlertVariant $variant = AlertVariant::Info;
    /**
     * Whether to display a button to close the alert.
     */
    public bool $dismissible = false;
    /**
     * Deprecated since 5.12.0, use the 'dismissible' prop instead.
     *
     * @deprecated since EasyAdmin 5.12.0, use the "dismissible" prop instead
     */
    public bool $withDismissButton = false;
    /**
     * The name of the optional icon displayed before the contents.
     */
    public ?string $icon = null;
    /**
     * The optional title displayed above the message (use the title block for custom HTML contents).
     */
    public ?string $title = null;
    private ?string $customVariant = null;

    public function mount(string|AlertVariant $variant = AlertVariant::Info): void
    {
        if (\is_string($variant)) {
            $resolved = AlertVariant::tryFrom($variant);
            $this->variant = $resolved ?? AlertVariant::Info;
            if (null === $resolved) {
                $this->customVariant = $variant;
            }
        } else {
            $this->variant = $variant;
        }
    }

    /**
     * Resolves the deprecated 'withDismissButton' prop into 'dismissible' (an explicit
     * 'dismissible' wins) and mirrors the result into 'withDismissButton', because
     * overridden Alert templates written before 5.12.0 read 'this.withDismissButton'.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    #[PreMount]
    public function resolveDismissible(array $data): array
    {
        if (\array_key_exists('withDismissButton', $data)) {
            trigger_deprecation('easycorp/easyadmin-bundle', '5.12.0', 'The "withDismissButton" prop of the <twig:ea:Alert> component is deprecated and it will be removed in EasyAdmin 6.0. Use the "dismissible" prop instead.');

            if (!\array_key_exists('dismissible', $data)) {
                $data['dismissible'] = $data['withDismissButton'];
            }
        }

        if (\array_key_exists('dismissible', $data)) {
            $data['withDismissButton'] = $data['dismissible'];
        }

        return $data;
    }

    public function isDismissible(): bool
    {
        return $this->dismissible || $this->withDismissButton;
    }

    /**
     * Urgent variants ask screen readers to announce updates immediately (role="alert");
     * the rest ask for polite announcements (role="status").
     */
    public function getDefaultRole(): string
    {
        return match ($this->variant) {
            AlertVariant::Danger, AlertVariant::Error, AlertVariant::Warning => 'alert',
            default => 'status',
        };
    }

    public function getDefaultCssClass(): string
    {
        $cssClass = sprintf('alert %s', $this->variant->asBootstrapCssClass());
        if (null !== $this->customVariant) {
            $cssClass .= sprintf(' alert-%s', $this->customVariant);
        }
        if ($this->isDismissible()) {
            $cssClass .= ' alert-dismissible';
        }

        return $cssClass;
    }
}
