<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Actions;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\ActionGroup;
use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Actions\ActionGroupsEntityCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Actions\ActionGroupsFormMainActionCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Actions\ActionGroupsInlineEntityCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Tests for ActionGroup functionality across different CRUD pages.
 */
final class ActionGroupsTest extends AbstractCrudTestCase
{
    protected function getControllerFqcn(): string
    {
        return ActionGroupsEntityCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return DashboardController::class;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->followRedirects();
    }

    public function testActionGroupsInIndexPage(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        static::assertGreaterThanOrEqual(6, $crawler->filter('.action-group')->count());

        // the first action group is displayed last because pages render actions in reverse order
        $firstDropdown = $crawler->filter('.action-group')->last();
        $dropdownButton = $firstDropdown->filter('button.dropdown-toggle')->first();
        static::assertStringContainsString('Action Group', $dropdownButton->text(), 'First dropdown should have label "Action Group"');

        $dropdownMenu = $firstDropdown->filter('.dropdown-menu')->first();
        static::assertGreaterThanOrEqual(2, $dropdownMenu->filter('.dropdown-item')->count(), 'First dropdown should have at least 2 actions');
    }

    public function testSplitButtonInIndexPage(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        $splitButtons = $crawler->filter('.action-group button.dropdown-toggle-split');
        static::assertGreaterThan(0, $splitButtons->count(), 'Should have at least one split button dropdown');

        // get the parent action-dropdown of the first split button
        $splitDropdown = $splitButtons->last()->closest('.action-group');
        $this->assertInstanceOf(Crawler::class, $splitDropdown);

        $mainAction = $splitDropdown->filter('[data-action-group-name-main-action]');
        static::assertCount(1, $mainAction, 'Split dropdown should have a main action');
        static::assertStringContainsString('Main Action', $mainAction->text(), 'Action group should display the label of the main action');

        static::assertCount(1, $splitDropdown->filter('button.dropdown-toggle-split'), 'Should have one split button');
        static::assertGreaterThanOrEqual(2, $splitDropdown->filter('.dropdown-menu .dropdown-item')->count(), 'Split dropdown should have at least 2 actions');
    }

    public function testSplitButtonMainActionIconInIndexPage(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        // find the split button for group2global which has an icon on the main action
        $splitDropdown = $crawler->filter('.action-group[data-action-group-name="group2global"]');
        static::assertCount(1, $splitDropdown, 'Should have group2global action group');

        $mainAction = $splitDropdown->filter('[data-action-group-name-main-action]');
        static::assertCount(1, $mainAction, 'Split dropdown should have a main action');

        // verify the main action has the icon
        $icon = $mainAction->filter('i.fa-star, .btn-icon i.fa-star');
        static::assertCount(1, $icon, 'Main action in split button should display its icon');
    }

    public function testActionGroupsWithHeadersAndDividersInIndexPage(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        // find dropdowns with headers
        $dropdownsWithHeaders = $crawler->filter('.action-group')->reduce(static function ($node): bool {
            return $node->filter('.dropdown-header')->count() > 0;
        });

        static::assertGreaterThan(0, $dropdownsWithHeaders->count(), 'Should have dropdowns with headers');

        $dropdownWithHeader = $dropdownsWithHeaders->first();

        // test headers exist
        $headers = $dropdownWithHeader->filter('.dropdown-header');
        static::assertGreaterThanOrEqual(1, $headers->count());
        static::assertStringContainsString('Group', $headers->first()->text());

        // test divider exists
        static::assertGreaterThanOrEqual(1, $dropdownWithHeader->filter('.dropdown-divider')->count());

        // test actions exist
        static::assertGreaterThanOrEqual(2, $dropdownWithHeader->filter('.dropdown-item')->count());
    }

