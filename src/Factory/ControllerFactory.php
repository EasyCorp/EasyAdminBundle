<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Factory;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\CrudControllerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\DashboardControllerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ControllerResolverInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @author Lukas Lücke <lukas@luecke.me>
 */
final readonly class ControllerFactory
{
    public function __construct(
        private ControllerResolverInterface $controllerResolver,
    ) {
    }

    public function getDashboardControllerInstance(string $controllerFqcn, Request $request): ?DashboardControllerInterface
    {
        return $this->getDashboardController($controllerFqcn, $request);
    }

    /**
     * @return CrudControllerInterface<object>|null
     */
    public function getCrudControllerInstance(?string $crudControllerFqcn, ?string $crudAction, Request $request): ?CrudControllerInterface
    {
        if (null === $crudControllerFqcn) {
            return null;
        }

        return $this->getCrudController($crudControllerFqcn, $crudAction, $request);
    }

    private function getDashboardController(?string $dashboardControllerFqcn, Request $request): ?DashboardControllerInterface
    {
        return $this->getController(DashboardControllerInterface::class, $dashboardControllerFqcn, Action::INDEX, $request);
    }

    /**
     * @return CrudControllerInterface<object>|null
     */
    private function getCrudController(?string $crudControllerFqcn, ?string $crudAction, Request $request): ?CrudControllerInterface
    {
        if (isset($request->attributes->get('_route_params')[EA::ENTITY_ID]) && !$request->attributes->has(EA::ENTITY_ID)) {
            $request->attributes->set(EA::ENTITY_ID, $request->attributes->get('_route_params')[EA::ENTITY_ID]);
        }

        return $this->getController(CrudControllerInterface::class, $crudControllerFqcn, $crudAction, $request);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $controllerInterface
     *
     * @return T|null
     */
    private function getController(string $controllerInterface, ?string $controllerFqcn, ?string $controllerAction, Request $request): ?object
    {
        if (null === $controllerFqcn || null === $controllerAction) {
            return null;
        }

        // needed to fix the double encoding of URLs that might happen (https://github.com/EasyCorp/EasyAdminBundle/pull/6902)
        $controllerFqcn = str_replace('%5C', '\\', $controllerFqcn);

        // the FQCN can come from the request (e.g. the autocomplete context) and the controller resolver
        // instantiates any given class or fetches any public service, so check the type before resolving it
        if (!class_exists($controllerFqcn)) {
            throw new NotFoundHttpException(sprintf('Unable to find the controller "%s::%s".', $controllerFqcn, $controllerAction));
        }

        if (!is_subclass_of($controllerFqcn, $controllerInterface)) {
            return null;
        }

        $newRequest = $request->duplicate(null, null, ['_controller' => [$controllerFqcn, $controllerAction]]);
        try {
            $controllerCallable = $this->controllerResolver->getController($newRequest);
        } catch (\InvalidArgumentException) {
            $controllerCallable = false;
        }

        if (false === $controllerCallable) {
            throw new NotFoundHttpException(sprintf('Unable to find the controller "%s::%s".', $controllerFqcn, $controllerAction));
        }

        if (!\is_array($controllerCallable)) {
            return null;
        }

        $controllerInstance = $controllerCallable[0];
        if (!\is_object($controllerInstance)) {
            return null;
        }

        return is_subclass_of($controllerInstance, $controllerInterface) ? $controllerInstance : null;
    }
}
