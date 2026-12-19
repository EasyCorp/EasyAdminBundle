<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Filters;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\User;

/**
 * @extends AbstractCrudController<User>
 */
class UserToManyEntityFilterCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setPaginatorPageSize(100);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id');
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('followedCategories')->canSelectMultiple(false))
            ->add(EntityFilter::new('blogPosts')->setFormTypeOption('value_type_options.choice_label', 'title'))
            ->add(EntityFilter::new('favoriteCategory.blogPosts')->setFormTypeOption('value_type_options.choice_label', 'title'));
    }
}
