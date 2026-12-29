<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic;

use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AvatarField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Synthetic\FieldTestEntity;

/**
 * Gravatar avatars with the default template, a custom template and a formatValue() callable.
 *
 * @extends AbstractCrudController<FieldTestEntity>
 */
class FieldTestEntityGravatarCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return FieldTestEntity::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AvatarField::new('avatarField')->setIsGravatarEmail();
        yield AvatarField::new('emailField')
            ->setIsGravatarEmail()
            ->setTemplatePath('admin/field/custom_avatar.html.twig');
        yield AvatarField::new('textField')
            ->setIsGravatarEmail()
            ->formatValue(static fn (?string $value): string => 'https://example.com/formatted.png');
    }
}
