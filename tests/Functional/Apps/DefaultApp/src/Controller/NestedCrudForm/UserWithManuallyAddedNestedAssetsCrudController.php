<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\NestedCrudForm;

use EasyCorp\Bundle\EasyAdminBundle\Config\Asset;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\User;

/**
 * CRUD controller for User that adds by hand, in the field that embeds the CRUD form
 * of the favorite category, an asset that a field of the nested forms adds too.
 *
 * @extends AbstractCrudController<User>
 */
class UserWithManuallyAddedNestedAssetsCrudController extends AbstractCrudController
{
    public const DEPENDENCY_JS_FILE = 'dependency-added-by-hand.js';

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name');
        yield AssociationField::new('favoriteCategory')
            ->renderAsEmbeddedForm(CategoryWithAssetFieldsCrudController::class)
            ->addJsFiles(self::DEPENDENCY_JS_FILE, Asset::fromEasyAdminAssetPackage('field-text-editor.js')->htmlAttr('data-test-added-by-hand', 'true'))
            // the nested text editor needs this asset on the page that creates users too
            ->addCssFiles(Asset::fromEasyAdminAssetPackage('field-text-editor.css')->onlyWhenUpdating());
    }
}
