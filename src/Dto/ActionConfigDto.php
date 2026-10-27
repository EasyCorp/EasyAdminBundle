<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Dto;

use EasyCorp\Bundle\EasyAdminBundle\Collection\ActionCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use Symfony\Component\ExpressionLanguage\Expression;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final class ActionConfigDto
{
    private ?string $pageName = null;
    /**
     * @var array<string,array<string,ActionDto|ActionGroupDto>>
     */
    private array $actions = [
        Crud::PAGE_DETAIL => [],
        Crud::PAGE_EDIT => [],
        Crud::PAGE_INDEX => [],
        Crud::PAGE_NEW => [],
    ];
    /**
     * @var list<ActionDto|ActionGroupDto>
     */
    private array $removedActions = [];
    /**
     * @var string[]
     */
    private array $disabledActions = [];
    /**
     * @var array<string, string|Expression>
     */
    private array $actionPermissions = [];
    private bool $useAutomaticOrdering = true;
    private bool $disableUndisplayedActions = false;

    public function __clone()
    {
        foreach ($this->actions as $pageName => $actions) {
            foreach ($actions as $actionName => $item) {
                $this->actions[$pageName][$actionName] = clone $item;
            }
        }
    }

    public function setPageName(?string $pageName): void
    {
        $this->pageName = $pageName;
    }

    public function setActionPermission(string $actionName, string|Expression $permission): void
    {
        $this->actionPermissions[$actionName] = $permission;
    }

    /**
     * @param array<string, string|Expression> $permissions
     */
    public function setActionPermissions(array $permissions): void
    {
        // merge instead of replacing, because the map already holds the permissions defined
        // by the dashboard and losing them would grant those actions to every user
        foreach ($permissions as $actionName => $permission) {
            $this->actionPermissions[$actionName] = $permission;
        }
    }

    public function prependAction(string $pageName, ActionDto|ActionGroupDto $item): void
    {
        $this->actions[$pageName] = array_merge([$item->getName() => $item], $this->actions[$pageName]);
    }

    public function appendAction(string $pageName, ActionDto|ActionGroupDto $item): void
    {
        $this->rememberRemovedAction($pageName, $item->getName());
        $this->actions[$pageName][$item->getName()] = $item;
    }

    public function setAction(string $pageName, ActionDto|ActionGroupDto $item): void
    {
        $this->rememberRemovedAction($pageName, $item->getName());
        $this->actions[$pageName][$item->getName()] = $item;
    }

    public function getAction(string $pageName, string $actionName): ActionDto|ActionGroupDto|null
    {
        return $this->actions[$pageName][$actionName] ?? null;
    }

    /**
     * @internal
     *
     * @return list<string> the built-in actions that save the entity and are added to the given page (alone or inside an action group)
     */
    public function getSaveActionNames(string $pageName): array
    {
        $saveActionNames = [Action::SAVE_AND_RETURN, Action::SAVE_AND_CONTINUE, Action::SAVE_AND_ADD_ANOTHER];
        $pageActionNames = [];
        foreach ($this->actions[$pageName] ?? [] as $item) {
            $pageActions = $item instanceof ActionGroupDto ? [$item->getMainAction(), ...$item->getActions()] : [$item];
            foreach ($pageActions as $action) {
                if (null !== $action && \in_array($action->getName(), $saveActionNames, true)) {
                    $pageActionNames[] = $action->getName();
                }
            }
        }

        return array_values(array_unique($pageActionNames));
    }

    public function removeAction(string $pageName, string $actionName): void
    {
        $this->rememberRemovedAction($pageName, $actionName);
        unset($this->actions[$pageName][$actionName]);
    }

    /**
     * The actions removed or replaced by another one with the same name: their restrictions still apply to their URLs.
     *
     * @internal
     *
     * @return list<ActionDto|ActionGroupDto>
     */
    public function getRemovedActions(): array
    {
        return $this->removedActions;
    }

    /**
     * @param array<string> $orderedActionNames
     */
    public function reorderActions(string $pageName, array $orderedActionNames): void
    {
        $orderedActions = [];
        foreach ($orderedActionNames as $actionName) {
            $orderedActions[$actionName] = $this->actions[$pageName][$actionName];
        }

        $this->actions[$pageName] = $orderedActions;
    }

    /**
     * @param array<string> $actionNames
     */
    public function disableActions(array $actionNames): void
    {
        foreach ($actionNames as $actionName) {
            if (!\in_array($actionName, $this->disabledActions, true)) {
                $this->disabledActions[] = $actionName;
            }
        }
    }

    /**
     * @return ActionCollection|array<string,array<string,ActionDto|ActionGroupDto>>
     */
    public function getActions(): ActionCollection|array
    {
        return null === $this->pageName ? $this->actions : new ActionCollection($this->actions[$this->pageName]);
    }

    /**
     * @param array<string, ActionDto|ActionGroupDto> $newActions
     */
    public function setActions(string $pageName, array $newActions): void
    {
        $this->actions[$pageName] = $newActions;
    }

    /**
     * @return array<string>
     */
    public function getDisabledActions(): array
    {
        return $this->disabledActions;
    }

    /**
     * @return array<string|Expression>
     */
    public function getActionPermissions(): array
    {
        return $this->actionPermissions;
    }

    public function getUseAutomaticOrdering(): bool
    {
        return $this->useAutomaticOrdering;
    }

    public function setUseAutomaticOrdering(bool $useAutomaticOrdering): void
    {
        $this->useAutomaticOrdering = $useAutomaticOrdering;
    }

    public function getDisableUndisplayedActions(): bool
    {
        return $this->disableUndisplayedActions;
    }

    public function setDisableUndisplayedActions(bool $disableUndisplayedActions): void
    {
        $this->disableUndisplayedActions = $disableUndisplayedActions;
    }

    private function rememberRemovedAction(string $pageName, string $actionName): void
    {
        if (isset($this->actions[$pageName][$actionName])) {
            $this->removedActions[] = $this->actions[$pageName][$actionName];
        }
    }
}
