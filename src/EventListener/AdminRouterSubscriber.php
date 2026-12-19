<?php

namespace EasyCorp\Bundle\EasyAdminBundle\EventListener;

use EasyCorp\Bundle\EasyAdminBundle\Collection\ActionCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\CacheKey;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\DashboardControllerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Router\AdminRouteGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\ActionConfigDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\ActionDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\ActionGroupDto;
use EasyCorp\Bundle\EasyAdminBundle\Exception\BaseException;
use EasyCorp\Bundle\EasyAdminBundle\Exception\ForbiddenActionException;
use EasyCorp\Bundle\EasyAdminBundle\Factory\AdminContextFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\ControllerFactory;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminRouteGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Router\EntityIdReader;
use EasyCorp\Bundle\EasyAdminBundle\Security\Permission;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Controller\ControllerResolverInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Exception\InvalidParameterException;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\MissingMandatoryParametersException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\Matcher\RequestMatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\AccessMapInterface;

/**
 * This subscriber acts as a "proxy" of all backend requests. First, if the
 * request is related to EasyAdmin, it creates the AdminContext variable and
 * stores it in the Request as an attribute.
 *
 * Second, it uses Symfony events to serve all backend requests using a single
 * route. The trick is to change dynamically the controller to execute when
 * the request is related to a CRUD action or a normal Symfony route/action.
 *
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 * @author Maxime Steinhausser <maxime.steinhausser@gmail.com>
 * @author Yonel Ceruto <yonelceruto@gmail.com>
 */
