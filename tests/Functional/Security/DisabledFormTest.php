<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\BooleanSwitch\DisabledEditFormBuilderCategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\DisabledForm\DisabledFormCategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\SecuredDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Kernel;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpFoundation\Response;

/**
 * Symfony considers a disabled form submitted and valid without checking its CSRF
 * token or validating it, so the 'new' and 'edit' actions can't save anything with it.
 */
final class DisabledFormTest extends AbstractCrudTestCase
{
    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function getControllerFqcn(): string
    {
        return DisabledFormCategoryCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return SecuredDashboardController::class;
    }

    /**
     * @param array<string, mixed> $submittedData
     */
    #[TestWith([['Category' => ['name' => 'Category 1', 'slug' => 'category-1']]])]
    #[TestWith([['ea' => ['newForm' => ['btn' => Action::SAVE_AND_RETURN]]]])]
    public function testDisabledNewFormDoesNotCreateTheEntity(array $submittedData): void
    {
        $this->logIn('user');
        $this->client->request('POST', $this->generateNewFormUrl(), $submittedData);

        // the form is rendered again; saving the entity redirects to another page
        static::assertResponseStatusCodeSame(Response::HTTP_OK);
        static::assertSelectorExists('form[name="Category"] input[name="Category[name]"][disabled]');
        static::assertCount(0, $this->entityManager->getRepository(Category::class)->findAll());
    }

    /**
     * @param class-string         $controllerFqcn
     * @param array<string, mixed> $submittedData
     */
    #[TestWith([DisabledFormCategoryCrudController::class, ['Category' => ['name' => 'Category 2']]])]
    #[TestWith([DisabledFormCategoryCrudController::class, ['ea' => ['newForm' => ['btn' => Action::SAVE_AND_RETURN]]]])]
    #[TestWith([DisabledEditFormBuilderCategoryCrudController::class, ['Category' => ['name' => 'Category 2']]])]
    public function testDisabledEditFormDoesNotUpdateTheEntity(string $controllerFqcn, array $submittedData): void
    {
        $categoryId = CategoryFactory::createOne(['name' => 'Category 1'])->getId();

        $this->logIn('user');
        $this->client->request('POST', $this->generateEditFormUrl($categoryId, controllerFqcn: $controllerFqcn), $submittedData);

        // the form is rendered again; saving the entity redirects to another page
        static::assertResponseStatusCodeSame(Response::HTTP_OK);
        static::assertSelectorExists('form[name="Category"] input[name="Category[name]"][disabled]');
        $this->entityManager->clear();
        static::assertSame('Category 1', $this->entityManager->find(Category::class, $categoryId)->getName());
    }

    public function testEnabledFormIsStillValidatedAndSaved(): void
    {
        $this->logIn('admin');
        $this->client->request('POST', $this->generateNewFormUrl(), ['Category' => ['name' => 'Category 1', 'slug' => 'category-1']]);

        static::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        static::assertSelectorTextContains('.global-invalid-feedback', 'The CSRF token is invalid.');
        static::assertCount(0, $this->entityManager->getRepository(Category::class)->findAll());

        $this->client->request('GET', $this->generateNewFormUrl());
        $this->client->submitForm('Create', ['Category[name]' => 'Category 1', 'Category[slug]' => 'category-1']);

        static::assertResponseRedirects();
        $this->entityManager->clear();
        $categories = $this->entityManager->getRepository(Category::class)->findAll();
        static::assertCount(1, $categories);
        static::assertSame('Category 1', $categories[0]->getName());
    }

    private function logIn(string $username): void
    {
        $this->client->setServerParameters(['PHP_AUTH_USER' => $username, 'PHP_AUTH_PW' => '1234']);
    }
}
