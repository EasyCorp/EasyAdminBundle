<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Sort;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;

/**
 * The default sort combines a collection count with the opposite id direction.
 */
class UserDefaultCountSortCrudController extends UserSortCrudController
{
    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)
            ->setDefaultSort(['blogPosts' => 'DESC', 'id' => 'ASC']);
    }
}
