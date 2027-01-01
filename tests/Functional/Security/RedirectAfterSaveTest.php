<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\RedirectAfterSave\IndexAndDetailDeniedCategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\RedirectAfterSave\IndexDeniedCategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\SecuredDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Kernel;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * The 'save and return' button goes back to the index page, but users who can't access
 * it (e.g. users who can edit their own profile but not list all users) are sent to the
 * first page of the saved entity they can access instead.
 */
final class RedirectAfterSaveTest extends AbstractCrudTestCase
{
    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function getControllerFqcn(): string
    {
        return IndexDeniedCategoryCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return SecuredDashboardController::class;
    }

    /**
     * @param class-string $controllerFqcn
     */
    #[TestWith(['admin', IndexDeniedCategoryCrudController::class, Action::INDEX])]
    #[TestWith(['user', IndexDeniedCategoryCrudController::class, Action::DETAIL])]
    #[TestWith(['user', IndexAndDetailDeniedCategoryCrudController::class, Action::EDIT])]
    public function testSaveAndReturnAfterEdit(string $username, string $controllerFqcn, string $expectedAction): void
    {
        $categoryId = CategoryFactory::createOne(['name' => 'Category 1', 'slug' => 'category-1'])->getId();

        $this->logIn($username);
        $this->submitWithSaveAndReturn($this->generateEditFormUrl($categoryId, controllerFqcn: $controllerFqcn), ['name' => 'Category 2']);

        static::assertResponseRedirects($this->getExpectedUrl($expectedAction, $categoryId, $controllerFqcn));
        $this->client->followRedirect();
        static::assertResponseIsSuccessful();
        $this->entityManager->clear();
        static::assertSame('Category 2', $this->entityManager->find(Category::class, $categoryId)->getName());
    }

    /**
     * @param class-string $controllerFqcn
     */
    #[TestWith(['admin', IndexDeniedCategoryCrudController::class, Action::INDEX])]
    #[TestWith(['user', IndexDeniedCategoryCrudController::class, Action::DETAIL])]
    #[TestWith(['user', IndexAndDetailDeniedCategoryCrudController::class, Action::EDIT])]
    public function testSaveAndReturnAfterNew(string $username, string $controllerFqcn, string $expectedAction): void
    {
        $this->logIn($username);
        $this->submitWithSaveAndReturn($this->generateNewFormUrl(controllerFqcn: $controllerFqcn), ['name' => 'Category 1', 'slug' => 'category-1']);

        $categories = $this->entityManager->getRepository(Category::class)->findAll();
        static::assertCount(1, $categories);
        static::assertResponseRedirects($this->getExpectedUrl($expectedAction, $categories[0]->getId(), $controllerFqcn));
        $this->client->followRedirect();
        static::assertResponseIsSuccessful();
    }

    /**
     * @param array<string, string> $categoryValues
     */
    private function submitWithSaveAndReturn(string $formUrl, array $categoryValues): void
    {
        $form = $this->client->request('GET', $formUrl)->filter($this->getEntityFormSelector())->form();
        $formValues = $form->getPhpValues();
        $formValues['Category'] = [...$formValues['Category'], ...$categoryValues];
        $formValues['ea']['newForm']['btn'] = Action::SAVE_AND_RETURN;

        $this->client->request($form->getMethod(), $form->getUri(), $formValues);
    }

    /**
     * @param class-string $controllerFqcn
     */
    private function getExpectedUrl(string $action, int $categoryId, string $controllerFqcn): string
    {
        return match ($action) {
            Action::INDEX => $this->generateIndexUrl(controllerFqcn: $controllerFqcn),
            Action::DETAIL => $this->generateDetailUrl($categoryId, controllerFqcn: $controllerFqcn),
            default => $this->generateEditFormUrl($categoryId, controllerFqcn: $controllerFqcn),
        };
    }

    private function logIn(string $username): void
    {
        $this->client->setServerParameters(['PHP_AUTH_USER' => $username, 'PHP_AUTH_PW' => '1234']);
    }
}
