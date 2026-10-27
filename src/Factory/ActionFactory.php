<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Factory;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Collection\ActionCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\EntityCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Action\ActionsExtensionInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\CrudControllerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\DashboardControllerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\ActionConfigDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\ActionDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\ActionGroupDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminRouteGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Security\Permission;
use EasyCorp\Bundle\EasyAdminBundle\Translation\TranslatableMessageBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\ButtonColor;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\ButtonStyle;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatableInterface;
use function Symfony\Component\Translation\t;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final readonly class ActionFactory
{
    /**
     * @param iterable<ActionsExtensionInterface> $actionsExtensions
     */
    public function __construct(
        private AdminContextProviderInterface $adminContextProvider,
        private AuthorizationCheckerInterface $authChecker,
        private AdminUrlGeneratorInterface $adminUrlGenerator,
        private ?CsrfTokenManagerInterface $csrfTokenManager = null,
        private iterable $actionsExtensions = [],
    ) {
    }

    public function processEntityActions(EntityDto $entityDto, ActionConfigDto $actionsDto): void
    {
        $currentPage = $this->adminContextProvider->getContext()->getCrud()->getCurrentPage();
        $processedItems = [];

        foreach ($actionsDto->getActions()->all() as $item) {
            if ($item instanceof ActionDto) {
                if (!$item->isEntityAction()) {
                    continue;
                }

                if (false === $this->authChecker->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => $item, 'entity' => $entityDto])) {
                    continue;
                }

                if (false === $item->isDisplayed($entityDto)) {
                    continue;
                }

                $this->applyCssClasses($item);

                $processedItems[$item->getName()] = $this->processAction($currentPage, $item, $entityDto);
            } elseif ($item instanceof ActionGroupDto) {
                if (!$item->isEntityAction()) {
                    continue;
                }

                if (false === $item->isDisplayed($entityDto)) {
                    continue;
                }

                $processedGroup = $this->processActionGroup($currentPage, $item, $entityDto);
                // only add the group if it has at least one action (ignoring dividers and headers)
                // (actions are removed when processing the group if the user doesn't have permission to execute them)
                if ($processedGroup->hasMainAction() || [] !== $processedGroup->getActions()) {
                    $processedItems[$item->getName()] = $processedGroup;
                }
            }
        }

        if ($actionsDto->getUseAutomaticOrdering()) {
            $processedItems = $this->sortActionsByPriority($processedItems);
        }

        $entityDto->setActions(new ActionCollection($processedItems));
        $entityDto->setDefaultActionUrl($this->resolveDefaultActionUrl($processedItems));
    }

    /**
     * Finds the URL for the default row action based on the CRUD configuration.
     * It searches the processed actions (including nested ActionGroups) and returns
     * the URL of the first matching action from the configured fallback chain.
     *
     * @param array<string, ActionDto|ActionGroupDto> $processedItems
     */
    private function resolveDefaultActionUrl(array $processedItems): ?string
    {
        $context = $this->adminContextProvider->getContext();
        $defaultRowAction = $context->getCrud()->getDefaultRowAction();

        if (null === $defaultRowAction) {
            return null;
        }

        // normalize to array for uniform handling
        $actionsToTry = \is_array($defaultRowAction) ? $defaultRowAction : [$defaultRowAction];

        foreach ($actionsToTry as $actionName) {
            $url = $this->findActionUrl($processedItems, $actionName);
            if (null !== $url) {
                return $url;
            }
        }

        return null;
    }

    /**
     * Searches for an action by name in the processed items, including nested ActionGroups.
     *
     * @param array<string, ActionDto|ActionGroupDto> $processedItems
     */
    private function findActionUrl(array $processedItems, string $actionName): ?string
    {
        // first, check direct actions
        if (isset($processedItems[$actionName]) && $processedItems[$actionName] instanceof ActionDto) {
            return $processedItems[$actionName]->getLinkUrl();
        }

        // then, search inside ActionGroups
        foreach ($processedItems as $item) {
            if ($item instanceof ActionGroupDto) {
                foreach ($item->getActions() as $nestedAction) {
                    if ($nestedAction->getName() === $actionName) {
                        return $nestedAction->getLinkUrl();
                    }
                }
            }
        }

        return null;
    }

    public function processGlobalActions(?ActionConfigDto $actionsDto = null): ActionCollection
    {
        $actionsDto ??= $this->adminContextProvider->getContext()->getCrud()->getActionsConfig();

        $currentPage = $this->adminContextProvider->getContext()->getCrud()->getCurrentPage();
        $processedItems = [];

        foreach ($actionsDto->getActions()->all() as $item) {
            if ($item instanceof ActionDto) {
                if (!$item->isGlobalAction() && !$item->isBatchAction()) {
                    continue;
                }

                if (false === $this->authChecker->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => $item, 'entity' => null])) {
                    continue;
                }

                if (false === $item->isDisplayed()) {
                    continue;
                }

                if (Crud::PAGE_INDEX !== $currentPage && $item->isBatchAction()) {
                    throw new \RuntimeException(sprintf('Batch actions can be added only to the "index" page, but the "%s" batch action is defined in the "%s" page.', $item->getName(), $currentPage));
                }

                $this->applyCssClasses($item);

                $processedItems[$item->getName()] = $this->processAction($currentPage, $item);
            } elseif ($item instanceof ActionGroupDto) {
                if (!$item->isGlobalAction() && !$item->isBatchAction()) {
                    continue;
                }

                if (false === $item->isDisplayed()) {
                    continue;
                }

                if (Crud::PAGE_INDEX !== $currentPage && $item->isBatchAction()) {
                    throw new \RuntimeException(sprintf('Batch action groups can be added only to the "index" page, but the "%s" batch action group is defined in the "%s" page.', $item->getName(), $currentPage));
                }

                $processedGroup = $this->processActionGroup($currentPage, $item);
                // only add the group if it has at least one action (ignoring dividers and headers)
                // (actions are removed when processing the group if the user doesn't have permission to execute them)
                if ($processedGroup->hasMainAction() || [] !== $processedGroup->getActions()) {
                    $processedItems[$item->getName()] = $processedGroup;
                }
            }
        }

        if ($actionsDto->getUseAutomaticOrdering()) {
            $processedItems = $this->sortActionsByPriority($processedItems);
        }

        return new ActionCollection($processedItems);
    }

    public function processGlobalActionsAndEntityActionsForAll(EntityCollection $entityDtos, ActionConfigDto $actionConfigDto): ActionCollection
    {
        foreach ($entityDtos as $entityDto) {
            // the rows hidden by Crud::setEntityPermission() have no entity instance, so their
            // action URLs can't be generated (and the index page never displays those actions)
            if (!$entityDto->isAccessible()) {
                continue;
            }

            $this->processEntityActions($entityDto, clone $actionConfigDto);
        }

        return $this->processGlobalActions($actionConfigDto);
    }

    private function applyCssClasses(ActionDto $actionDto): void
    {
        // if CSS class hasn't been overridden, apply the default ones
        if ('' === $actionDto->getCssClass()) {
            $actionDto->setCssClass('action-'.$actionDto->getName());
        }

        // these are the additional custom CSS classes defined via addCssClass()
        // which are always appended to the CSS classes (default ones or custom ones)
        if ('' !== $addedCssClass = $actionDto->getAddedCssClass()) {
            $actionDto->setCssClass($actionDto->getCssClass().' '.$addedCssClass);
        }
    }

    private function processAction(string $pageName, ActionDto $actionDto, ?EntityDto $entityDto = null): ActionDto
    {
        $adminContext = $this->adminContextProvider->getContext();
        $translationDomain = $adminContext->getI18n()->getTranslationDomain();
        $defaultTranslationParameters = $adminContext->getI18n()->getTranslationParameters();
        // confirmation messages are stored in HTML attributes (escaped by Twig) and displayed as text
        $plainTextTranslationParameters = $adminContext->getI18n()->getPlainTextTranslationParameters();

        $actionDto->setHtmlAttribute('data-action-name', $actionDto->getName());

        $this->processActionLabel($actionDto, $entityDto, $translationDomain, $defaultTranslationParameters);

        $defaultTemplatePath = $adminContext->getTemplatePath('crud/action');
        $actionDto->setTemplatePath($actionDto->getTemplatePath() ?? $defaultTemplatePath);

        $actionDto->setLinkUrl($this->generateActionUrl($adminContext->getRequest(), $actionDto, $entityDto));

        if (!$actionDto->isGlobalAction() && \in_array($pageName, [Crud::PAGE_EDIT, Crud::PAGE_NEW], true)) {
            // these actions are given the 'form' HTML attribute so when they are clicked, they submit
            // the form that edits/creates the entity; but, for custom actions rendered as forms (this is rare)
            // they use their own form (where the 'action' is the action URL) instead of the entity edit/new form
            if (!$actionDto->isRenderedAsForm()) {
                $actionDto->setHtmlAttribute('form', sprintf('%s-%s-form', $pageName, $entityDto->getName()));
            }

            // the controller uses these attributes to know which button was clicked, so restore
            // them if they were removed by replacing the HTML attributes of the action
            if ($actionDto->isRenderedAsButton() && \in_array($actionDto->getName(), [Action::SAVE_AND_RETURN, Action::SAVE_AND_CONTINUE, Action::SAVE_AND_ADD_ANOTHER], true)) {
                $actionDto->setHtmlAttributes($actionDto->getHtmlAttributes() + ['name' => 'ea[newForm][btn]', 'value' => $actionDto->getName()]);
            }
        }

        if (Action::DELETE === $actionDto->getName()) {
            $actionDto->addHtmlAttributes([
                // keep only the state of the listing, which the redirect after deleting uses
                'formaction' => $this->adminUrlGenerator->unsetAllExcept(EA::FILTERS, EA::PAGE, EA::QUERY, EA::SORT)->setController($adminContext->getCrud()->getControllerFqcn())->setAction(Action::DELETE)->setEntityId($entityDto->getPrimaryKeyValue())->generateUrl(),
            ]);
        }

        // handle action confirmation modals (including DELETE action when askConfirmation is enabled)
        $confirmationMessage = $actionDto->getConfirmationMessage();
        if ($confirmationMessage instanceof \Closure) {
            $confirmationMessage = \call_user_func_array($confirmationMessage, array_filter([$entityDto?->getInstance()], static fn (?object $item): bool => null !== $item));

            if (!\is_bool($confirmationMessage) && !\is_string($confirmationMessage) && !$confirmationMessage instanceof TranslatableInterface) {
                throw new \RuntimeException(sprintf('The closure used to define the confirmation of the "%s" action%s must return a boolean, a string or a %s instance but it returned a(n) "%s" value instead.', $actionDto->getName(), null !== $entityDto ? ' in the "'.$entityDto->getName().'" entity' : '', TranslatableInterface::class, get_debug_type($confirmationMessage)));
            }

            // store the resolved value so hasConfirmation() reflects the result for this entity
            $actionDto->setConfirmationMessage($confirmationMessage);
        }

        if (false !== $confirmationMessage) {
            $actionDto->addHtmlAttributes([
                'data-bs-toggle' => 'modal',
                'data-bs-target' => '#modal-action-confirmation',
                'data-action-confirmation' => 'true',
                'data-action-variant' => $actionDto->getColor()->value,
            ]);

            // the DELETE action shows a dedicated title and description by default; a
            // custom message (for any action) replaces both and is shown as regular text,
            // because it's often a long explanation that doesn't fit in a heading
            if (Action::DELETE === $actionDto->getName() && true === $confirmationMessage) {
                $actionDto->setHtmlAttribute('data-action-confirmation-title', t('delete_modal.title', [], 'EasyAdminBundle'));
                $actionDto->setHtmlAttribute('data-action-confirmation-content', t('delete_modal.content', [], 'EasyAdminBundle'));
            }

            if (true !== $confirmationMessage) {
                $actionDto->setHtmlAttribute(
                    'data-action-confirmation-message',
                    $confirmationMessage instanceof TranslatableInterface
                        ? $confirmationMessage
                        : t($confirmationMessage, $plainTextTranslationParameters, $translationDomain)
                );
            }

            // add confirmation button label attribute
            $buttonLabel = $actionDto->getConfirmationButtonLabel();
            if (null !== $buttonLabel) {
                $actionDto->setHtmlAttribute(
                    'data-action-confirmation-button',
                    $buttonLabel instanceof TranslatableInterface
                        ? $buttonLabel
                        : t($buttonLabel, $plainTextTranslationParameters, $translationDomain)
                );
            }

            // add entity context attributes (only for entity actions)
            if (null !== $entityDto) {
                $entityLabel = $adminContext->getCrud()->getEntityLabelInSingular();
                $actionDto->setHtmlAttribute(
                    'data-action-entity-name',
                    \is_string($entityLabel) ? t($entityLabel, $plainTextTranslationParameters, $translationDomain) : $entityLabel
                );
                $actionDto->setHtmlAttribute('data-action-entity-id', $entityDto->getPrimaryKeyValueAsString());
            }
        }

        if ($actionDto->isBatchAction()) {
            $batchActionAttributes = [
                // the token id is bound to the entity FQCN so a token minted for
                // one CRUD cannot be replayed against another CRUD's batch action.
                'data-action-csrf-token' => $this->csrfTokenManager?->getToken('ea-batch-action-'.$actionDto->getName().'-'.$adminContext->getCrud()->getEntityFqcn()),
                'data-action-batch' => 'true',
                'data-entity-fqcn' => $adminContext->getCrud()->getEntityFqcn(),
                'data-action-url' => $actionDto->getLinkUrl(),
            ];

            $confirmationConfig = $adminContext->getCrud()->askConfirmationOnBatchActions();

            if (false === $confirmationConfig) {
                $batchActionAttributes['data-action-batch-no-confirm'] = 'true';
            } else {
                $batchActionAttributes['data-bs-toggle'] = 'modal';
                $batchActionAttributes['data-bs-target'] = '#modal-batch-action';
                // so the modal confirmation button can mirror the variant/color of the action that opened it
                $batchActionAttributes['data-action-variant'] = $actionDto->getColor()->value;

                // if the confirmation config is not a boolean, it's a string or TranslatableInterface with the custom confirmation message
                if (true !== $confirmationConfig) {
                    $batchActionAttributes['data-batch-action-confirm-message'] = $confirmationConfig instanceof TranslatableInterface
                        ? $confirmationConfig
                        : t($confirmationConfig, $plainTextTranslationParameters, $translationDomain);
                }
            }

            $actionDto->addHtmlAttributes($batchActionAttributes);
        }

        return $actionDto;
    }

    /**
     * @param array<string, mixed> $defaultTranslationParameters
     */
    private function processActionLabel(ActionDto $actionDto, ?EntityDto $entityDto, string $translationDomain, array $defaultTranslationParameters): void
    {
        $label = $actionDto->getLabel();
        $htmlTitle = $actionDto->getHtmlAttributes()['title'] ?? null;
        $hasHtmlTitle = \is_string($htmlTitle)
            ? '' !== trim($htmlTitle)
            : null !== $htmlTitle;

        // FALSE means that action doesn't show a visible label in the interface;
        // add an HTML 'title' attribute (unless the user defined one explicitly) to
        // improve accessibility and show the action name on mouse hover
        if (false === $label && !$hasHtmlTitle) {
            $actionDto->setHtmlAttribute('title', $actionDto->getName());

            return;
        }

        if (\is_callable($label) && $label instanceof \Closure) {
            $label = \call_user_func_array($label, array_filter([$entityDto?->getInstance()], static fn (?object $item): bool => null !== $item));

            if (!\is_string($label) && !$label instanceof TranslatableInterface) {
                throw new \RuntimeException(sprintf('The callable used to define the label of the "%s" action label %s must return a string or a %s instance but it returned a(n) "%s" value instead.', $actionDto->getName(), null !== $entityDto ? 'in the "'.$entityDto->getName().'" entity' : '', TranslatableInterface::class, \gettype($label)));
            }
        }

        $translationParameters = array_merge($defaultTranslationParameters, $actionDto->getTranslationParameters());

        if ($label instanceof TranslatableInterface) {
            $actionDto->setLabel(TranslatableMessageBuilder::withParameters($label, $translationParameters));
        } else {
            $translatableActionLabel = (null === $label || '' === $label || false === $label)
                ? $label
                : t($label, $translationParameters, $translationDomain);
            $actionDto->setLabel($translatableActionLabel);
        }
    }

    private function generateActionUrl(Request $request, ActionDto $actionDto, ?EntityDto $entityDto = null): string
    {
        $entityInstance = $entityDto?->getInstance();

        if (null !== $url = $actionDto->getUrl()) {
            // strings are always literal URLs, even if they match the name of a PHP function (e.g. 'reset')
            if (!\is_string($url)) {
                return null !== $entityDto ? $url($entityInstance) : $url();
            }

            return $url;
        }

        if (null !== $routeName = $actionDto->getRouteName()) {
            $routeParameters = $actionDto->getRouteParameters();
            if (\is_callable($routeParameters) && null !== $entityInstance) {
                $routeParameters = $routeParameters($entityInstance);
            }

            return $this->adminUrlGenerator->unsetAllExcept(EA::FILTERS, EA::PAGE, EA::QUERY, EA::SORT)->setRoute($routeName, $routeParameters)->generateUrl();
        }

        $crudControllerFqcn = $request->attributes->get(EA::CRUD_CONTROLLER_FQCN);
        $crudActionName = $actionDto->getCrudActionName();

        if (null !== $crudControllerFqcn && null !== $crudActionName && !\in_array($crudActionName, AdminRouteGenerator::BUILT_IN_ACTION_NAMES, true)) {
            try {
                $reflMethod = new \ReflectionMethod($crudControllerFqcn, $crudActionName);
                if ([] === $reflMethod->getAttributes(AdminRoute::class)) {
                    throw new \RuntimeException(sprintf('The "%s()" method in "%s" is used as a custom CRUD action (via "linkToCrudAction()") but it is missing the #[AdminRoute] attribute. Add #[AdminRoute] to the "%s()" method to enable it as a CRUD action. See the "Custom CRUD Actions" section in the UPGRADE.md file.', $crudActionName, $crudControllerFqcn, $crudActionName));
                }
            } catch (\ReflectionException) {
                // the method doesn't exist; this will be caught elsewhere
            }
        }

        $requestParameters = [
            EA::CRUD_CONTROLLER_FQCN => $crudControllerFqcn,
            EA::CRUD_ACTION => $crudActionName,
        ];

        if (\in_array($actionDto->getName(), [Action::INDEX, Action::NEW, Action::SAVE_AND_ADD_ANOTHER], true)) {
            $requestParameters[EA::ENTITY_ID] = null;
        } elseif (null !== $entityDto) {
            $requestParameters[EA::ENTITY_ID] = $entityDto->getPrimaryKeyValueAsString();
        }

        $urlParametersToKeep = [EA::FILTERS, EA::QUERY, EA::SORT, EA::BATCH_ACTION_CSRF_TOKEN, EA::BATCH_ACTION_ENTITY_IDS, EA::BATCH_ACTION_NAME, EA::BATCH_ACTION_URL];
        // when creating a new entity, keeping the selected page number is usually confusing:
        // 1. the user filters/searches/sorts/paginates the results and then creates a new entity
        // 2. if we keep the page number, when the backend returns to the listing, it's very probable
        //    that the user doesn't see the new entity, so they might think that it wasn't created
        // 3. if we keep the other parameters, it's probable that the new entity is shown (sometimes it won't)
        if (Action::NEW !== $actionDto->getName()) {
            $urlParametersToKeep[] = EA::PAGE;
        }

        return $this->adminUrlGenerator->unsetAllExcept(...$urlParametersToKeep)->setAll($requestParameters)->generateUrl();
    }

    /**
     * @param array<string, ActionDto|ActionGroupDto> $actions
     *
     * @return array<string, ActionDto|ActionGroupDto>
     */
    private function sortActionsByPriority(array $actions): array
    {
        $indexed = [];
        $index = 0;
        foreach ($actions as $name => $action) {
            $indexed[] = [
                'name' => $name,
                'action' => $action,
                'index' => $index++,
            ];
        }

        /**
         * @param array{name: string, action: ActionDto|ActionGroupDto, index: int} $a
         * @param array{name: string, action: ActionDto|ActionGroupDto, index: int} $b
         */
        usort($indexed, function (array $a, array $b): int {
            $priorityA = $this->getActionPriority($a['action']);
            $priorityB = $this->getActionPriority($b['action']);

            $primaryComparison = $priorityB <=> $priorityA;
            if (0 !== $primaryComparison) {
                return $primaryComparison;
            }

            // if actions have the same priority, keep the original order
            return $a['index'] <=> $b['index'];
        });

        $sorted = [];
        foreach ($indexed as $item) {
            $sorted[$item['name']] = $item['action'];
        }

        return $sorted;
    }

    private function getActionPriority(ActionDto|ActionGroupDto $item): int
    {
        $baseWeight = ButtonStyle::Solid === $item->getStyle() ? 1000 : 0;

        // not the color inferred from the CSS classes, so they don't change the order of actions
        $variantWeight = match ($item->getConfiguredColor()) {
            ButtonColor::Primary => 100,
            ButtonColor::Default => 90,
            ButtonColor::Success => 80,
            ButtonColor::Info => 75,
            ButtonColor::Warning => 70,
            ButtonColor::Danger => 60,
        };

        return $baseWeight + $variantWeight;
    }

    private function processActionGroup(string $pageName, ActionGroupDto $groupDto, ?EntityDto $entityDto = null): ActionGroupDto
    {
        $processedActions = [];
        foreach ($groupDto->getItems() as $item) {
            if ($item instanceof ActionDto) {
                if (!$this->isActionDisplayed($item, $entityDto)) {
                    continue;
                }

                $this->applyCssClasses($item);
                $processedAction = $this->processAction($pageName, $item, $entityDto);
                $processedActions[] = $processedAction;
            } else {
                // keep dividers and headers as-is
                $processedActions[] = $item;
            }
        }

        // create a new group DTO with the processed actions
        $newGroupDto = clone $groupDto;
        $newGroupDto->setActions([]);

        // the main action is hidden in the processed copy only, because the original group
        // is still needed to check if the action can be run when its URL is requested
        if (null !== $mainAction = $newGroupDto->getMainAction()) {
            if ($this->isActionDisplayed($mainAction, $entityDto)) {
                $this->applyCssClasses($mainAction);
                $newGroupDto->setMainAction($this->processAction($pageName, $mainAction, $entityDto));
            } else {
                $newGroupDto->setMainAction(null);
            }
        }

        foreach ($processedActions as $item) {
            if ($item instanceof ActionDto) {
                $newGroupDto->addAction($item);
            } elseif (\is_array($item) && isset($item['type'])) {
                if ('divider' === $item['type']) {
                    $newGroupDto->addDivider();
                } elseif ('header' === $item['type'] && isset($item['content'])) {
                    $newGroupDto->addHeader($item['content']);
                }
            }
        }

        /** @var AdminContext $adminContext */
        $adminContext = $this->adminContextProvider->getContext();
        $defaultTemplatePath = $adminContext->getTemplatePath('crud/action_group');
        $newGroupDto->setTemplatePath($groupDto->getTemplatePath() ?? $defaultTemplatePath);

        $newGroupDto->setCssClass('btn');
        $newGroupDto->setHtmlAttribute('data-action-group-name', $newGroupDto->getName());

        return $newGroupDto;
    }

    private function isActionDisplayed(ActionDto $actionDto, ?EntityDto $entityDto): bool
    {
        return $this->authChecker->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => $actionDto, 'entity' => $entityDto])
            && $actionDto->isDisplayed($entityDto);
    }

    /**
     * Builds the complete actions configuration in this order:
     * Dashboard action config / Default action config > CRUD controller action config > Action Extensions.
     *
     * @param CrudControllerInterface<object>|null $crudController
     */
    public function buildActionsConfig(DashboardControllerInterface $dashboardController, ?CrudControllerInterface $crudController, AdminContext $context, ?string $pageName): ActionConfigDto
    {
        if (null === $crudController) {
            return new ActionConfigDto();
        }

        $defaultActionConfig = $dashboardController->configureActions();
        $actions = $crudController->configureActions($defaultActionConfig);

        $this->applyExtensions($actions, $context);
        $this->disableUndisplayedActions($actions);

        return $actions->getAsDto($pageName);
    }

    /**
     * Applies all registered action extensions to the original Actions configuration
     * so they can modify it adding/updating/removing actions.
     */
    private function applyExtensions(Actions $actions, AdminContext $context): void
    {
        foreach ($this->actionsExtensions as $extension) {
            if (!$extension->supports($context)) {
                continue;
            }

            $extension->extend($actions, $context);
        }
    }

    /**
     * Disables the built-in actions that are not displayed on any page and have
     * no explicit permission, so they can't be run by modifying the URL either.
     */
    private function disableUndisplayedActions(Actions $actions): void
    {
        $actionConfig = $actions->getAsDto(null);
        if (!$actionConfig->getDisableUndisplayedActions()) {
            return;
        }

        $keptActionNames = array_keys($actionConfig->getActionPermissions());
        foreach ($actionConfig->getActions() as $pageActions) {
            foreach ($pageActions as $item) {
                $itemActions = $item instanceof ActionGroupDto ? [$item->getMainAction(), ...$item->getActions()] : [$item];
                foreach ($itemActions as $action) {
                    // the form buttons of the 'edit' and 'new' pages run those same actions
                    if (null === $action || \in_array($action->getName(), [Action::SAVE_AND_ADD_ANOTHER, Action::SAVE_AND_CONTINUE, Action::SAVE_AND_RETURN], true)) {
                        continue;
                    }

                    $keptActionNames[] = $action->getName();
                    $keptActionNames[] = $action->getCrudActionName();
                }
            }
        }

        // the 'batch delete' action runs the 'delete' action for each entity
        if (\in_array(Action::BATCH_DELETE, $keptActionNames, true)) {
            $keptActionNames[] = Action::DELETE;
        }

        $actions->disable(...array_diff([Action::DELETE, Action::EDIT, Action::NEW], $keptActionNames));
    }
}
