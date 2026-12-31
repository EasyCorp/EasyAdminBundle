<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Customization\Crud\Formatting;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\CustomizationApp\Controller\Crud\Formatting\CurrencyTestCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\CustomizationApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\CustomizationApp\Entity\BlogPost;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\CustomizationApp\Factory\BlogPostFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\CustomizationApp\Kernel;
use Money\Money;

/**
 * Tests for Crud::setCurrency() configuration method.
 */
final class CurrencyTest extends AbstractCrudTestCase
{
    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function getControllerFqcn(): string
    {
        return CurrencyTestCrudController::class;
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

    public function testCurrencySetInDashboard(): void
    {
        $entity = BlogPostFactory::createOne(['views' => 1250]);

        $this->client->request('GET', $this->generateIndexUrl());
        static::assertResponseIsSuccessful();
        static::assertSelectorTextSame($this->getIndexEntityRowSelector($entity->getId()).' td[data-column="views"]', '£12.50');

        $this->client->request('GET', $this->generateNewFormUrl());
        static::assertResponseIsSuccessful();
        // Symfony's MoneyType uses EUR by default, so test a different currency
        $addons = $this->client->getCrawler()->filter('.field-money .ea-input-addon');
        static::assertSame(['£', '£'], $addons->each(static fn ($addon): string => $addon->text()));
    }

    public function testNewMoneyObjectUsesCurrencySetInDashboard(): void
    {
        $this->client->request('GET', $this->generateNewFormUrl());
        $this->client->submitForm('Create', [
            'BlogPost[title]' => 'Post with price',
            'BlogPost[price]' => '12.50',
        ]);
        static::assertResponseIsSuccessful();

        $this->entityManager->clear();
        $blogPost = $this->entityManager->getRepository(BlogPost::class)->findOneBy(['title' => 'Post with price']);
        static::assertInstanceOf(BlogPost::class, $blogPost);
        static::assertEquals(Money::GBP('1250'), $blogPost->getPrice());
    }
}
