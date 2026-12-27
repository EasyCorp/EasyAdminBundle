<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Actions;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;

/**
 * Tests the built-in save actions with custom HTML attributes.
 *
 * @extends AbstractCrudController<Category>
 */
class SaveActionsHtmlAttributesCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Category::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name');
        yield TextField::new('slug');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->update(Crud::PAGE_EDIT, Action::SAVE_AND_RETURN, static fn (Action $action): Action => $action->setHtmlAttributes(['data-custom' => 'Value 1', 'value' => Action::SAVE_AND_CONTINUE]))
            ->update(Crud::PAGE_EDIT, Action::SAVE_AND_CONTINUE, static fn (Action $action): Action => $action->setHtmlAttributes(['data-custom' => 'Value 1']))
            ->update(Crud::PAGE_NEW, Action::SAVE_AND_RETURN, static fn (Action $action): Action => $action->setHtmlAttributes(['name' => 'custom_name']))
            ->update(Crud::PAGE_NEW, Action::SAVE_AND_ADD_ANOTHER, static fn (Action $action): Action => $action->setHtmlAttributes(['data-custom' => 'Value 1']));
    }
}
