<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\FieldPermission;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\User;

/**
 * The properties are configured with two fields: the one of the forms is only for admins
 * and the one of the listings is displayed to all users, with its own sort options.
 *
 * @extends AbstractCrudController<User>
 */
class FieldPermissionSeveralFieldsUserCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setSearchFields(['name'])
            ->setDefaultSort(['id' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('name'),
            EmailField::new('email')->onlyOnForms()->setPermission('ROLE_ADMIN'),
            TextField::new('email')->hideOnForm()->setSortable(false),
            AssociationField::new('favoriteCategory')->onlyOnForms()->setPermission('ROLE_ADMIN')->setSortProperty('name'),
            AssociationField::new('favoriteCategory')->hideOnForm(),
        ];
    }
}
