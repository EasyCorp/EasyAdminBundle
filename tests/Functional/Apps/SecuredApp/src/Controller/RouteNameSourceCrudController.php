<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin routes whose placeholders are named like the arguments of the routes of
 * RouteNameTargetController and like the 'public_area' attribute of an access_control
 * rule of SecuredApp. They are used to check that EasyAdmin's '?routeName=' dispatch
 * doesn't pass the placeholders of the current admin URL on to the target route.
 *
 * @extends AbstractCrudController<Category>
 */
class RouteNameSourceCrudController extends AbstractCrudController
{
    public const CONTENT = 'ROUTE_NAME_SOURCE';

    public static function getEntityFqcn(): string
    {
        return Category::class;
    }

    #[AdminRoute('/argument/{audience}')]
    public function argument(): Response
    {
        return new Response(self::CONTENT);
    }

    #[AdminRoute('/mapped-argument/{name:audience}')]
    public function mappedArgument(): Response
    {
        return new Response(self::CONTENT);
    }

    #[AdminRoute('/public-area/{public_area}')]
    public function publicArea(): Response
    {
        return new Response(self::CONTENT);
    }
}
