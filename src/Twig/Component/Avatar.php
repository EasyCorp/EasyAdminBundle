<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Twig\Component;

use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Radius;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Renders the picture of a user, a team or any other entity: an image, or the
 * initials of its name when there is no image, or an icon when there is no name.
 * Based on shadcn's Avatar: https://ui.shadcn.com/docs/components/base/avatar.
 */
class Avatar
{
    /**
     * The URL of the image; if it fails to load, the initials (or the icon) are displayed instead.
     */
    public ?string $src = null;
    /**
     * The name of the user or entity (a string or a translatable object); it's the accessible name of the avatar and the source of its initials (when null, assistive technologies ignore the avatar).
     */
    public ?string $name = null;
    /**
     * The text displayed instead of the initials of the name (use 1 or 2 characters, e.g. '+3' when the avatar counts the hidden items of a group).
     */
    public ?string $initials = null;
    /**
     * The name of the icon displayed when there is no image and no initials (default: a user icon).
     */
    public ?string $icon = null;
    /**
     * The size of the avatar: 'sm' (24px), 'md' (32px) or 'lg' (40px).
     */
    public Size $size = Size::Medium;
    /**
     * The border radius of the avatar: 'none', 'sm', 'md', 'lg' or 'full' (round).
     */
    public Radius $radius = Radius::Full;

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function mount(string|Size $size = Size::Medium, string|Radius $radius = Radius::Full, string|TranslatableInterface|null $name = null, string|TranslatableInterface|null $initials = null): void
    {
        $this->name = $name instanceof TranslatableInterface ? $name->trans($this->translator) : $name;
        $this->initials = $initials instanceof TranslatableInterface ? $initials->trans($this->translator) : $initials;

        // unknown sizes fall back to the base 'md' size, which emits no CSS class
        $this->size = \is_string($size) ? (Size::tryFrom($size) ?? Size::Medium) : $size;
        $this->radius = \is_string($radius) ? (Radius::tryFrom($radius) ?? Radius::Full) : $radius;
    }

    public function getDefaultCssClass(): string
    {
        $cssClasses = ['ea-avatar'];

        if (Size::Medium !== $this->size) {
            $cssClasses[] = 'ea-avatar-'.$this->size->value;
        }

        $cssClasses[] = $this->radius->cssClass();

        return implode(' ', $cssClasses);
    }

    /**
     * Returns the explicit initials or, if not set, the first letter of the first
     * and the last words of the name (e.g. 'María José Núñez' returns 'MN').
     */
    public function getDisplayedInitials(): string
    {
        $initials = trim($this->initials ?? '');
        if ('' !== $initials) {
            return $initials;
        }

        // words without letters or digits (e.g. '-' or '&') don't provide initials;
        // \X takes the whole grapheme (e.g. a letter with accents or a decomposed Hangul syllable)
        preg_match_all('/(?<!\S)[^\p{L}\p{N}\s]*(?=[\p{L}\p{N}])(\X)/u', $this->name ?? '', $matches);
        $firstLetters = $matches[1];
        if ([] === $firstLetters) {
            return '';
        }

        $initials = [$firstLetters[0]];
        if (\count($firstLetters) > 1) {
            $initials[] = $firstLetters[\count($firstLetters) - 1];
        }

        return implode('', array_map($this->toUppercaseLetter(...), $initials));
    }

    public function getAccessibleName(): ?string
    {
        $name = trim($this->name ?? '');

        return '' === $name ? null : $name;
    }

    /**
     * Keeps letters whose uppercase has more characters (e.g. 'ß' becomes 'SS').
     * It doesn't use MB_CASE_UPPER_SIMPLE because symfony/polyfill-mbstring doesn't define it.
     */
    private function toUppercaseLetter(string $letter): string
    {
        $uppercase = mb_strtoupper($letter);

        return mb_strlen($uppercase) === mb_strlen($letter) ? $uppercase : $letter;
    }
}
