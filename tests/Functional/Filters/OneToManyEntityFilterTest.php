<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Filters;

use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Filters\UserToManyEntityFilterCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\BlogPostFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\UserFactory;

final class OneToManyEntityFilterTest extends FilterFunctionalTestCase
{
    protected function getControllerFqcn(): string
    {
        return UserToManyEntityFilterCrudController::class;
    }

    public function testNotEqualExcludesEntitiesWithOtherRelatedEntities(): void
    {
        $authorOfTwo = UserFactory::createOne(['name' => 'User 1']);
        $authorOfOne = UserFactory::createOne(['name' => 'User 2']);
        $authorOfNone = UserFactory::createOne(['name' => 'User 3']);

        $excludedBlogPost = BlogPostFactory::createOne(['title' => 'BlogPost 1', 'author' => $authorOfTwo]);
        BlogPostFactory::createOne(['title' => 'BlogPost 2', 'author' => $authorOfTwo]);
        BlogPostFactory::createOne(['title' => 'BlogPost 3', 'author' => $authorOfOne]);

        $this->client->request('GET', $this->generateFilteredIndexUrl([
            'blogPosts' => [
                'comparison' => ComparisonType::NEQ,
                'value' => [$excludedBlogPost->getId()],
            ],
        ]));

        $expectedIds = [$authorOfOne->getId(), $authorOfNone->getId()];
        $this->assertFilteredCount(\count($expectedIds));
        $this->assertVisibleEntityIds($expectedIds);
    }

    public function testNotEqualOnNestedToManyAssociation(): void
    {
        $categoryOfTwo = CategoryFactory::createOne(['name' => 'Category 1']);
        $categoryOfOne = CategoryFactory::createOne(['name' => 'Category 2']);
        $categoryOfNone = CategoryFactory::createOne(['name' => 'Category 3']);

        $author = UserFactory::createOne(['name' => 'User 1']);
        $excludedBlogPost = BlogPostFactory::createOne(['title' => 'BlogPost 1', 'author' => $author, 'categories' => [$categoryOfTwo]]);
        BlogPostFactory::createOne(['title' => 'BlogPost 2', 'author' => $author, 'categories' => [$categoryOfTwo, $categoryOfOne]]);

        UserFactory::createOne(['name' => 'User 2', 'favoriteCategory' => $categoryOfTwo]);
        $expectedIds = [
            $author->getId(),
            UserFactory::createOne(['name' => 'User 3', 'favoriteCategory' => $categoryOfOne])->getId(),
            UserFactory::createOne(['name' => 'User 4', 'favoriteCategory' => $categoryOfNone])->getId(),
        ];

        $this->client->request('GET', $this->generateFilteredIndexUrl([
            'favoriteCategory:blogPosts' => [
                'comparison' => ComparisonType::NEQ,
                'value' => [$excludedBlogPost->getId()],
            ],
        ]));

        $this->assertFilteredCount(\count($expectedIds));
        $this->assertVisibleEntityIds($expectedIds);
    }
}