    public function testActionGroupsWithFormActionInIndex(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        // test that we have dropdowns
        static::assertGreaterThan(0, $crawler->filter('.action-group')->count(), 'Should have dropdowns');

        // test that at least one dropdown has actions
        static::assertGreaterThan(0, $crawler->filter('.action-group .dropdown-menu .dropdown-item')->count(), 'Should have dropdown items');

        // note: Form actions are only rendered if configured with renderAsForm()
        // since our test controller has form_action configured with renderAsForm(),
        // forms should exist somewhere in the dropdowns
        $forms = $crawler->filter('.dropdown-menu form');
        static::assertGreaterThan(0, $forms->count());
        static::assertSame('POST', $forms->first()->attr('method'));
        static::assertCount($forms->count(), $forms->filter('input[type="hidden"][name="token"]'));
    }

    public function testActionGroupsWithCustomStylingInIndexPage(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        // find dropdowns with custom attributes
        $dropdownsWithCustomAttrs = $crawler->filter('.action-group[data-test]');

        static::assertGreaterThan(0, $dropdownsWithCustomAttrs->count(), 'Should have dropdowns with custom attributes');

        $customDropdown = $dropdownsWithCustomAttrs->first();

        // test custom HTML attributes on the container
        static::assertSame('group-5', $customDropdown->attr('data-test'));
        static::assertSame('value', $customDropdown->attr('data-custom'));

        // test custom CSS classes on button - they should include custom classes
        $button = $customDropdown->filter('button.dropdown-toggle')->first();
        $buttonClass = $button->attr('class');
        // cSS classes might be in different order, so check both are present
        static::assertStringContainsString('dropdown-toggle', $buttonClass);
        static::assertStringContainsString('btn', $buttonClass);
        // custom classes are applied
        static::assertTrue(
            str_contains($buttonClass, 'custom-dropdown') || str_contains($buttonClass, 'additional-class'),
            'Button should have custom CSS classes'
        );
    }

    public function testConditionalActionGroupsInIndexPage(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        // test that we have dropdowns on the page
        $dropdownCount = $crawler->filter('.action-group')->count();
        static::assertGreaterThan(0, $dropdownCount, 'Should have dropdowns on the page');

        // the displayIf() callable of group6global requires a Category, but global
        // action groups don't receive any entity, so the group must not be rendered
        static::assertCount(1, $crawler->filter('.action-group[data-action-group-name="group1global"]'));
        static::assertCount(0, $crawler->filter('.action-group[data-action-group-name="group6global"]'));
    }

    public function testDActionGroupsWithIconOnlyInIndexPage(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        // find dropdowns with icon but no text
        $dropdownsWithIconOnly = $crawler->filter('.action-group')->reduce(static function ($node): bool {
            $button = $node->filter('button.dropdown-toggle')->first();
            if (0 === $button->count()) {
                return false;
            }

            // check if button has icon and minimal text
            $hasIcon = $button->filter('i.fa-ellipsis-v, svg')->count() > 0;
            $text = trim(strip_tags($button->html()));

            return $hasIcon && \strlen($text) < 5; // Only icon or very short text
        });

        static::assertGreaterThan(0, $dropdownsWithIconOnly->count(), 'Should have dropdowns with icon only');
    }

    public function testActionGroupButtonsWithoutLabelHaveAnAccessibleName(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        static::assertSame('Group7global', $crawler->filter('[data-action-group-name="group7global"] button.dropdown-toggle')->attr('aria-label'));
        static::assertNull($crawler->filter('[data-action-group-name="group1global"] button.dropdown-toggle')->attr('aria-label'), 'Visible labels are already the accessible name');
    }

