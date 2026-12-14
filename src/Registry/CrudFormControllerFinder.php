<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Registry;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\CacheKey;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Context\AdminContextInterface;
use Psr\Cache\CacheItemPoolInterface;

/**
 * Finds the CRUD controller that builds the embedded CRUD form of an entity when
 * the field doesn't define it (e.g. AssociationField::renderAsEmbeddedForm() and
 * CollectionField::useEntryCrudForm() called without arguments).
 *
 * @internal
 */
final class CrudFormControllerFinder
{
    public function __construct(
        private readonly CacheItemPoolInterface $cache,
    ) {
    }

    /**
     * @param class-string $entityFqcn
     *
     * @return class-string|null
     */
    public function findByEntity(string $entityFqcn, AdminContextInterface $context): ?string
    {
        $adminControllers = $context->getAdminControllers();
        $dashboardRoutes = $this->cache->getItem(CacheKey::ROUTE_ATTRIBUTES_TO_NAME)->get()[$context->getDashboardControllerFqcn()] ?? [];

        // having a route in the dashboard isn't enough to build a form: #[AdminRoute] can share a single
        // custom action of a CRUD controller with a dashboard where its pages are not available. When
        // several CRUD controllers manage the entity, pick one in this order:
        //   1. the one with more form pages (edit, new) in the dashboard
        //   2. the one with an index page in the dashboard
        //   3. the last one registered
        $bestCrudControllerFqcn = null;
        $bestPages = [0, 0];
        foreach ($adminControllers->getAllCrudControllers() as $crudControllerFqcn) {
            if ($entityFqcn !== $adminControllers->findEntityByCrudController($crudControllerFqcn)) {
                continue;
            }

            $routes = $dashboardRoutes[$crudControllerFqcn] ?? [];
            $pages = [
                (int) isset($routes[Action::EDIT]) + (int) isset($routes[Action::NEW]),
                (int) isset($routes[Action::INDEX]),
            ];

            if ([0, 0] !== $pages && $pages >= $bestPages) {
                $bestCrudControllerFqcn = $crudControllerFqcn;
                $bestPages = $pages;
            }
        }

        // none of them has those pages in the dashboard
        return $bestCrudControllerFqcn ?? $adminControllers->findCrudControllerByEntity($entityFqcn);
    }
}
