<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\NestedCrudForm;

use EasyCorp\Bundle\EasyAdminBundle\Config\Asset;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\BlogPost;

/**
 * CRUD controller for BlogPost with fields that need their own assets: a text editor
 * that also adds HTML content to the page and an embedded CRUD form of the author.
 *
 * @extends AbstractCrudController<BlogPost>
 */
class BlogPostWithTextEditorCrudController extends AbstractCrudController
{
    public const PAGE_LIMITED_JS_FILE = 'page-limited.js';
    public const BODY_CONTENT = '<template data-test-body-content="blog-post-content"></template>';

    public static function getEntityFqcn(): string
    {
        return BlogPost::class;
    }

    public function configureFields(string $pageName): iterable
    {
        // the forms that edit and create blog posts limit the same asset to different pages
        $pageLimitedAsset = Asset::new(self::PAGE_LIMITED_JS_FILE);
        yield TextField::new('title')
            ->addJsFiles(Crud::PAGE_EDIT === $pageName ? $pageLimitedAsset->onlyWhenUpdating() : $pageLimitedAsset->onlyWhenCreating());
        yield TextEditorField::new('content')
            ->addHtmlContentsToBody(self::BODY_CONTENT);
        yield AssociationField::new('author')
            ->renderAsEmbeddedForm(UserWithEditOnlyBodyContentCrudController::class);
    }
}