    public function testSubmenusWithoutLabelHaveAnAccessibleName(): void
    {
        $template = static::getContainer()->get('twig')->createTemplate('<twig:ea:ActionMenu:ActionList:ItemGroup group="{{ group }}"/>');
        $renderToggle = static function (string|false $label) use ($template): Crawler {
            $group = ActionGroup::new('moreOptions', $label, 'fa fa-ellipsis-v')
                ->addAction(Action::new('help', 'Help')->linkToUrl('#help'))
                ->getAsDto();
            $group->getActions()[0]->setLinkUrl('#help');

            return (new Crawler($template->render(['group' => $group])))->filter('a.dropdown-toggle');
        };

        static::assertSame('More options', $renderToggle(false)->attr('aria-label'));
        static::assertNull($renderToggle('Options')->attr('aria-label'));
    }

    public function testEntityActionGroupsInIndexPage(): void
    {
        $activeEntity = CategoryFactory::createOne(['active' => true]);
        $inactiveEntity = CategoryFactory::createOne(['active' => false]);

        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        $entityRows = $crawler->filter('table.datagrid tbody tr[data-id]');
        static::assertCount(2, $entityRows, 'Should have entity rows in the table');

        $firstRow = $crawler->filter(sprintf('table.datagrid tbody tr[data-id="%d"]', $activeEntity->getId()));
        $actionsDropdown = $firstRow->filter('.actions.actions-as-dropdown');
        static::assertCount(1, $actionsDropdown, 'Each row should have an actions dropdown');

        $submenus = $actionsDropdown->filter('.dropdown-submenu');
        static::assertCount(4, $submenus, 'Active entities should have 4 entity action group submenus (group1, group2, group3, group6)');

        $firstSubmenu = $submenus->first();
        static::assertCount(1, $firstSubmenu->filter('a.dropdown-toggle'), 'Submenu should have a dropdown toggle');
        static::assertCount(1, $firstSubmenu->filter('ul.dropdown-menu'), 'Submenu should have a nested dropdown menu');

        $splitButtonSubmenus = $submenus->reduce(static function ($node): bool {
            return $node->filter('.dropdown-toggle-split')->count() > 0;
        });
        static::assertGreaterThan(0, $splitButtonSubmenus->count(), 'Should have at least one split button submenu (group2)');

        $splitSubmenu = $splitButtonSubmenus->first();
        static::assertCount(1, $splitSubmenu->filter('.d-flex'), 'Split submenu should have flex container');
        static::assertCount(1, $splitSubmenu->filter('.dropdown-toggle-split'), 'Split submenu should have split toggle button');

        $submenusWithHeaders = $submenus->reduce(static function ($node): bool {
            return $node->filter('.dropdown-menu .dropdown-header')->count() > 0;
        });
        static::assertGreaterThan(0, $submenusWithHeaders->count(), 'Should have at least one submenu with headers (group3)');

        $submenuWithHeader = $submenusWithHeaders->first();
        static::assertGreaterThanOrEqual(1, $submenuWithHeader->filter('.dropdown-header')->count(), 'Submenu should have headers');
        static::assertGreaterThanOrEqual(1, $submenuWithHeader->filter('.dropdown-divider')->count(), 'Submenu should have dividers');

        $inactiveRow = $crawler->filter(sprintf('table.datagrid tbody tr[data-id="%d"]', $inactiveEntity->getId()));
        static::assertCount(1, $inactiveRow);
        static::assertCount(3, $inactiveRow->filter('.dropdown-submenu'), 'Inactive entities should not have the group6 submenu');

        $hasGroup6 = static fn ($row): bool => $row->filter('.dropdown-submenu')->reduce(static function ($submenu): bool {
            return str_contains($submenu->text(), 'Action Group 6');
        })->count() > 0;
        static::assertTrue($hasGroup6($firstRow), 'Active entities should display group6');
        static::assertFalse($hasGroup6($inactiveRow), 'Inactive entities should not display group6');

        // action URLs must be different for each entity (verifies __clone() works correctly)
        $firstRowActionLinks = $firstRow->filter('.dropdown-submenu .dropdown-item[data-action-name]');
        $secondRowActionLinks = $inactiveRow->filter('.dropdown-submenu .dropdown-item[data-action-name]');
        static::assertGreaterThan(0, $firstRowActionLinks->count());
        static::assertGreaterThan(0, $secondRowActionLinks->count());
        static::assertNotSame($firstRowActionLinks->first()->attr('href'), $secondRowActionLinks->first()->attr('href'), 'Action URLs should be different for each entity');
    }

