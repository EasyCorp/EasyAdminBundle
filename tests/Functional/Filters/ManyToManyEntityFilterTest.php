<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Filters;

use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Filters\BlogPostToManyEntityFilterCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\BlogPost;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\BlogPostFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use PHPUnit\Framework\Attributes\DataProvider;

final class ManyToManyEntityFilterTest extends FilterFunctionalTestCase
{
    /**
     * @var array<string, Category>
     */
    private array $categories = [];

    /**
     * @var array<string, BlogPost>
     */
    private array $blogPosts = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Category 1', 'Category 2', 'Category 3'] as $name) {
            $this->categories[$name] = CategoryFactory::createOne(['name' => $name]);
        }

        $relations = [
            'with 1 and 2' => ['Category 1', 'Category 2'],
            'with 2' => ['Category 2'],
            'with 1' => ['Category 1'],
            'with 2 and 3' => ['Category 2', 'Category 3'],
            'without categories' => [],
        ];
        foreach ($relations as $key => $categoryNames) {
            $this->blogPosts[$key] = BlogPostFactory::createOne([
                'categories' => array_map(fn (string $name): Category => $this->categories[$name], $categoryNames),
            ]);
        }
    }

    protected function getControllerFqcn(): string
    {
        return BlogPostToManyEntityFilterCrudController::class;
    }

    /**
     * @param list<string> $categoryNames
     * @param list<string> $expectedBlogPosts
     */
    #[DataProvider('filterByCategoriesProvider')]
    public function testFilterByCategories(string $comparison, array $categoryNames, array $expectedBlogPosts): void
    {
        $filter = ['comparison' => $comparison];
        if ([] !== $categoryNames) {
            $filter['value'] = array_map(fn (string $name): int => $this->categories[$name]->getId(), $categoryNames);
        }

        $this->client->request('GET', $this->generateFilteredIndexUrl(['categories' => $filter]));

        $this->assertFilteredCount(\count($expectedBlogPosts));
        $this->assertVisibleEntityIds(array_map(fn (string $key): int => $this->blogPosts[$key]->getId(), $expectedBlogPosts));
    }

    /**
     * @return iterable<string, array{string, list<string>, list<string>}>
     */
    public static function filterByCategoriesProvider(): iterable
    {
        yield 'is one category' => [ComparisonType::EQ, ['Category 1'], ['with 1 and 2', 'with 1']];
        yield 'is any of two categories' => [ComparisonType::EQ, ['Category 1', 'Category 3'], ['with 1 and 2', 'with 1', 'with 2 and 3']];
        yield 'is two categories of the same blog post' => [ComparisonType::EQ, ['Category 1', 'Category 2'], ['with 1 and 2', 'with 2', 'with 1', 'with 2 and 3']];
        yield 'is not one category' => [ComparisonType::NEQ, ['Category 1'], ['with 2', 'with 2 and 3', 'without categories']];
        yield 'is none of two categories' => [ComparisonType::NEQ, ['Category 1', 'Category 3'], ['with 2', 'without categories']];
        yield 'is not the category of a single blog post' => [ComparisonType::NEQ, ['Category 3'], ['with 1 and 2', 'with 2', 'with 1', 'without categories']];
        yield 'has no categories' => [ComparisonType::EQ, [], ['without categories']];
        yield 'has some category' => [ComparisonType::NEQ, [], ['with 1 and 2', 'with 2', 'with 1', 'with 2 and 3']];
    }
}
