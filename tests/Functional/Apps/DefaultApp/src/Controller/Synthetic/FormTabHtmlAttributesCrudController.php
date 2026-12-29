<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic;

use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Synthetic\FormTestEntity;

/**
 * @extends AbstractCrudController<FormTestEntity>
 */
class FormTabHtmlAttributesCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return FormTestEntity::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addTab('Tab 1')
            ->addCssClass('css-class-1')
            ->setHtmlAttributes(['data-a' => '1', 'data-b' => '"2"', 'class' => 'custom-tab-class']);
        yield TextField::new('name');

        yield FormField::addTab('Tab 2');
        yield TextField::new('description');
    }
}
