<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Factory;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\TextDirection;
use EasyCorp\Bundle\EasyAdminBundle\Config\UserMenu;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\CrudContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\DashboardContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\I18nContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\RequestContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\CrudControllerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\DashboardControllerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Factory\MenuFactoryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Registry\AdminControllerRegistryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Router\AdminRouteGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Translation\EntityTranslationIdGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\ActionConfigDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\AssetsDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\CrudDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\DashboardDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterConfigDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\I18nDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\MainMenuDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\UserMenuDto;
use EasyCorp\Bundle\EasyAdminBundle\Registry\TemplateRegistry;
use EasyCorp\Bundle\EasyAdminBundle\Router\EntityIdReader;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use function Symfony\Component\String\u;
use function Symfony\Component\Translation\t;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final readonly class AdminContextFactory
{
    public function __construct(
        private ?TokenStorageInterface $tokenStorage,
        private MenuFactoryInterface $menuFactory,
        private AdminControllerRegistryInterface $adminControllers,
        private EntityFactory $entityFactory,
        private AdminRouteGeneratorInterface $adminRouteGenerator,
        private ActionFactory $actionFactory,
        private ?EntityTranslationIdGeneratorInterface $entityTranslationIdGenerator,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param CrudControllerInterface<object>|null $crudController
     */
    public function create(Request $request, DashboardControllerInterface $dashboardController, ?CrudControllerInterface $crudController, ?string $actionName = null): AdminContext
    {
        $crudAction = $actionName ?? $request->query->get(EA::CRUD_ACTION);
        $validPageNames = [Crud::PAGE_INDEX, Crud::PAGE_DETAIL, Crud::PAGE_EDIT, Crud::PAGE_NEW];
        $pageName = \in_array($crudAction, $validPageNames, true) ? $crudAction : null;

        $dashboardDto = $this->getDashboardDto($dashboardController);
        $defaultCrudDto = $dashboardController->configureCrud()->getAsDto();
        $dashboardDto->setComponentDefaults($defaultCrudDto->getComponentDefaults());
        $assetDto = $this->getAssetDto($dashboardController, $crudController, $pageName);
        $filters = $this->getFilters($dashboardController, $crudController);

        // build a first version of CrudDto without actions so we can create AdminContext, which is
        // needed for action extensions; later, we'll update the CrudDto object with the full action config
        $crudDto = $this->getCrudDto($this->adminControllers, $dashboardController, $crudController, new ActionConfigDto(), $filters, $crudAction, $pageName);
        $entityDto = $this->getEntityDto($request, $crudDto);
        $searchDto = $this->getSearchDto($request, $crudDto);
        $i18nDto = $this->getI18nDto($request, $dashboardDto, $crudDto, $entityDto);
        $templateRegistry = $this->getTemplateRegistry($defaultCrudDto, $crudDto);
        $user = $this->getUser($this->tokenStorage);

        // build sub-contexts
        $requestContext = new RequestContext($request, $user);
        $crudContext = new CrudContext($crudDto, $entityDto, $searchDto, $this->adminControllers);
        $dashboardContext = new DashboardContext($dashboardDto, $dashboardController::class, $assetDto);
        $i18nContext = new I18nContext($i18nDto, $templateRegistry);

        // set lazy menu builders to avoid circular dependencies
        // (MenuFactory needs AdminContext, but we're still creating it)
        $dashboardContext->setMainMenuBuilder(function () use ($dashboardController): MainMenuDto {
            $configuredMenuItems = $dashboardController->configureMenuItems();
            $mainMenuItems = \is_array($configuredMenuItems) ? $configuredMenuItems : iterator_to_array($configuredMenuItems, false);

            return $this->menuFactory->createMainMenu($mainMenuItems);
        });

        $dashboardContext->setUserMenuBuilder(function () use ($dashboardController, $user): UserMenuDto {
            if (null === $user) {
                return UserMenu::new()->getAsDto();
            }

            return $this->menuFactory->createUserMenu($dashboardController->configureUserMenu($user));
        });

        $adminContext = new AdminContext($requestContext, $crudContext, $dashboardContext, $i18nContext);

        // build actions with extensions and update the CrudDto
        // (ActionFactory needs the full AdminContext to apply extensions)
        $actionConfigDto = $this->actionFactory->buildActionsConfig($dashboardController, $crudController, $adminContext, $pageName);
        $crudDto?->setActionsConfig($actionConfigDto);

        return $adminContext;
    }

    private function getDashboardDto(DashboardControllerInterface $dashboardControllerInstance): DashboardDto
    {
        $dashboardRoutes = $this->adminRouteGenerator->getDashboardRoutes();
        $dashboardFqcn = $dashboardControllerInstance::class;
        $dashboardRouteName = $dashboardRoutes[$dashboardFqcn] ?? null;

        if (null === $dashboardRouteName) {
            throw new \RuntimeException(sprintf('The name of the route associated to "%s" cannot be determined. Clear the application cache to run the EasyAdmin custom route loader, which generates the needed data to find this route.', $dashboardControllerInstance::class));
        }

        $dashboardDto = $dashboardControllerInstance->configureDashboard()->getAsDto();
        $dashboardDto->setRouteName($dashboardRouteName);

        return $dashboardDto;
    }

    /**
     * @param CrudControllerInterface<object>|null $crudController
     */
    private function getAssetDto(DashboardControllerInterface $dashboardController, ?CrudControllerInterface $crudController, ?string $pageName): AssetsDto
    {
        $defaultAssets = $dashboardController->configureAssets();

        if (null === $crudController) {
            return $defaultAssets->getAsDto();
        }

        return $crudController->configureAssets($defaultAssets)->getAsDto()->loadedOn($pageName);
    }

    /**
     * @param CrudControllerInterface<object>|null $crudController
     */
    private function getCrudDto(AdminControllerRegistryInterface $adminControllers, DashboardControllerInterface $dashboardController, ?CrudControllerInterface $crudController, ActionConfigDto $actionConfigDto, FilterConfigDto $filters, ?string $crudAction, ?string $pageName): ?CrudDto
    {
        if (null === $crudController) {
            return null;
        }

        $defaultCrud = $dashboardController->configureCrud();
        $crudDto = $crudController->configureCrud($defaultCrud)->getAsDto();

        $entityFqcn = $adminControllers->findEntityByCrudController($crudController::class);

        $crudDto->setControllerFqcn($crudController::class);
        $crudDto->setActionsConfig($actionConfigDto);
        $crudDto->setFiltersConfig($filters);
        $crudDto->setCurrentAction($crudAction);
        $crudDto->setEntityFqcn($entityFqcn);
        $crudDto->setPageName($pageName);

        return $crudDto;
    }

    /**
     * @param CrudControllerInterface<object>|null $crudController
     */
    private function getFilters(DashboardControllerInterface $dashboardController, ?CrudControllerInterface $crudController): FilterConfigDto
    {
        if (null === $crudController) {
            return new FilterConfigDto();
        }

        $defaultFilterConfig = $dashboardController->configureFilters();

        return $crudController->configureFilters($defaultFilterConfig)->getAsDto();
    }

    private function getTemplateRegistry(CrudDto $defaultCrudDto, ?CrudDto $crudDto): TemplateRegistry
    {
        $templateRegistry = TemplateRegistry::new();

        $templateRegistry->setTemplates($defaultCrudDto->getOverriddenTemplates());

        if (null !== $crudDto) {
            $templateRegistry->setTemplates($crudDto->getOverriddenTemplates());
        }

        return $templateRegistry;
    }

    private function getI18nDto(Request $request, DashboardDto $dashboardDto, ?CrudDto $crudDto, ?EntityDto $entityDto): I18nDto
    {
        $locale = $request->getLocale();

        $configuredTextDirection = $dashboardDto->getTextDirection();
        // compare the whole language code because some of them have three letters (e.g. 'ckb' in 'ckb_IQ')
        $languageCode = strtolower(preg_split('/[_-]/', $locale, 2)[0]);
        $defaultTextDirection = \in_array($languageCode, ['ar', 'ckb', 'fa', 'he'], true) ? TextDirection::RTL : TextDirection::LTR;
        $textDirection = $configuredTextDirection ?? $defaultTextDirection;

        $translationDomain = $dashboardDto->getTranslationDomain();

        $translationParameters = [];
        $plainTextTranslationParameters = null;
        if (null !== $crudDto) {
            // the entity ID comes from the loaded entity instead of the request because the
            // database can find an entity with an ID that is not the canonical one (e.g. '1<b>')
            $entityId = null === $entityDto?->getInstance() ? null : $entityDto->getPrimaryKeyValueAsString();
            $entityValueParameters = [
                '%entity_as_string%' => null === $entityDto ? '' : (string) $entityDto,
                '%entity_id%' => $entityId,
                '%entity_short_id%' => null === $entityId ? null : u($entityId)->truncate(7)->toString(),
            ];

            $translationParameters['%entity_name%'] = basename(str_replace('\\', '/', $crudDto->getEntityFqcn()));
            // page titles and labels are rendered as HTML, so the values that come from the entity
            // must be escaped (even if the developer escaped them inside a title closure, because the
            // entity data can contain the placeholders themselves)
            foreach ($entityValueParameters as $name => $value) {
                $translationParameters[$name] = null === $value ? null : htmlspecialchars($value, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
            }

            $entityInstance = $entityDto?->getInstance();
            $pageName = $crudDto->getCurrentPage();

            $singularLabel = $crudDto->getEntityLabelInSingular($entityInstance, $pageName)
                ?? ($dashboardDto->isUseEntityTranslations() && null !== $this->entityTranslationIdGenerator
                    ? $this->entityTranslationIdGenerator->generateForEntity($crudDto->getEntityFqcn(), true)
                    : $translationParameters['%entity_name%']
                );
            if (!$singularLabel instanceof TranslatableInterface) {
                $singularLabel = t($singularLabel, $translationParameters, $translationDomain);
            }

            $pluralLabel = $crudDto->getEntityLabelInPlural($entityInstance, $pageName)
                ?? ($dashboardDto->isUseEntityTranslations() && null !== $this->entityTranslationIdGenerator
                    ? $this->entityTranslationIdGenerator->generateForEntity($crudDto->getEntityFqcn(), false)
                    : $translationParameters['%entity_name%']
                );
            if (!$pluralLabel instanceof TranslatableInterface) {
                $pluralLabel = t($pluralLabel, $translationParameters, $translationDomain);
            }

            $crudDto->setEntityLabelInSingular($singularLabel);
            $crudDto->setEntityLabelInPlural($pluralLabel);

            $translationParameters['%entity_label_singular%'] = $singularLabel->trans($this->translator, $locale);
            $translationParameters['%entity_label_plural%'] = $pluralLabel->trans($this->translator, $locale);

            $plainTextTranslationParameters = array_merge($translationParameters, $entityValueParameters);
        }

        return new I18nDto($locale, $textDirection, $translationDomain, $translationParameters, $plainTextTranslationParameters);
    }

    public function getSearchDto(Request $request, ?CrudDto $crudDto): ?SearchDto
    {
        if (null === $crudDto) {
            return null;
        }

        $searchableProperties = $crudDto->getSearchFields();
        // association fields of other CRUD controllers use the autocomplete action of this
        // controller, so it must keep searching even when this controller hides its search box
        $isQueryAllowed = $crudDto->isSearchEnabled() || 'autocomplete' === $crudDto->getCurrentAction();
        $query = $isQueryAllowed && $request->query->has(EA::QUERY) ? (string) $request->query->get(EA::QUERY) : null;
        $defaultSort = $crudDto->getDefaultSort();
        $customSort = $request->query->all(EA::SORT);
        $appliedFilters = $request->query->all(EA::FILTERS);
        $searchMode = $crudDto->getSearchMode();

        return new SearchDto($request, $searchableProperties, $query, $defaultSort, $customSort, $appliedFilters, $searchMode);
    }

    // Copied from https://github.com/symfony/twig-bridge/blob/master/AppVariable.php
    // (c) Fabien Potencier <fabien@symfony.com> - MIT License
    private function getUser(?TokenStorageInterface $tokenStorage): ?UserInterface
    {
        if (null === $token = $tokenStorage?->getToken()) {
            return null;
        }

        $user = $token->getUser();

        return \is_object($user) ? $user : null;
    }

    private function getEntityDto(Request $request, ?CrudDto $crudDto): ?EntityDto
    {
        if (null === $crudDto) {
            return null;
        }

        $entityId = $this->getEntityId($request, $crudDto);

        return $this->entityFactory->create($crudDto->getEntityFqcn(), $entityId, $crudDto->getEntityPermission());
    }

    private function getEntityId(Request $request, CrudDto $crudDto): mixed
    {
        // the route of 'new' has no ID placeholder, so any ID comes from the query string
        // (e.g. the 'save and add another' redirection of the edit page adds it); the entity
        // permission must be voted with a null subject here, not with an existing entity
        if (Action::NEW === $crudDto->getCurrentAction()) {
            return null;
        }

        return EntityIdReader::fromRequest($request);
    }
}
