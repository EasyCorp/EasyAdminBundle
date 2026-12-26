<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Customization\Crud\Templates;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\CustomizationApp\Controller\Crud\Templates\OverrideTemplateTestCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\CustomizationApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\CustomizationApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\CustomizationApp\Kernel;

/**
 * Tests for Crud::overrideTemplate() configuration method.
 */
final class OverrideTemplateTest extends AbstractCrudTestCase
{
    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function getControllerFqcn(): string
    {
        return OverrideTemplateTestCrudController::class;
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

    public function testOverrideTemplateConfiguration(): void
    {
        CategoryFactory::createMany(2);

        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        static::assertResponseIsSuccessful();

        // verify page renders correctly with template override
        $this->assertIndexPageEntityCount(2);

        // verify page structure exists
        static::assertSelectorExists('.content');

        // verify body element exists (template rendered)
        $body = $crawler->filter('body');
        static::assertNotNull($body);
        static::assertGreaterThan(0, $body->count());
    }

    public function testHtmlAttrBlockAddsAttributesToHtmlElement(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        static::assertResponseIsSuccessful();

        $html = $crawler->filter('html');
        static::assertSame('corporate', $html->attr('data-theme'));
        // the attributes added by the block don't replace the default ones
        static::assertNotEmpty($html->attr('lang'));
        static::assertSame('ltr', $html->attr('dir'));
        static::assertSame('false', $html->attr('data-turbo'));
    }
}
