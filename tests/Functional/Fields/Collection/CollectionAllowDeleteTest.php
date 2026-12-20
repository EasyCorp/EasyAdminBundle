<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Fields\Collection;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\NestedCrudForm\BlogPostWithUndeletableCategoriesCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic\FieldTestEntityUndeletableArrayCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\BlogPost;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Synthetic\FieldTestEntity;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\BlogPostFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\FieldTestEntityFactory;

/**
 * Tests that collections which don't allow deleting items still show the delete
 * button in the items added in the browser, until those items are saved.
 */
final class CollectionAllowDeleteTest extends AbstractCrudTestCase
{
    private const DELETE_BUTTON = '.field-collection-delete-button';

    protected function getControllerFqcn(): string
    {
        return BlogPostWithUndeletableCategoriesCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return DashboardController::class;
    }

    public function testSavedItemsCannotBeDeletedButNewItemsCan(): void
    {
        $blogPost = $this->createBlogPostWithTwoCategories();

        $crawler = $this->client->request('GET', $this->generateEditFormUrl($blogPost->getId()));
        static::assertResponseIsSuccessful();

        static::assertCount(2, $crawler->filter('.field-collection-item'));
        static::assertCount(0, $crawler->filter(self::DELETE_BUTTON));

        $collection = $crawler->filter('[data-ea-collection-field][data-prototype]');
        static::assertCount(1, $collection);
        static::assertSame('false', $collection->attr('data-allow-delete'));
        static::assertStringContainsString('field-collection-delete-button', $collection->attr('data-prototype'));
    }

    public function testNewItemsCanStillBeDeletedAfterAValidationError(): void
    {
        $blogPost = $this->createBlogPostWithTwoCategories();

        $crawler = $this->client->request('GET', $this->generateEditFormUrl($blogPost->getId()));
        $form = $crawler->filter('form[name="BlogPost"]')->form();
        $values = $form->getPhpValues();
        // simulate the JS "add entry" behavior with an item that fails validation (blank name)
        $values['BlogPost']['categories'][] = ['name' => '', 'slug' => 'category-3'];
        $crawler = $this->client->request($form->getMethod(), $form->getUri(), $values);

        static::assertResponseStatusCodeSame(422);
        $items = $crawler->filter('.field-collection-item');
        static::assertCount(3, $items);
        static::assertCount(1, $crawler->filter('.field-collection-item.is-invalid'));
        static::assertCount(0, $items->eq(0)->filter(self::DELETE_BUTTON));
        static::assertCount(0, $items->eq(1)->filter(self::DELETE_BUTTON));
        static::assertCount(1, $items->eq(2)->filter(self::DELETE_BUTTON));

        $this->entityManager->clear();
        static::assertCount(2, $this->entityManager->find(BlogPost::class, $blogPost->getId())->getCategories());
    }

    public function testArrayItemsFollowTheSameRules(): void
    {
        /** @var FieldTestEntity $entity */
        $entity = FieldTestEntityFactory::createOne(['arrayField' => ['Item 1', 'Item 2']]);

        $crawler = $this->client->request('GET', $this->generateEditFormUrl($entity->getId(), controllerFqcn: FieldTestEntityUndeletableArrayCrudController::class));
        static::assertResponseIsSuccessful();

        static::assertCount(2, $crawler->filter('.field-collection-item'));
        static::assertCount(0, $crawler->filter(self::DELETE_BUTTON));

        $collection = $crawler->filter('[data-ea-collection-field][data-prototype]');
        static::assertCount(1, $collection);
        static::assertStringContainsString('field-collection-delete-button', $collection->attr('data-prototype'));
    }

    private function createBlogPostWithTwoCategories(): BlogPost
    {
        return BlogPostFactory::createOne([
            'title' => 'Blog post 1',
            'categories' => [
                CategoryFactory::new(['name' => 'Category 1']),
                CategoryFactory::new(['name' => 'Category 2']),
            ],
        ]);
    }
}
