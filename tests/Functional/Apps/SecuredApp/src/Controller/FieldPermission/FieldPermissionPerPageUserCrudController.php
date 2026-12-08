<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\FieldPermission;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\User;

/**
 * Defines two fields for each property, displayed on different pages, and only
 * one of them requires ROLE_ADMIN.
 *
 * @extends AbstractCrudController<User>
 */
class FieldPermissionPerPageUserCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setSearchFields(['name', 'email', 'address.city'])
            ->setDefaultSort(['id' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            // all users see the name, but only admins can change it
            TextField::new('name')->hideOnForm(),
            TextField::new('name')->onlyOnForms()->setPermission('ROLE_ADMIN'),
            // all users set the email of the new items, but only admins see it afterwards
            EmailField::new('email')->hideWhenCreating()->setPermission('ROLE_ADMIN'),
            EmailField::new('email')->onlyWhenCreating(),
            // all users set the city in the forms, but only admins see it in 'index' and 'detail'
            TextField::new('address.city')->onlyOnForms(),
            TextField::new('address.city')->hideOnForm()->setPermission('ROLE_ADMIN'),
        ];
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('name')
            ->add('email')
            ->add('address.city');
    }
}
