<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Fields;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\GenericFields\GenericFieldsCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\BlogPostFactory;

final class GenericFieldTest extends AbstractCrudTestCase
{
    protected function getControllerFqcn(): string
    {
        return GenericFieldsCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return DashboardController::class;
    }

    public function testOptionsAreAppliedOnIndexPage(): void
    {
        BlogPostFactory::createOne(['title' => 'Title 1', 'slug' => 'slug-1']);

        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        static::assertResponseIsSuccessful();
        static::assertSame('Title 1', $crawler->filter('td[data-column="title"][data-foo="bar"]')->text());
        static::assertCount(1, $crawler->filter('td[data-column="slug"] a[href="mailto:slug-1"]'));
    }

    public function testOptionsAreAppliedOnDetailPage(): void
    {
        $blogPost = BlogPostFactory::createOne(['title' => 'Title 1', 'slug' => 'slug-1']);

        $crawler = $this->client->request('GET', $this->generateDetailUrl($blogPost->getId()));

        static::assertResponseIsSuccessful();
        static::assertStringContainsString('Title 1', $crawler->filter('.field-group[data-foo="bar"]')->text());
        static::assertCount(1, $crawler->filter('.field-group a[href="mailto:slug-1"]'));
    }
}
