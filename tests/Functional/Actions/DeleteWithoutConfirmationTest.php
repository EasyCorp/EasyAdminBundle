<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Actions;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Actions\CustomDeleteLinkCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Actions\DeleteWithoutConfirmationCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Actions\DeleteWithoutConfirmationInlineCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;

final class DeleteWithoutConfirmationTest extends AbstractCrudTestCase
{
    protected function getControllerFqcn(): string
    {
        return DeleteWithoutConfirmationCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return DashboardController::class;
    }

    #[TestWith([DeleteWithoutConfirmationCrudController::class])]
    #[TestWith([DeleteWithoutConfirmationInlineCrudController::class])]
    public function testDeleteFromIndexPage(string $controllerFqcn): void
    {
        $categoryId = CategoryFactory::createOne(['name' => 'Category 1'])->getId();

        $crawler = $this->client->request('GET', $this->generateIndexUrl(controllerFqcn: $controllerFqcn));

        $this->assertActionDeletesWithoutConfirmation($crawler, sprintf('tr[data-id="%s"] [data-action-name="delete"]', $categoryId), $categoryId);
    }

    public function testDeleteFromDetailPage(): void
    {
        $categoryId = CategoryFactory::createOne()->getId();

        $crawler = $this->client->request('GET', $this->generateDetailUrl($categoryId));

        $this->assertActionDeletesWithoutConfirmation($crawler, '[data-action-name="delete"]', $categoryId);
    }

    #[TestWith([DeleteWithoutConfirmationCrudController::class])]
    #[TestWith([DeleteWithoutConfirmationInlineCrudController::class])]
    public function testRowsThatAskConfirmationKeepTheModal(string $controllerFqcn): void
    {
        $category = CategoryFactory::createOne(['name' => 'Ask confirmation']);
        $otherCategory = CategoryFactory::createOne(['name' => 'Category 1']);

        $crawler = $this->client->request('GET', $this->generateIndexUrl(controllerFqcn: $controllerFqcn));

        $action = $crawler->filter(sprintf('tr[data-id="%s"] [data-action-name="delete"]', $category->getId()));
        static::assertCount(1, $action);
        static::assertSame('#modal-action-confirmation', $action->attr('data-bs-target'));
        static::assertNull($action->attr('data-action-no-confirm'));

        $otherAction = $crawler->filter(sprintf('tr[data-id="%s"] [data-action-name="delete"]', $otherCategory->getId()));
        static::assertCount(1, $otherAction);
        static::assertNull($otherAction->attr('data-bs-target'));
        static::assertSame('true', $otherAction->attr('data-action-no-confirm'));
    }

    #[TestWith([Action::INDEX, '/custom-delete'])]
    #[TestWith([Action::DETAIL, '/admin?routeName=non_admin_page'])]
    #[TestWith([Action::EDIT, '/soft-delete'])]
    public function testDeleteActionThatLinksElsewhereIsStillARegularLink(string $pageName, string $expectedUrlSuffix): void
    {
        $categoryId = CategoryFactory::createOne()->getId();

        $crawler = $this->client->request('GET', $this->getCrudUrl($pageName, Action::INDEX === $pageName ? null : $categoryId, controllerFqcn: CustomDeleteLinkCrudController::class));

        $action = $crawler->filter('[data-action-name="delete"]');
        static::assertCount(1, $action);
        static::assertStringEndsWith($expectedUrlSuffix, $action->attr('href'));
        static::assertNull($action->attr('data-action-no-confirm'));
    }

    private function assertActionDeletesWithoutConfirmation(Crawler $crawler, string $actionSelector, int $categoryId): void
    {
        $action = $crawler->filter($actionSelector);
        static::assertCount(1, $action);
        static::assertSame('true', $action->attr('data-action-no-confirm'));
        static::assertNull($action->attr('data-action-confirmation'));
        static::assertNull($action->attr('data-bs-toggle'));

        $this->client->request('POST', $action->attr('formaction'), [
            'token' => $crawler->filter('form#action-confirmation-form input[name="token"]')->attr('value'),
        ]);

        static::assertResponseRedirects();
        $this->entityManager->clear();
        static::assertNull($this->entityManager->find(Category::class, $categoryId));
    }
}
