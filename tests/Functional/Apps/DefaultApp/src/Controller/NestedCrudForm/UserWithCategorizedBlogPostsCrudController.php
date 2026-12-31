<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\NestedCrudForm;

use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\User;

/**
 * CRUD controller for User with nested collections; the first and the last one
 * have the same name: User::$blogPosts > BlogPost::$categories > Category::$blogPosts.
 *
 * @extends AbstractCrudController<User>
 */
class UserWithCategorizedBlogPostsCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield CollectionField::new('blogPosts')
            ->useEntryCrudForm(BlogPostWithNestedCategoriesCrudController::class);
    }
}
