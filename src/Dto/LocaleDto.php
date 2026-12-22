<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Dto;

/**
 * @author Jakub Caban <kuba.iluvatar@gmail.com>
 */
final readonly class LocaleDto
{
    public function __construct(
        private string $locale,
        private string $name,
        private ?string $icon = null,
    ) {
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }
}