readonly class AdminRouterSubscriber implements EventSubscriberInterface
{
    // the event dispatcher instantiates every listener of an event the first time that event
    // is dispatched, so the dependencies are resolved lazily to not build them on requests
    // that are not related to EasyAdmin
    private ContainerInterface $locator;

    public function __construct(
        ContainerInterface|AdminContextFactory $locator,
        ?ControllerFactory $controllerFactory = null,
        ?ControllerResolverInterface $controllerResolver = null,
        ?UrlGeneratorInterface $urlGenerator = null,
        ?RequestMatcherInterface $requestMatcher = null,
        ?CacheItemPoolInterface $cache = null,
        ?AdminRouteGeneratorInterface $adminRouteGenerator = null,
        ?AccessMapInterface $accessMap = null,
        ?AuthorizationCheckerInterface $authorizationChecker = null,
        ?AccessDecisionManagerInterface $accessDecisionManager = null,
        ?TokenStorageInterface $tokenStorage = null,
    ) {
        if ($locator instanceof ContainerInterface) {
            $this->locator = $locator;

            return;
        }

        @trigger_deprecation('easycorp/easyadmin-bundle', '5.10.0', 'Passing the services of "%s" as separate constructor arguments is deprecated and it will not be possible in EasyAdmin 6.0. Pass a service locator that contains them instead.', self::class);

        if (null === $controllerFactory || null === $controllerResolver || null === $urlGenerator || null === $requestMatcher || null === $cache || null === $adminRouteGenerator) {
            throw new \InvalidArgumentException(sprintf('When the first argument of "%s::__construct()" is not a service locator, the arguments 2 to 7 are required.', self::class));
        }

        $this->locator = new ServiceLocator(array_filter([
            AdminContextFactory::class => static fn (): AdminContextFactory => $locator,
            ControllerFactory::class => static fn (): ControllerFactory => $controllerFactory,
            ControllerResolverInterface::class => static fn (): ControllerResolverInterface => $controllerResolver,
            UrlGeneratorInterface::class => static fn (): UrlGeneratorInterface => $urlGenerator,
            RequestMatcherInterface::class => static fn (): RequestMatcherInterface => $requestMatcher,
            CacheItemPoolInterface::class => static fn (): CacheItemPoolInterface => $cache,
            AdminRouteGeneratorInterface::class => static fn (): AdminRouteGeneratorInterface => $adminRouteGenerator,
            AccessMapInterface::class => null === $accessMap ? null : static fn (): AccessMapInterface => $accessMap,
            AuthorizationCheckerInterface::class => null === $authorizationChecker ? null : static fn (): AuthorizationCheckerInterface => $authorizationChecker,
            AccessDecisionManagerInterface::class => null === $accessDecisionManager ? null : static fn (): AccessDecisionManagerInterface => $accessDecisionManager,
            TokenStorageInterface::class => null === $tokenStorage ? null : static fn (): TokenStorageInterface => $tokenStorage,
        ]));
    }

    public static function getSubscribedEvents(): array
    {
        return [
            RequestEvent::class => [
                ['onKernelRequest', 1],
            ],
            // the priority must be higher than 0 to run it before ParamConverterListener
            ControllerEvent::class => ['onKernelController', 128],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (false === $request->attributes->getBoolean(EA::ROUTE_CREATED_BY_EASYADMIN)) {
            return;
        }

        // edge-case: in some scenarios, admin routes are generated by the custom route loader
        // and their information is cached but then removed from the cache (e.g. when running
        // 'rm -fr var/cache/* && bin/console cache:clear'). If that's the case, regenerate the
        // admin routes to force saving them in the cache again.
        // see https://github.com/EasyCorp/EasyAdminBundle/issues/6680
        $adminRoutes = $this->get(CacheItemPoolInterface::class)->getItem(CacheKey::ROUTE_NAME_TO_ATTRIBUTES)->get();
        if (null === $adminRoutes) {
            $this->get(AdminRouteGeneratorInterface::class)->generateAll();
        }

        if (null !== $redirectResponse = $this->getRedirectionToAdminRoute($request)) {
            $event->setResponse($redirectResponse);

            return;
        }

        $dashboardControllerFqcn = $request->attributes->get(EA::DASHBOARD_CONTROLLER_FQCN);
        if (null === $dashboardControllerInstance = $this->getDashboardControllerInstance($dashboardControllerFqcn, $request)) {
            return;
        }

        // creating the context is expensive, so it's created once and stored in the request
        // if the current request already has an AdminContext object, do nothing
        if (null === $adminContext = $request->attributes->get(EA::CONTEXT_REQUEST_ATTRIBUTE)) {
            $crudControllerFqcn = $request->attributes->get(EA::CRUD_CONTROLLER_FQCN);
            $actionName = $request->attributes->get(EA::CRUD_ACTION);

            $crudControllerInstance = $this->get(ControllerFactory::class)->getCrudControllerInstance($crudControllerFqcn, $actionName, $request);

            try {
                $adminContext = $this->get(AdminContextFactory::class)->create($request, $dashboardControllerInstance, $crudControllerInstance, $actionName);
            } catch (BaseException $e) {
                // if context creation fails (e.g. entity not found), create a context
                // without the entity so the ExceptionListener can still render the
                // EasyAdmin error page with the proper layout. To prevent the entity from
                // being loaded again, the entity ID must be removed from everywhere it can be
                // read from: the canonical 'entityId' attribute, its 'id' alias, and the matched
                // '_route_params' (used for mapped route placeholders). Only the values that
                // originally existed are restored afterwards, so the exception message stays accurate
                // and no attribute that wasn't present before is introduced.
                $hadEntityIdAttribute = $request->attributes->has(EA::ENTITY_ID);
                $hadIdAttribute = $request->attributes->has('id');
                $hadRouteParams = $request->attributes->has('_route_params');
                $entityIdAttribute = $request->attributes->get(EA::ENTITY_ID);
                $idAttribute = $request->attributes->get('id');
                $routeParams = $request->attributes->get('_route_params', []);

                $request->attributes->remove(EA::ENTITY_ID);
                $request->attributes->remove('id');
                $request->query->remove(EA::ENTITY_ID);
                if ($hadRouteParams) {
                    $cleanedRouteParams = $routeParams;
                    unset($cleanedRouteParams[EA::ENTITY_ID], $cleanedRouteParams['id']);
                    $request->attributes->set('_route_params', $cleanedRouteParams);
                }

                try {
                    $adminContext = $this->get(AdminContextFactory::class)->create($request, $dashboardControllerInstance, $crudControllerInstance, $actionName);
                    $request->attributes->set(EA::CONTEXT_REQUEST_ATTRIBUTE, $adminContext);
                } catch (\Throwable) {
                    // creating the fallback context runs user-defined code (e.g. configureActions())
                    // against a context without an entity, so it may fail too; ignore that second
                    // error because the original exception is more useful (the error page will
                    // simply be rendered without the EasyAdmin layout)
                } finally {
                    // restore the original request data so the exception message is accurate
                    if ($hadEntityIdAttribute) {
                        $request->attributes->set(EA::ENTITY_ID, $entityIdAttribute);
                    }
                    if ($hadIdAttribute) {
                        $request->attributes->set('id', $idAttribute);
                    }
                    if ($hadRouteParams) {
                        $request->attributes->set('_route_params', $routeParams);
                    }
                }

                throw $e;
            }
        }

        $request->attributes->set(EA::CONTEXT_REQUEST_ATTRIBUTE, $adminContext);

        $this->assertCustomCrudActionIsGranted($adminContext, $request);
    }

    /**
     * In EasyAdmin all backend requests are served via the same route (that allows to
     * detect under which dashboard you want to process the request). This method handles
     * the requests related to "CRUD controller actions" and "custom Symfony actions".
     * The trick used is to change dynamically the controller executed by Symfony.
     */
    public function onKernelController(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        if (null === $request->attributes->get(EA::CONTEXT_REQUEST_ATTRIBUTE)) {
            return;
        }

        // if the request is related to a custom action, change the controller to be executed
        if (null !== $request->query->get(EA::ROUTE_NAME)) {
            $targetRouteParameters = $this->getTargetRouteParameters($request);
            $symfonyControllerAsString = $targetRouteParameters['_controller'] ?? null;
            $targetRouteAttributes = array_diff_key($targetRouteParameters, ['_route' => true, '_controller' => true]);
            $symfonyControllerCallable = $this->getSymfonyControllerInstance($symfonyControllerAsString, $targetRouteAttributes);
            if (false !== $symfonyControllerCallable) {
                // this makes Symfony believe that another controller is being executed
                // (e.g. this is needed for the autowiring of controller action arguments)
                // VERY IMPORTANT: here the Symfony controller must be passed as a string ('App\Controller\Foo::index')
                // Otherwise, the param converter of the controller method doesn't work
                $event->getRequest()->attributes->set('_controller', $symfonyControllerAsString);
                // route params must be added as route attribute; otherwise, param converters don't work.
                // They are the ones matched by the router, like on a direct request, because neither the
                // 'routeParams' of the query string nor the placeholders of the current admin URL can
                // decide the arguments of the target controller
                $this->removeAdminRouteAttributes($event->getRequest(), true);
                $event->getRequest()->attributes->add($targetRouteAttributes);

                // this actually makes Symfony to execute the other controller
                $event->setController($symfonyControllerCallable);
            }
        }
    }

    private function getDashboardControllerInstance(string $dashboardControllerFqcn, Request $request): ?DashboardControllerInterface
    {
        return $this->get(ControllerFactory::class)->getDashboardControllerInstance($dashboardControllerFqcn, $request);
    }

    /**
     * EasyAdmin always links admin routes through their own URLs (see AdminUrlGenerator::generateUrl()).
     * Forwarding one of them through '?routeName=' would run its controller with the admin context of
     * the current URL, so its action and entity permissions would be checked against the configuration
     * of the wrong CRUD controller (or of no CRUD controller at all). Redirect to the real URL instead,
     * which builds the right admin context; the 307 status code keeps the HTTP method and the body.
     *
     * The target is recognized by the route it resolves to, not by the given name, because that name
     * can be an alias of an admin route.
     */
    private function getRedirectionToAdminRoute(Request $request): ?RedirectResponse
    {
        if (null === $request->query->get(EA::ROUTE_NAME)) {
            return null;
        }

        try {
            $targetRoute = $this->resolveTargetRoute($request);
        } catch (HttpException) {
            // the same error is thrown later when forwarding the request, once the
            // admin context exists, so the error page uses the EasyAdmin layout
            return null;
        }

        if (true !== ($targetRoute['parameters'][EA::ROUTE_CREATED_BY_EASYADMIN] ?? false)) {
            return null;
        }

        return new RedirectResponse($targetRoute['url'], Response::HTTP_TEMPORARY_REDIRECT);
    }

    /**
     * @return array<string, mixed>
     */
    private function getTargetRouteParameters(Request $request): array
    {
        $targetRoute = $this->resolveTargetRoute($request);
        $this->assertTargetRouteAccessIsGranted($targetRoute['request']);

        return $targetRoute['parameters'];
    }

    /**
     * @return array{url: string, request: Request, parameters: array<string, mixed>}
     */
    private function resolveTargetRoute(Request $request): array
    {
        $routeName = $request->query->get(EA::ROUTE_NAME);
        $routeParams = $request->query->all(EA::ROUTE_PARAMS);
        $url = $this->generateTargetRouteUrl($routeName, $routeParams);

        $newRequest = $request->duplicate();
        $newRequest->attributes->remove('_controller');
        $newRequest->attributes->set('_route', $routeName);
        // the target route is matched and checked like on a direct request, so the
        // attributes of the current admin URL can't make an access_control rule match
        $this->removeAdminRouteAttributes($newRequest, false);

        // If the application is running behind a proxy under a permanent
        // subpath prefix (AKA sub-folder, sub-url or sub-path) using the HTTP
        // header x-forwarded-prefix, the URL is generated with
        // that prefix. We need to remove it before we can match it.
        $pathToMatch = $url;
        $basePath = $request->getBasePath();
        if ('' !== $request->getBasePath() && str_starts_with($pathToMatch, $basePath)) {
            $pathToMatch = mb_substr($pathToMatch, mb_strlen($basePath));
        }

        $newRequest->server->set('REQUEST_URI', $pathToMatch);

        try {
            $parameters = $this->get(RequestMatcherInterface::class)->matchRequest($newRequest);
        } catch (MethodNotAllowedException $e) {
            throw new MethodNotAllowedHttpException($e->getAllowedMethods(), sprintf('The route "%s" does not allow the "%s" method (allowed methods: %s).', $routeName, $newRequest->getMethod(), implode(', ', $e->getAllowedMethods())), $e);
        } catch (ResourceNotFoundException $e) {
            throw new NotFoundHttpException(sprintf('The route "%s" does not match the current request (check its host, scheme and condition).', $routeName), $e);
        }

        // access_control rules can match on the attributes that RouterListener adds to the
        // request ('attributes' and 'route' options), so the target request needs the same
        // ones; '_route' becomes the matched name, not the given one, which can be an alias.
        // The target controller gets them too: with mapped route parameters ('{id:post}'),
        // its argument resolvers look for the mapped attribute ('post'), not the parameter
        $attributes = self::applyRouteMapping($parameters);
        $newRequest->attributes->add($attributes);
        $newRequest->attributes->set('_route_params', array_diff_key($parameters, ['_route' => true, '_controller' => true, '_route_mapping' => true]));

        return ['url' => $url, 'request' => $newRequest, 'parameters' => $attributes];
    }

    /**
     * Turns the parameters matched for a route with mapped parameters ('{id:post}',
     * '{slug:post.slug}') into the request attributes, as RouterListener does on a
     * direct request.
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>
     */
    private static function applyRouteMapping(array $parameters): array
    {
        $mapping = $parameters['_route_mapping'] ?? null;
        if (!\is_array($mapping) || [] === $mapping) {
            return $parameters;
        }

        unset($parameters['_route_mapping']);
        $mappedAttributes = [];
        $attributes = [];

        foreach ($parameters as $parameter => $value) {
            if (!isset($mapping[$parameter])) {
                $attribute = $parameter;
            } elseif (\is_array($mapping[$parameter])) {
                [$attribute, $parameter] = $mapping[$parameter];
                $mappedAttributes[$attribute] = '';
            } else {
                $attribute = $mapping[$parameter];
            }

            if (!isset($mappedAttributes[$attribute])) {
                $attributes[$attribute] = $value;
                $mappedAttributes[$attribute] = $parameter;
            } elseif ('' !== $mappedAttributes[$attribute]) {
                $attributes[$attribute] = [
                    $mappedAttributes[$attribute] => $attributes[$attribute],
                    $parameter => $value,
                ];
                $mappedAttributes[$attribute] = '';
            } else {
                $attributes[$attribute][$parameter] = $value;
            }
        }

        $attributes['_route_mapping'] = $mapping;

        return $attributes;
    }

    /**
     * Removes the attributes that the router added to the request for the current admin URL
     * (the placeholders and defaults of its route). They are not part of the target route of
     * a '?routeName=' forward, so they can't decide the arguments of its controller nor the
     * access_control rule that protects it.
     *
     * @param bool $keepInternalAttributes keep the attributes that Symfony and EasyAdmin still need for the current request
     */
    private function removeAdminRouteAttributes(Request $request, bool $keepInternalAttributes): void
    {
        $internalAttributes = [EA::ROUTE_CREATED_BY_EASYADMIN, EA::DASHBOARD_CONTROLLER_FQCN, EA::CRUD_CONTROLLER_FQCN, EA::CRUD_ACTION];
        /** @var array<string, string|array{string, string}> $routeMapping */
        $routeMapping = $request->attributes->get('_route_mapping', []);

        foreach (array_keys($request->attributes->get('_route_params', [])) as $parameterName) {
            // a mapped placeholder (e.g. '{entityId:order.id}') is stored under the name it's mapped to
            $attributeName = $routeMapping[$parameterName] ?? $parameterName;
            $attributeName = \is_array($attributeName) ? $attributeName[0] : $attributeName;
            if ($keepInternalAttributes && (str_starts_with($attributeName, '_') || \in_array($attributeName, $internalAttributes, true))) {
                continue;
            }

            $request->attributes->remove($attributeName);
        }

        // the mapping belongs to the admin route too; the target route adds its own (if any)
        $request->attributes->remove('_route_mapping');
    }

    /**
     * @param array<string, mixed> $routeParams
     */
    private function generateTargetRouteUrl(string $routeName, array $routeParams): string
    {
        try {
            return $this->get(UrlGeneratorInterface::class)->generate($routeName, $routeParams, UrlGeneratorInterface::ABSOLUTE_PATH);
        } catch (RouteNotFoundException $e) {
            // 'routeName' and 'routeParams' come from the query string, so a
            // typo (or a bot probing legacy ?routeName= URLs) is a client
            // error: return a 404 instead of an uncaught 500 (#7827)
            throw new NotFoundHttpException(sprintf('The route "%s" does not exist.', $routeName), $e);
        } catch (MissingMandatoryParametersException $e) {
            throw new NotFoundHttpException(sprintf('The route "%s" cannot be generated because some mandatory parameters are missing.', $routeName), $e);
        } catch (InvalidParameterException $e) {
            throw new NotFoundHttpException(sprintf('The parameters provided for the route "%s" are not valid.', $routeName), $e);
        }
    }

    /**
     * The controller of a custom action (?routeName=...) is swapped in on the
     * 'kernel.controller' event, which runs *after* Symfony's security firewall has
     * already evaluated 'access_control' against the original admin URL. Without this
     * check, any path-based access_control rule protecting the *target* route would be
     * silently skipped, allowing it to be reached through EasyAdmin. So we re-evaluate
     * that rule here against the target request.
     *
     * The rule is decided like Symfony's AccessListener does: all its attributes (roles and
     * the allow_if expression) in a single call to the access decision manager, with the
     * target request as the subject. Deciding them one by one would grant access when any
     * of them is granted, which only matches the default 'affirmative' strategy.
     */
    private function assertTargetRouteAccessIsGranted(Request $request): void
    {
        if (!$this->locator->has(AccessMapInterface::class)) {
            return;
        }

        [$attributes] = $this->get(AccessMapInterface::class)->getPatterns($request);

        if (null === $attributes || [] === $attributes || [AuthenticatedVoter::PUBLIC_ACCESS] === $attributes) {
            return;
        }

        if ($this->isAccessControlRuleGranted($attributes, $request)) {
            return;
        }

        throw new AccessDeniedException(sprintf('Access to the "%s" route is denied by an access control rule; it cannot be reached through an EasyAdmin custom action.', $request->attributes->get('_route')));
    }

    /**
     * @param array<mixed> $attributes
     */
    private function isAccessControlRuleGranted(array $attributes, Request $request): bool
    {
        if ($this->locator->has(AccessDecisionManagerInterface::class) && $this->locator->has(TokenStorageInterface::class)) {
            $token = $this->get(TokenStorageInterface::class)->getToken() ?? new NullToken();

            // the flag that allows several attributes is not part of AccessDecisionManagerInterface
            // and it moved from the 4th to the 5th argument when Symfony 7.3 added AccessDecision;
            // these are the calls made by the AccessListener of each Symfony version
            if (class_exists(AccessDecision::class)) {
                // @phpstan-ignore arguments.count
                return $this->get(AccessDecisionManagerInterface::class)->decide($token, $attributes, $request, new AccessDecision(), true);
            }

            // @phpstan-ignore argument.type
            return $this->get(AccessDecisionManagerInterface::class)->decide($token, $attributes, $request, true);
        }

        // without the decision manager the strategy is unknown, so a rule with several
        // attributes can't be decided like Symfony does and access is denied
        if (1 !== \count($attributes) || !$this->locator->has(AuthorizationCheckerInterface::class)) {
            return false;
        }

        return $this->get(AuthorizationCheckerInterface::class)->isGranted(reset($attributes), $request);
    }

    /**
     * Action permissions and disabled actions are keyed by action name, but the request
     * only carries the controller method and the route name. A custom CRUD action method
     * can be reached by several actions (on different pages, or with different names), so
     * the request is allowed when at least one of them could be rendered for this user.
     * Built-in actions are excluded because their controller methods check this themselves.
     */
    private function assertCustomCrudActionIsGranted(AdminContext $adminContext, Request $request): void
    {
        $crudDto = $adminContext->getCrud();
        $crudActionName = $crudDto?->getCurrentAction();
        if (!$this->locator->has(AuthorizationCheckerInterface::class) || null === $crudActionName || \in_array($crudActionName, AdminRouteGenerator::BUILT_IN_ACTION_NAMES, true)) {
            return;
        }

        $linkedActions = $this->findActionsLinkedToCrudAction($crudDto->getActionsConfig(), $crudActionName, $request);
        if ([] === $linkedActions) {
            // removing an action only hides it, so its permission and its disabled state still apply to
            // the method it was linked to (unless an action that is not removed is linked to that method)
            $linkedActions = $this->findActionsLinkedToCrudAction($crudDto->getActionsConfig(), $crudActionName, $request, true);
        }

        if ([] === $linkedActions) {
            return;
        }

        // denied entities have no instance in the context, so their actions would be voted with null
        // (the subject of new entities); they are never rendered either
        $isEntityDenied = null !== EntityIdReader::fromRequest($request) && !$adminContext->getEntity()->isAccessible();

        foreach ($linkedActions as [$actionDto, $isEntityAction]) {
            if ($isEntityAction && $isEntityDenied) {
                continue;
            }

            // use the same subject as when rendering the action (see ActionFactory)
            $entityDto = $isEntityAction ? $adminContext->getEntity() : null;
            if ($this->get(AuthorizationCheckerInterface::class)->isGranted(Permission::EA_EXECUTE_ACTION, ['crud' => $crudDto, 'action' => $actionDto, 'entity' => $entityDto])) {
                return;
            }
        }

        throw new ForbiddenActionException($adminContext);
    }

    /**
     * The actions inside a group are typed by the group they belong to, not by themselves.
     *
     * @return list<array{ActionDto, bool}>
     */
    private function findActionsLinkedToCrudAction(ActionConfigDto $actionConfigDto, string $crudActionName, Request $request, bool $includeRemovedActions = false): array
    {
        $actionsPerPage = $actionConfigDto->getActions();
        $actionItems = $actionsPerPage instanceof ActionCollection ? $actionsPerPage->all() : array_merge(...array_values(array_map(array_values(...), $actionsPerPage)));
        if ($includeRemovedActions) {
            $actionItems = [...array_values($actionItems), ...$actionConfigDto->getRemovedActions()];
        }

        $linkedActions = [];
        foreach ($actionItems as $actionItem) {
            $actionDtos = $actionItem instanceof ActionGroupDto ? array_filter([$actionItem->getMainAction(), ...$actionItem->getActions(), ...($includeRemovedActions ? $actionItem->getRemovedActions() : [])]) : [$actionItem];
            foreach ($actionDtos as $actionDto) {
                if ($crudActionName === $actionDto->getCrudActionName() || (null !== $actionDto->getRouteName() && $this->isRouteOfCrudAction($actionDto->getRouteName(), $crudActionName, $request))) {
                    $linkedActions[] = [$actionDto, $actionItem->isEntityAction()];
                }
            }
        }

        return $linkedActions;
    }

    /**
     * The method of a custom action has several admin routes: one per dashboard and per #[AdminRoute]
     * attribute and, when the CRUD controller inherits the method, also the ones of its parent
     * controllers. An action can use any of them in linkToRoute(), so its route is checked against
     * all of them instead of only against the route of the current request.
     */
    private function isRouteOfCrudAction(string $routeName, string $crudActionName, Request $request): bool
    {
        $crudControllerFqcn = $request->attributes->get(EA::CRUD_CONTROLLER_FQCN);
        $adminRoutes = $this->get(CacheItemPoolInterface::class)->getItem(CacheKey::ROUTE_NAME_TO_ATTRIBUTES)->get() ?? [];
        $isRouteOfCrudAction = static fn (array $attributes): bool => $crudActionName === ($attributes[EA::CRUD_ACTION] ?? null)
            && null !== ($attributes[EA::CRUD_CONTROLLER_FQCN] ?? null)
            && is_a($crudControllerFqcn, $attributes[EA::CRUD_CONTROLLER_FQCN], true);

        if (isset($adminRoutes[$routeName])) {
            return $isRouteOfCrudAction($adminRoutes[$routeName]);
        }

        // route aliases aren't in the admin routes cache, so they are compared by the URL they generate
        $routeParams = $request->attributes->get('_route_params', []);
        $urlGenerator = $this->get(UrlGeneratorInterface::class);

        try {
            $routeUrl = $urlGenerator->generate($routeName, $routeParams);
        } catch (RouteNotFoundException|MissingMandatoryParametersException|InvalidParameterException) {
            return false;
        }

        // without 'strict_requirements', invalid values (e.g. '.' in a placeholder) generate an empty URL,
        // which would be equal to the empty URL of any other route
        if ('' === $routeUrl) {
            return false;
        }

        foreach ($adminRoutes as $adminRouteName => $attributes) {
            if (!$isRouteOfCrudAction($attributes)) {
                continue;
            }

            try {
                if ($routeUrl === $urlGenerator->generate($adminRouteName, $routeParams)) {
                    return true;
                }
            } catch (MissingMandatoryParametersException|InvalidParameterException) {
                // this route of the method needs other parameters, so it can't be the action route
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $routeParams
     */
    private function getSymfonyControllerInstance(string $controllerFqcn, array $routeParams): callable|false
    {
        $newRequest = new Request([], [], ['_controller' => $controllerFqcn, '_route_params' => $routeParams], [], [], []);

        return $this->get(ControllerResolverInterface::class)->getController($newRequest);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function get(string $id): object
    {
        return $this->locator->get($id);
    }
}
