<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller;

/**
 * Used by CustomActionAccessTest. It inherits the actions and the custom action
 * methods of its parent, so the routes used in linkToRoute() are the ones of the
 * parent, while the methods also get their own routes in this controller.
 */
class InheritedCustomActionAccessCrudController extends CustomActionAccessCrudController
{
}
