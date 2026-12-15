<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Field\Configurator;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\LocaleField;
use Symfony\Component\Intl\Exception\MissingResourceException;
use Symfony\Component\Intl\Locales;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final class LocaleConfigurator implements FieldConfiguratorInterface
{
    public function supports(FieldDto $field, EntityDto $entityDto): bool
    {
        return LocaleField::class === $field->getFieldFqcn();
    }

    public function configure(FieldDto $field, EntityDto $entityDto, AdminContext $context): void
    {
        $field->setFormTypeOptionIfNotSet('attr.data-ea-widget', 'ea-autocomplete');

        if (\in_array($context->getCrud()->getCurrentPage(), [Crud::PAGE_EDIT, Crud::PAGE_NEW], true)) {
            $field->setFormTypeOption('choices', $this->generateFormTypeChoices($field->getCustomOption(LocaleField::OPTION_LOCALE_CODES_TO_KEEP), $field->getCustomOption(LocaleField::OPTION_LOCALE_CODES_TO_REMOVE)));
            $field->setFormTypeOption('choice_loader', null);
            // locale names passed to the form are already translated, so don't translate them again in the template
            $field->setFormTypeOptionIfNotSet('choice_translation_domain', false);
        }

        if (null === $localeCode = $field->getValue()) {
            return;
        }

        // the stored value can be written outside of the backend without validation, so an
        // unknown code must not break the pages that display it (same as in CountryField)
        $field->setFormattedValue($this->getLocaleName($localeCode) ?? sprintf('Unknown "%s" locale code', $localeCode));
    }

    private function getLocaleName(string $localeCode): ?string
    {
        try {
            return Locales::getName($localeCode);
        } catch (MissingResourceException) {
            return null;
        }
    }

    /**
     * @param array<string>|null $localeCodesToKeep
     * @param array<string>|null $localeCodesToRemove
     *
     * @return array<string>
     */
    private function generateFormTypeChoices(?array $localeCodesToKeep, ?array $localeCodesToRemove): array
    {
        $locales = Locales::getNames();
        if (null !== $localeCodesToKeep) {
            $locales = array_intersect_key($locales, array_flip($localeCodesToKeep));
        }
        if (null !== $localeCodesToRemove) {
            $locales = array_diff_key($locales, array_flip($localeCodesToRemove));
        }

        $choices = [];
        $nameCounts = array_count_values($locales);
        foreach ($locales as $localeCode => $localeName) {
            $label = $nameCounts[$localeName] > 1 ? sprintf('%s (%s)', $localeName, $localeCode) : $localeName;
            $choices[$label] = $localeCode;
        }

        return $choices;
    }
}