    public function testActionGroupsInDetailPage(): void
    {
        $activeEntity = CategoryFactory::createOne(['active' => true]);
        $crawler = $this->client->request('GET', $this->generateDetailUrl($activeEntity->getId()));

        static::assertGreaterThanOrEqual(5, $crawler->filter('.action-group')->count());
        static::assertGreaterThan(0, $crawler->filter('.action-group button.dropdown-toggle-split')->count());

        $dropdownsWithHeaders = $crawler->filter('.action-group')->reduce(static function ($node): bool {
            return $node->filter('.dropdown-header')->count() > 0;
        });
        static::assertGreaterThan(0, $dropdownsWithHeaders->count(), 'Should have dropdowns with headers');

        $dropdownsWithTooltip = $crawler->filter('.action-group[data-bs-toggle="tooltip"]');
        static::assertGreaterThan(0, $dropdownsWithTooltip->count());
        static::assertSame('Complex dropdown', $dropdownsWithTooltip->first()->attr('title'), 'Should have dropdown with tooltip');
    }

    public function testConditionalActionGroupsInDetail(): void
    {
        $activeEntity = CategoryFactory::createOne(['active' => true]);
        $inactiveEntity = CategoryFactory::createOne(['active' => false]);

        $crawler = $this->client->request('GET', $this->generateDetailUrl($activeEntity->getId()));

        $group6Count = $crawler->filter('.action-group')->reduce(static function ($node): bool {
            return str_contains($node->text(), 'Action Group 6');
        })->count();

        static::assertGreaterThan(0, $group6Count, 'Should show group6 for active entity');

        $crawler = $this->client->request('GET', $this->generateDetailUrl($inactiveEntity->getId()));

        $group6Count = $crawler->filter('.action-group')->reduce(static function ($node): bool {
            return str_contains($node->text(), 'Action Group 6');
        })->count();

        static::assertSame(0, $group6Count, 'Should not show group6 for inactive entity');
    }

    public function testActionGroupsInEditPage(): void
    {
        $activeEntity = CategoryFactory::createOne(['active' => true]);
        $crawler = $this->client->request('GET', $this->generateEditFormUrl($activeEntity->getId()));

        // test dropdowns exist
        static::assertGreaterThanOrEqual(4, $crawler->filter('.action-group')->count());

        // test split button exists
        static::assertGreaterThan(0, $crawler->filter('.action-group button.dropdown-toggle-split')->count());

        // test dropdown with custom styling
        $customDropdowns = $crawler->filter('.action-group[data-test]');
        static::assertGreaterThan(0, $customDropdowns->count());
    }

    public function testActionGroupsInNewPage(): void
    {
        $crawler = $this->client->request('GET', $this->generateNewFormUrl());

        // test dropdowns exist
        static::assertGreaterThanOrEqual(3, $crawler->filter('.action-group')->count());

        // test dropdown with headers and dividers
        $dropdownsWithHeaders = $crawler->filter('.action-group')->reduce(static function ($node): bool {
            return $node->filter('.dropdown-header')->count() > 0;
        });
        static::assertGreaterThan(0, $dropdownsWithHeaders->count());
    }

    public function testDifferentActionTypesInActionGroups(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        $pageActions = $crawler->filter('.page-actions');
        $linkActions = $pageActions->filter('a.dropdown-item');
        static::assertGreaterThan(0, $linkActions->count());

        $hasValidLinks = false;
        $linkActions->each(static function ($link) use (&$hasValidLinks): void {
            $href = $link->attr('href');
            if ('#' === $href || 'http://localhost/admin/action-groups-entity/a-global-action' === $href) {
                $hasValidLinks = true;
            }
        });
        static::assertTrue($hasValidLinks, 'Should have valid action links');

        $formActions = $pageActions->filter('.dropdown-menu form');
        static::assertGreaterThan(0, $formActions->count());
    }

