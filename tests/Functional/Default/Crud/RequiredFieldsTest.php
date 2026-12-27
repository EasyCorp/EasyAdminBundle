<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Default\Crud;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\BlogPostCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\BlogPostFactory;

/**
 * The 'required' HTML attribute is only valid in form controls.
 */
final class RequiredFieldsTest extends AbstractCrudTestCase
{
    protected function getControllerFqcn(): string
    {
        return BlogPostCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return DashboardController::class;
    }

    public function testIndexCellsDoNotHaveTheRequiredAttribute(): void
    {
        BlogPostFactory::createOne();

        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        static::assertResponseIsSuccessful();
        static::assertCount(1, $crawler->filter('td[data-column="title"]'));
        static::assertCount(0, $crawler->filter('td[required]'));
    }

    public function testDetailFieldsDoNotHaveTheRequiredAttribute(): void
    {
        $blogPost = BlogPostFactory::createOne();

        $crawler = $this->client->request('GET', $this->generateDetailUrl($blogPost->getId()));

        static::assertResponseIsSuccessful();
        static::assertGreaterThan(0, $crawler->filter('.field-group')->count());
        static::assertCount(0, $crawler->filter('.field-group[required]'));
    }

    public function testFormControlsKeepTheRequiredAttribute(): void
    {
        $blogPost = BlogPostFactory::createOne();

        $crawler = $this->client->request('GET', $this->generateEditFormUrl($blogPost->getId()));

        static::assertResponseIsSuccessful();
        static::assertCount(1, $crawler->filter('input[name="BlogPost[title]"][required]'));
    }
}
