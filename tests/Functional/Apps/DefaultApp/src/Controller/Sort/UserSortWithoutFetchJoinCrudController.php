<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Sort;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;

/**
 * The paginator limits the rows of the query, so joining a collection would
 * leave less than 3 users in each page.
 */
class UserSortWithoutFetchJoinCrudController extends UserSortCrudController
{
    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)
            ->setPaginatorPageSize(3)
            ->setPaginatorFetchJoinCollection(false);
    }
}
