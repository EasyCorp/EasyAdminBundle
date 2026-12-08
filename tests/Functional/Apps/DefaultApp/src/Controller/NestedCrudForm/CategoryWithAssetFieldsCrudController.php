<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\NestedCrudForm;

use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;

/**
 * CRUD controller for Category whose name adds HTML content to the page and whose
 * blog posts are edited with CRUD forms that include a text editor.
 *
 * @extends AbstractCrudController<Category>
 */
class CategoryWithAssetFieldsCrudController extends AbstractCrudController
{
    public const BODY_CONTENT = '<template data-test-body-content="category-name"></template>';

    public static function getEntityFqcn(): string
    {
        return Category::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name')
            ->addHtmlContentsToBody(self::BODY_CONTENT);
        yield CollectionField::new('blogPosts')
            ->useEntryCrudForm(BlogPostWithTextEditorCrudController::class);
    }
}
