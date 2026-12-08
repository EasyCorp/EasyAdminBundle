<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\FieldPermission;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\User;

/**
 * The restricted fields are not returned for the 'index' page: the email is only
 * displayed on the 'detail' page and the favorite category on the 'new' form, inside
 * a fieldset that only admins see.
 *
 * @extends AbstractCrudController<User>
 */
class FieldPermissionOtherPagesUserCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setSearchFields(['name', 'email', 'favoriteCategory.name'])
            ->setDefaultSort(['id' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('name');

        if (Crud::PAGE_DETAIL === $pageName) {
            yield EmailField::new('email')->setPermission('ROLE_ADMIN');
        }

        if (Crud::PAGE_NEW === $pageName) {
            yield FormField::addFieldset('Private')->setPermission('ROLE_ADMIN');
            yield AssociationField::new('favoriteCategory');
        }
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('name')
            ->add('email')
            ->add('favoriteCategory.name');
    }
}