    public function testCssClassesInActionGroups(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        // test dropdown with custom classes
        $customDropdowns = $crawler->filter('.action-group[data-test="group-5"]');
        static::assertGreaterThan(0, $customDropdowns->count());

        $button = $customDropdowns->first()->filter('button.dropdown-toggle')->first();
        $buttonClass = $button->attr('class');
        // check that button has necessary classes
        static::assertStringContainsString('btn', $buttonClass);
        static::assertStringContainsString('dropdown-toggle', $buttonClass);
        // custom classes might be applied
        static::assertTrue(
            str_contains($buttonClass, 'custom-dropdown') || str_contains($buttonClass, 'additional-class'),
            'Button should have custom CSS classes'
        );

        // test action with custom classes inside dropdown
        $actionsWithCustomClasses = $crawler->filter('.dropdown-item.btn-primary, .dropdown-item.text-danger');
        if ($actionsWithCustomClasses->count() > 0) {
            static::assertGreaterThan(0, $actionsWithCustomClasses->count(), 'Should have actions with custom CSS classes');
        } else {
            // at least verify dropdown items exist
            static::assertGreaterThan(0, $crawler->filter('.dropdown-item')->count(), 'Should have dropdown items');
        }
    }

    public function testDefaultCssClassesOfActionsInActionGroups(): void
    {
        $entity = CategoryFactory::createOne(['active' => true]);
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        $splitDropdown = $crawler->filter('.action-group[data-action-group-name="group2global"]');
        static::assertCount(1, $splitDropdown->filter('.action-main_action[data-action-group-name-main-action]'), 'The main action should have the default CSS class');
        static::assertStringNotContainsString('action-main_action', $splitDropdown->filter('button.dropdown-toggle-split')->attr('class'), 'The split toggle should not have the default CSS class of the main action');
        static::assertCount(1, $splitDropdown->filter('.dropdown-menu .dropdown-item.action-action1'), 'Group items should have the default CSS class');
        static::assertCount(1, $splitDropdown->filter('.dropdown-menu .dropdown-item.action-action2'));

        $entityRow = $crawler->filter(sprintf('table.datagrid tbody tr[data-id="%d"]', $entity->getId()));
        $entitySplitSubmenu = $entityRow->filter('.dropdown-submenu')->reduce(static fn ($node): bool => $node->filter('.dropdown-toggle-split')->count() > 0);
        static::assertCount(1, $entitySplitSubmenu->filter('.dropdown-item.action-main_action'), 'The main action of entity groups should have the default CSS class');
        static::assertCount(1, $entitySplitSubmenu->filter('.dropdown-menu .dropdown-item.action-action1'), 'Entity group items should have the default CSS class');

        $mixedDropdown = $crawler->filter('.action-group[data-action-group-name="group4global "]');
        static::assertCount(1, $mixedDropdown->filter('.dropdown-menu .dropdown-item.action-button_action.btn-primary'));
    }

