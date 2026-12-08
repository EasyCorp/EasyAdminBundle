<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\NestedCrudForm;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\User;

/**
 * CRUD controller for User whose name adds HTML content to the page only when
 * editing an existing user.
 *
 * @extends AbstractCrudController<User>
 */
class UserWithEditOnlyBodyContentCrudController extends AbstractCrudController
{
    public const BODY_CONTENT = '<template data-test-body-content="user-edit-page"></template>';

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureFields(string $pageName): iterable
    {
        $name = TextField::new('name');
        if (Crud::PAGE_EDIT === $pageName) {
            $name->addHtmlContentsToBody(self::BODY_CONTENT);
        }

        yield $name;
    }
}
