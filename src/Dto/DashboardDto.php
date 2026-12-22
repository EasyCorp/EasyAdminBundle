<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Dto;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\ColorScheme;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final class DashboardDto
{
    private string $routeName;
    private string $faviconPath = 'data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 128 128%22><text y=%221.2em%22 font-size=%2296%22>⬛</text></svg>';
    private string $title = 'EasyAdmin';
    private string $translationDomain = 'messages';
    private ?string $textDirection = null;
    private string $contentWidth = Crud::LAYOUT_CONTENT_DEFAULT;
    private string $sidebarWidth = Crud::LAYOUT_SIDEBAR_DEFAULT;
    private bool $contentWidthConfigured = false;
    private bool $sidebarWidthConfigured = false;
    private bool $absoluteUrls = true;
    private bool $enableDarkMode = true;
    private string $defaultColorScheme = ColorScheme::AUTO;
    /**
     * @var LocaleDto[]
     */
    private array $locales = [];
    private bool $useEntityTranslations = false;
    private ?ThemeDto $theme = null;
    private ?ComponentDefaultsDto $componentDefaults = null;

    public function getRouteName(): string
    {
        return $this->routeName;
    }

    public function setRouteName(string $routeName): void
    {
        $this->routeName = $routeName;
    }

    public function getFaviconPath(): string
    {
        return $this->faviconPath;
    }

    public function setFaviconPath(string $faviconPath): void
    {
        $this->faviconPath = $faviconPath;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getTranslationDomain(): string
    {
        return $this->translationDomain;
    }

    public function setTranslationDomain(string $translationDomain): void
    {
        $this->translationDomain = $translationDomain;
    }

    public function getTextDirection(): ?string
    {
        return $this->textDirection;
    }

    public function setTextDirection(?string $textDirection): void
    {
        $this->textDirection = $textDirection;
    }

    public function getContentWidth(): string
    {
        return $this->contentWidth;
    }

    public function setContentWidth(string $contentWidth): void
    {
        $this->contentWidth = $contentWidth;
        $this->contentWidthConfigured = true;
    }

    public function isContentWidthConfigured(): bool
    {
        return $this->contentWidthConfigured;
    }

    public function getSidebarWidth(): string
    {
        return $this->sidebarWidth;
    }

    public function setSidebarWidth(string $sidebarWidth): void
    {
        $this->sidebarWidth = $sidebarWidth;
        $this->sidebarWidthConfigured = true;
    }

    public function isSidebarWidthConfigured(): bool
    {
        return $this->sidebarWidthConfigured;
    }

    public function getAbsoluteUrls(): bool
    {
        return $this->absoluteUrls;
    }

    public function setAbsoluteUrls(bool $absoluteUrls): self
    {
        $this->absoluteUrls = $absoluteUrls;

        return $this;
    }

    public function setEnableDarkMode(bool $enableDarkMode): self
    {
        $this->enableDarkMode = $enableDarkMode;

        return $this;
    }

    public function isDarkModeEnabled(): bool
    {
        return $this->enableDarkMode;
    }

    public function getDefaultColorScheme(): string
    {
        return $this->defaultColorScheme;
    }

    public function setDefaultColorScheme(string $defaultColorScheme): self
    {
        $this->defaultColorScheme = $defaultColorScheme;

        return $this;
    }

    /**
     * @return LocaleDto[]
     */
    public function getLocales(): array
    {
        return $this->locales;
    }

    /**
     * @param LocaleDto[] $locales
     */
    public function setLocales(array $locales): void
    {
        $this->locales = $locales;
    }

    public function isUseEntityTranslations(): bool
    {
        return $this->useEntityTranslations;
    }

    public function getTheme(): ?ThemeDto
    {
        return $this->theme;
    }

    public function setTheme(?ThemeDto $theme): void
    {
        $this->theme = $theme;
    }

    /**
     * The component defaults configured in the configureCrud() method of the dashboard.
     */
    public function getComponentDefaults(): ComponentDefaultsDto
    {
        return $this->componentDefaults ?? new ComponentDefaultsDto();
    }

    public function setComponentDefaults(ComponentDefaultsDto $componentDefaults): void
    {
        $this->componentDefaults = $componentDefaults;
    }

    public function setUseEntityTranslations(bool $useEntityTranslations): self
    {
        $this->useEntityTranslations = $useEntityTranslations;

        return $this;
    }
}
