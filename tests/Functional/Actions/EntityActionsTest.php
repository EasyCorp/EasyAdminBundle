<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Actions;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Actions\ActionGroupsFormMainActionCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Actions\EntityActionsCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\BlogPostFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Tests for entity action features including displayIf(), custom actions,
 * render modes, and HTML attributes.
 */
final class EntityActionsTest extends AbstractCrudTestCase
{
    protected function getControllerFqcn(): string
    {
        return EntityActionsCrudController::class;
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

    public function testDisplayIfShowsActivateForInactiveEntity(): void
    {
        // entities in the opposite state share the page, to check that displayIf() runs per entity
        CategoryFactory::createOne(['active' => true]);
        $inactiveEntity = CategoryFactory::createOne(['active' => false]);

        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        $row = $crawler->filter(sprintf('tr[data-id="%s"]', $inactiveEntity->getId()));
        static::assertCount(1, $row, 'Entity row should exist');

        // Activate action should be visible for inactive entities
        $activateAction = $row->filter('a[data-action-name="activate"]');
        static::assertCount(1, $activateAction, 'Activate action should be visible for inactive entity');

        // Deactivate action should NOT be visible for inactive entities
        $deactivateAction = $row->filter('a[data-action-name="deactivate"]');
        static::assertCount(0, $deactivateAction, 'Deactivate action should not be visible for inactive entity');
    }

    public function testDisplayIfShowsDeactivateForActiveEntity(): void
    {
        CategoryFactory::createOne(['active' => false]);
        $activeEntity = CategoryFactory::createOne(['active' => true]);

        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        $row = $crawler->filter(sprintf('tr[data-id="%s"]', $activeEntity->getId()));
        static::assertCount(1, $row, 'Entity row should exist');

        // Deactivate action should be visible for active entities
        $deactivateAction = $row->filter('a[data-action-name="deactivate"]');
        static::assertCount(1, $deactivateAction, 'Deactivate action should be visible for active entity');

        // Activate action should NOT be visible for active entities
        $activateAction = $row->filter('a[data-action-name="activate"]');
        static::assertCount(0, $activateAction, 'Activate action should not be visible for active entity');
    }

    public function testDisplayIfHidesDeleteForNonDeletableEntity(): void
    {
        CategoryFactory::createOne();
        $nonDeletableEntity = CategoryFactory::createOne(['blogPosts' => [BlogPostFactory::createOne()]]);

        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        $row = $crawler->filter(sprintf('tr[data-id="%s"]', $nonDeletableEntity->getId()));
        static::assertCount(1, $row, 'Entity row should exist');

        // Delete action should NOT be visible for non-deletable entities
        $deleteAction = $row->filter('a[data-action-name="delete"]');
        static::assertCount(0, $deleteAction, 'Delete action should not be visible for non-deletable entity');
    }

    public function testDisplayIfShowsDeleteForDeletableEntity(): void
    {
        CategoryFactory::createOne(['blogPosts' => [BlogPostFactory::createOne()]]);
        $deletableEntity = CategoryFactory::createOne();

        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        $row = $crawler->filter(sprintf('tr[data-id="%s"]', $deletableEntity->getId()));
        static::assertCount(1, $row, 'Entity row should exist');

        // Delete action should be visible for deletable entities
        $deleteAction = $row->filter('a[data-action-name="delete"]');
        static::assertCount(1, $deleteAction, 'Delete action should be visible for deletable entity');
    }

    public function testDisplayIfWorksOnDetailPage(): void
    {
        $activeEntity = CategoryFactory::createOne(['active' => true]);
        $inactiveNonDeletableEntity = CategoryFactory::createOne(['active' => false, 'blogPosts' => [BlogPostFactory::createOne()]]);

        $crawler = $this->client->request('GET', $this->generateDetailUrl($activeEntity->getId()));

        // Deactivate should be visible (entity is active)
        $deactivateAction = $crawler->filter('a[data-action-name="deactivate"]');
        static::assertCount(1, $deactivateAction, 'Deactivate action should be visible on detail page for active entity');

        // Activate should NOT be visible (entity is already active)
        $activateAction = $crawler->filter('a[data-action-name="activate"]');
        static::assertCount(0, $activateAction, 'Activate action should not be visible on detail page for active entity');

        // Delete should be visible (entity is deletable)
        $deleteAction = $crawler->filter('a[data-action-name="delete"]');
        static::assertCount(1, $deleteAction, 'Delete action should be visible on detail page for deletable entity');

        $crawler = $this->client->request('GET', $this->generateDetailUrl($inactiveNonDeletableEntity->getId()));

        // Activate should be visible (entity is inactive)
        $activateAction = $crawler->filter('a[data-action-name="activate"]');
        static::assertCount(1, $activateAction, 'Activate action should be visible on detail page for inactive entity');

        // Deactivate should NOT be visible (entity is inactive)
        $deactivateAction = $crawler->filter('a[data-action-name="deactivate"]');
        static::assertCount(0, $deactivateAction, 'Deactivate action should not be visible on detail page for inactive entity');

        // Delete should NOT be visible (entity is not deletable)
        $deleteAction = $crawler->filter('a[data-action-name="delete"]');
        static::assertCount(0, $deleteAction, 'Delete action should not be visible on detail page for non-deletable entity');
    }

    public function testActivateEntityAction(): void
    {
        $inactiveEntity = CategoryFactory::createOne(['name' => 'Category 1', 'active' => false]);

        $entityId = $inactiveEntity->getId();
        $entityName = $inactiveEntity->getName();

        // Navigate to index page and click activate
        $crawler = $this->client->request('GET', $this->generateIndexUrl());
        $row = $crawler->filter(sprintf('tr[data-id="%s"]', $entityId));
        $activateLink = $row->filter('a[data-action-name="activate"]')->link();
        $this->client->click($activateLink);

        // Verify the entity was activated
        $this->entityManager->clear();
        $updatedEntity = $this->entityManager->getRepository(Category::class)->find($entityId);
        $this->assertInstanceOf(Category::class, $updatedEntity);
        static::assertTrue($updatedEntity->isActive(), 'Entity should be active after clicking activate action');

        // verify flash message is shown; this action uses the structured flash message
        // format, so the alert must display the custom title and icon too
        $crawler = $this->client->getCrawler();
        $flashMessage = $crawler->filter('.alert-success');
        static::assertStringContainsString(
            sprintf('Entity "%s" has been activated.', $entityName),
            $flashMessage->filter('.alert-description')->text()
        );
        static::assertSame('Activation', $flashMessage->filter('.alert-title')->text());
        static::assertCount(1, $flashMessage->filter('.alert-icon'));
    }

    public function testDeactivateEntityAction(): void
    {
        $activeEntity = CategoryFactory::createOne(['name' => 'Category 1', 'active' => true]);

        $entityId = $activeEntity->getId();
        $entityName = $activeEntity->getName();

        // Navigate to index page and click deactivate
        $crawler = $this->client->request('GET', $this->generateIndexUrl());
        $row = $crawler->filter(sprintf('tr[data-id="%s"]', $entityId));
        $deactivateLink = $row->filter('a[data-action-name="deactivate"]')->link();
        $this->client->click($deactivateLink);

        // Verify the entity was deactivated
        $this->entityManager->clear();
        $updatedEntity = $this->entityManager->getRepository(Category::class)->find($entityId);
        $this->assertInstanceOf(Category::class, $updatedEntity);
        static::assertFalse($updatedEntity->isActive(), 'Entity should be inactive after clicking deactivate action');

        // Verify flash message is shown
        $crawler = $this->client->getCrawler();
        static::assertStringContainsString(
            sprintf('Entity "%s" has been deactivated.', $entityName),
            $crawler->filter('.alert-success')->text()
        );
    }

    public function testActivateActionFromDetailPage(): void
    {
        $inactiveEntity = CategoryFactory::createOne(['name' => 'Category 1', 'active' => false]);

        $entityId = $inactiveEntity->getId();
        $entityName = $inactiveEntity->getName();

        // Navigate to detail page and click activate
        $crawler = $this->client->request('GET', $this->generateDetailUrl($entityId));
        $activateLink = $crawler->filter('a[data-action-name="activate"]')->link();
        $this->client->click($activateLink);

        // Verify the entity was activated
        $this->entityManager->clear();
        $updatedEntity = $this->entityManager->getRepository(Category::class)->find($entityId);
        $this->assertInstanceOf(Category::class, $updatedEntity);
        static::assertTrue($updatedEntity->isActive(), 'Entity should be active after clicking activate action from detail page');

        // Verify flash message
        $crawler = $this->client->getCrawler();
        static::assertStringContainsString(
            sprintf('Entity "%s" has been activated.', $entityName),
            $crawler->filter('.alert-success')->text()
        );
    }

    public function testDeactivateActionFromDetailPage(): void
    {
        $activeEntity = CategoryFactory::createOne(['name' => 'Category 1', 'active' => true]);

        $entityId = $activeEntity->getId();
        $entityName = $activeEntity->getName();

        // Navigate to detail page and click deactivate
        $crawler = $this->client->request('GET', $this->generateDetailUrl($entityId));
        $deactivateLink = $crawler->filter('a[data-action-name="deactivate"]')->link();
        $this->client->click($deactivateLink);

        // Verify the entity was deactivated
        $this->entityManager->clear();
        $updatedEntity = $this->entityManager->getRepository(Category::class)->find($entityId);
        $this->assertInstanceOf(Category::class, $updatedEntity);
        static::assertFalse($updatedEntity->isActive(), 'Entity should be inactive after clicking deactivate action from detail page');

        // Verify flash message
        $crawler = $this->client->getCrawler();
        static::assertStringContainsString(
            sprintf('Entity "%s" has been deactivated.', $entityName),
            $crawler->filter('.alert-success')->text()
        );
    }

    public function testRenderAsButtonCreatesButtonElement(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        // Check for button action in the global actions area
        $buttonAction = $crawler->filter('.global-actions button[data-action-name="buttonAction"]');
        static::assertCount(1, $buttonAction, 'Button action should be rendered as a <button> element in global actions');
    }

    public function testRenderAsLinkCreatesAnchorElement(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        // Check that link action is rendered as <a> element in global actions
        $linkAction = $crawler->filter('.global-actions a[data-action-name="linkAction"]');
        static::assertCount(1, $linkAction, 'Link action should be rendered as an <a> element in global actions');
    }

    public function testRenderAsFormCreatesFormElement(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        // Check that form action is rendered inside a <form> element in global actions
        $formAction = $crawler->filter('.global-actions form.action-formAction');
        static::assertCount(1, $formAction, 'Form action should be rendered inside a <form> element in global actions');

        // Verify the form uses POST method
        static::assertSame('POST', $formAction->first()->attr('method'), 'Form action should use POST method');

        // Verify the form includes a CSRF token to validate in the action
        $tokenInput = $formAction->filter('input[type="hidden"][name="token"]');
        static::assertCount(1, $tokenInput, 'Form action should include a hidden CSRF token field');
        static::assertNotEmpty($tokenInput->attr('value'), 'The CSRF token of the form action should not be empty');
    }

    public function testRenderAsFormInDropdownCreatesHiddenForm(): void
    {
        $entity = CategoryFactory::createOne();

        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        $row = $crawler->filter(sprintf('tr[data-id="%s"]', $entity->getId()));
        static::assertCount(1, $row, 'Entity row should exist');

        // The dropdown should contain a link for the entityFormAction
        // and somewhere a form element (may be inside <li> before the <a>)
        $dropdownItem = $row->filter('[data-action-name="entityFormAction"]');
        static::assertCount(1, $dropdownItem, 'Entity form action should exist in dropdown');

        // For renderAsForm() in dropdowns, a hidden form is created alongside the link
        // The form is inside the same <li> element
        $parentLi = $dropdownItem->closest('li');
        $this->assertInstanceOf(Crawler::class, $parentLi);
        $hiddenForm = $parentLi->filter('form');
        static::assertCount(1, $hiddenForm, 'Hidden form should exist for dropdown action with renderAsForm()');
        static::assertSame('POST', $hiddenForm->attr('method'), 'Hidden form should use POST method');

        // Verify the hidden form includes a CSRF token to validate in the action
        $tokenInput = $hiddenForm->filter('input[type="hidden"][name="token"]');
        static::assertCount(1, $tokenInput, 'Hidden form should include a hidden CSRF token field');
        static::assertNotEmpty($tokenInput->attr('value'), 'The CSRF token of the hidden form should not be empty');
    }

    #[DataProvider('provideRenderAsFormCsrfTokens')]
    public function testRenderAsFormCsrfTokenIsValidatedByTheAction(?string $invalidCsrfToken, bool $actionIsExpectedToSucceed): void
    {
        $inactiveEntity = CategoryFactory::createOne(['name' => 'Category 1', 'active' => false]);
        $entityId = $inactiveEntity->getId();

        $crawler = $this->client->request('GET', $this->generateIndexUrl());
        $row = $crawler->filter(sprintf('tr[data-id="%s"]', $entityId));
        $actionItem = $row->filter('[data-action-name="csrfProtectedActivate"]');
        static::assertCount(1, $actionItem, 'CSRF-protected action should exist in the dropdown');

        $form = $actionItem->closest('li')->filter('form')->form();
        if (null !== $invalidCsrfToken) {
            $form['token'] = $invalidCsrfToken;
        }
        $this->client->submit($form);

        $this->entityManager->clear();
        $updatedEntity = $this->entityManager->getRepository(Category::class)->find($entityId);
        $this->assertInstanceOf(Category::class, $updatedEntity);

        if ($actionIsExpectedToSucceed) {
            static::assertResponseIsSuccessful();
            static::assertTrue($updatedEntity->isActive(), 'The action should be executed when the CSRF token is valid');
        } else {
            static::assertResponseStatusCodeSame(403);
            static::assertFalse($updatedEntity->isActive(), 'The action should not be executed when the CSRF token is invalid');
        }
    }

    public function testRenderAsFormCsrfTokenOfAnotherCrudControllerIsRejected(): void
    {
        $inactiveEntity = CategoryFactory::createOne(['name' => 'Category 1', 'active' => false]);
        $entityId = $inactiveEntity->getId();

        // a valid token of the same session, but printed by another CRUD controller
        $otherCrudControllerUrl = $this->adminUrlGenerator->setDashboard(DashboardController::class)->setController(ActionGroupsFormMainActionCrudController::class)->setAction(Action::INDEX)->generateUrl();
        $otherCrudControllerCrawler = $this->client->request('GET', $otherCrudControllerUrl);
        $otherCrudControllerToken = $otherCrudControllerCrawler->filter('.global-actions form input[name="token"]')->attr('value');
        static::assertNotEmpty($otherCrudControllerToken, 'The other CRUD controller should render a CSRF token');

        $crawler = $this->client->request('GET', $this->generateIndexUrl());
        $actionItem = $crawler->filter(sprintf('tr[data-id="%s"]', $entityId))->filter('[data-action-name="csrfProtectedActivate"]');
        $form = $actionItem->closest('li')->filter('form')->form();
        $form['token'] = $otherCrudControllerToken;
        $this->client->submit($form);

        $this->entityManager->clear();
        $updatedEntity = $this->entityManager->getRepository(Category::class)->find($entityId);
        $this->assertInstanceOf(Category::class, $updatedEntity);

        static::assertResponseStatusCodeSame(403);
        static::assertFalse($updatedEntity->isActive(), 'The action should not be executed with the CSRF token of another CRUD controller');
    }

    public static function provideRenderAsFormCsrfTokens(): \Generator
    {
        yield 'empty CSRF token' => ['', false];
        yield 'invalid CSRF token' => ['123abc', false];
        yield 'valid CSRF token' => [null, true];
    }

    public function testSetHtmlAttributesOnAction(): void
    {
        $entity = CategoryFactory::createOne();

        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        $row = $crawler->filter(sprintf('tr[data-id="%s"]', $entity->getId()));
        static::assertCount(1, $row, 'Entity row should exist');
        $attrAction = $row->filter('[data-action-name="attrAction"]')->first();
        static::assertCount(1, $attrAction, 'Action with HTML attributes should exist');

        // Verify custom attributes are present
        static::assertSame('value', $attrAction->attr('data-test'), 'Custom data-test attribute should be set');
        static::assertSame('Custom label', $attrAction->attr('aria-label'), 'Custom aria-label attribute should be set');
    }

    public function testActionWithIconOnly(): void
    {
        $entity = CategoryFactory::createOne();

        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        $row = $crawler->filter(sprintf('tr[data-id="%s"]', $entity->getId()));
        static::assertCount(1, $row, 'Entity row should exist');
        $iconOnlyAction = $row->filter('[data-action-name="iconOnly"]')->first();
        static::assertCount(1, $iconOnlyAction, 'Icon-only action should exist');

        // Verify icon is present (the icon uses the <twig:ea:Icon> component)
        $icon = $iconOnlyAction->filter('.fa-cog, [class*="fa-cog"]');
        static::assertGreaterThanOrEqual(1, $icon->count(), 'Icon should be present in icon-only action');
    }

    public function testSetTemplatePathRendersCustomTemplate(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        // Check for element with custom template marker in global actions
        $customTemplateAction = $crawler->filter('.global-actions .custom-template[data-custom-action="true"]');
        static::assertCount(1, $customTemplateAction, 'Action with custom template should render with custom-template class');
    }
}
