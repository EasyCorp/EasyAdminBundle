<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Field\Configurator;

use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * Runs after the built-in configurators and replaces the formatted value
 * of the fields that set the 'masked' custom option to hide their value.
 */
#[AsTaggedItem(priority: -100)]
final class MaskedValueConfigurator implements FieldConfiguratorInterface
{
    public const OPTION_MASKED = 'masked';

    public function supports(FieldDto $field, EntityDto $entityDto): bool
    {
        return true === $field->getCustomOption(self::OPTION_MASKED);
    }

    public function configure(FieldDto $field, EntityDto $entityDto, AdminContext $context): void
    {
        $field->setFormattedValue('Masked 1');
    }
}
