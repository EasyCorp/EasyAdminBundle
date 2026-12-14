<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\NestedCrudForm;

use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\CategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\BlogPost;
use Symfony\Component\Validator\Constraints\Valid;

/**
 * CRUD controller for BlogPost whose categories can be added but not deleted.
 * This is used to test which collection items show the delete button.
 *
 * @extends AbstractCrudController<BlogPost>
 */
class BlogPostWithUndeletableCategoriesCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return BlogPost::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('title');
        yield CollectionField::new('categories')
            ->allowDelete(false)
            // without this, the constraints of Category aren't checked and invalid items are saved
            ->setFormTypeOption('constraints', [new Valid()])
            ->useEntryCrudForm(CategoryCrudController::class);
    }
}