    public function testActionGroupsHtmlStructure(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        // test regular dropdown structure
        $regularDropdowns = $crawler->filter('.action-group')->reduce(static function ($node): bool {
            return 0 === $node->filter('button.dropdown-toggle-split')->count();
        });

        static::assertGreaterThan(0, $regularDropdowns->count());

        $regularDropdown = $regularDropdowns->first();
        static::assertCount(1, $regularDropdown->filter('button.dropdown-toggle'));
        static::assertSame('dropdown', $regularDropdown->filter('button.dropdown-toggle')->attr('data-bs-toggle'));
        static::assertSame('true', $regularDropdown->filter('button.dropdown-toggle')->attr('aria-haspopup'));
        static::assertCount(1, $regularDropdown->filter('.dropdown-menu'));

        // test split button structure
        $splitDropdowns = $crawler->filter('.action-group')->reduce(static function ($node): bool {
            return $node->filter('button.dropdown-toggle-split')->count() > 0;
        });

        static::assertGreaterThan(0, $splitDropdowns->count());

        $splitDropdown = $splitDropdowns->first();
        static::assertGreaterThan(0, $splitDropdown->filter('[data-action-group-name-main-action]')->count()); // Main action
        static::assertCount(1, $splitDropdown->filter('button.dropdown-toggle-split')); // Dropdown toggle
        static::assertSame('true', $splitDropdown->filter('button.dropdown-toggle-split')->attr('aria-haspopup'));
        static::assertCount(1, $splitDropdown->filter('.dropdown-menu'));
    }

    public function testActionGroupsWithInlineEntityActions(): void
    {
        $entity = CategoryFactory::createOne();

        $url = $this->generateIndexUrl(
            controllerFqcn: ActionGroupsInlineEntityCrudController::class,
        );
        $crawler = $this->client->request('GET', $url);

        $firstRow = $crawler->filter(sprintf('table.datagrid tbody tr[data-id="%d"]', $entity->getId()));
        static::assertCount(1, $firstRow, 'Should have the entity row');
        $inlineActions = $firstRow->filter('.actions:not(.actions-as-dropdown)');
        static::assertCount(1, $inlineActions, 'Actions should be displayed inline');

        $actionGroups = $firstRow->filter('.actions .action-group');
        static::assertGreaterThan(0, $actionGroups->count(), 'Should have action groups in inline actions');

        $firstGroup = $actionGroups->first();
        static::assertCount(1, $firstGroup->filter('button.dropdown-toggle'), 'Action group should have dropdown toggle');
        static::assertCount(1, $firstGroup->filter('.dropdown-menu'), 'Action group should have dropdown menu');
    }

    /**
     * The CSS that joins the main button and the dropdown toggle relies on this markup:
     * the main action is wrapped in a form, which is a child of the group and is
     * followed by the toggle.
     */
    public function testActionGroupsWithMainActionRenderedAsForm(): void
    {
        $entity = CategoryFactory::createOne();

        $crawler = $this->client->request('GET', $this->generateIndexUrl(controllerFqcn: ActionGroupsFormMainActionCrudController::class));

        $globalGroup = $crawler->filter('.global-actions .action-group[data-action-group-name="globalStatusGroup"]');
        static::assertCount(1, $globalGroup->filter('.btn-group > form[method="POST"] > button.btn[data-action-group-name-main-action]'));
        static::assertCount(1, $globalGroup->filter('.btn-group > form + button.btn.dropdown-toggle-split'));
        static::assertCount(1, $globalGroup->filter('.btn-group > form > input[type="hidden"][name="token"]'));

        $rowGroup = $crawler->filter(sprintf('tr[data-id="%d"] td.actions:not(.actions-as-dropdown) .action-group', $entity->getId()));
        static::assertCount(1, $rowGroup->filter('.btn-group > form[method="POST"] > button.btn[data-action-group-name-main-action]'));
        static::assertCount(1, $rowGroup->filter('.btn-group > form + button.btn.dropdown-toggle-split'));

        $crawler = $this->client->request('GET', $this->generateDetailUrl($entity->getId(), controllerFqcn: ActionGroupsFormMainActionCrudController::class));

        $detailGroup = $crawler->filter('.action-group[data-action-group-name="statusGroup"]');
        static::assertCount(1, $detailGroup->filter('.btn-group > form[method="POST"] > button.btn[data-action-group-name-main-action]'));
        static::assertCount(1, $detailGroup->filter('.btn-group > form + button.btn.dropdown-toggle-split'));
    }
}
