<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\FieldPermission;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\BlogPost;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\CategoryCrudController;

/**
 * Everybody sees the associations (displayed by their names), but the properties
 * used to sort them (defined with setSortProperty()) are only visible to admins.
 *
 * @extends AbstractCrudController<BlogPost>
 */
class FieldPermissionBlogPostCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return BlogPost::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setDefaultSort(['id' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('title'),
            AssociationField::new('author')->setSortProperty('email'),
            EmailField::new('author.email')->setPermission('ROLE_ADMIN')->hideOnForm(),
            AssociationField::new('author.favoriteCategory')
                ->setCrudController(CategoryCrudController::class)
                ->setSortProperty('slug')
                ->hideOnForm(),
            TextField::new('author.favoriteCategory.slug')->setPermission('ROLE_ADMIN')->hideOnForm(),
        ];
    }
}
