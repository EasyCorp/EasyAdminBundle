<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Field\Configurator;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\AvatarField;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final class AvatarConfigurator implements FieldConfiguratorInterface
{
    public function supports(FieldDto $field, EntityDto $entityDto): bool
    {
        return AvatarField::class === $field->getFieldFqcn();
    }

    public function configure(FieldDto $field, EntityDto $entityDto, AdminContext $context): void
    {
        if (null === $field->getCustomOption(AvatarField::OPTION_HEIGHT)) {
            $isDetailAction = Action::DETAIL === $context->getCrud()->getCurrentAction();
            $field->setCustomOption(AvatarField::OPTION_HEIGHT, $isDetailAction ? 48 : 28);
        }

        if (null === $field->getCustomOption(AvatarField::OPTION_GRAVATAR_DEFAULT_IMAGE)) {
            $field->setCustomOption(AvatarField::OPTION_GRAVATAR_DEFAULT_IMAGE, 'mp');
        }

        if (false === $field->getCustomOption(AvatarField::OPTION_IS_GRAVATAR_EMAIL)) {
            return;
        }

        $normalizedEmail = strtolower(trim((string) $field->getValue()));
        if ('' === $normalizedEmail) {
            // a null formatted value makes EasyAdmin render the 'Null' label instead of the avatar
            $field->setFormattedValue(null);

            return;
        }

        $field->setFormattedValue(sprintf('https://www.gravatar.com/avatar/%s?s=%d&d=%s',
            md5($normalizedEmail),
            $field->getCustomOption(AvatarField::OPTION_HEIGHT),
            rawurlencode($field->getCustomOption(AvatarField::OPTION_GRAVATAR_DEFAULT_IMAGE))
        ));
    }
}
