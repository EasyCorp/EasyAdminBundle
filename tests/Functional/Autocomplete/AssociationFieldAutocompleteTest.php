<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Autocomplete;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\CategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic\FilterTestEntityCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic\UidRelationTestEntityCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Synthetic\UidRelationTestEntity;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\UidRelationTestEntityFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\UuidTestEntityFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Autocomplete\Fixtures\ConstructorSpy;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;

final class AssociationFieldAutocompleteTest extends AbstractCrudTestCase
{
    /**
     * @var list<Category>
     */
    private array $categories = [];

    protected function getControllerFqcn(): string
    {
        return FilterTestEntityCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return DashboardController::class;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->followRedirects();

        // the default slug ('Category 12 slug') could also match the searched names
        $this->categories = CategoryFactory::createSequence([
            ['name' => 'Category 1', 'slug' => 'category-1'],
            ['name' => 'Category 2', 'slug' => 'category-2'],
            ['name' => 'Category 3', 'slug' => 'category-3'],
        ]);
    }

    public function testAutocompleteReturnsJsonWithCorrectStructure(): void
    {
        $autocompleteUrl = $this->generateAutocompleteUrl();

        $this->client->request('GET', $autocompleteUrl);
        $response = $this->client->getResponse();

        static::assertTrue($response->isSuccessful(), sprintf(
            'Autocomplete request should be successful. Got status %d. URL: %s',
            $response->getStatusCode(),
            $autocompleteUrl
        ));
        static::assertSame('application/json', $response->headers->get('Content-Type'));

        $data = json_decode($response->getContent(), true);
        static::assertIsArray($data, 'Response should be valid JSON');

        // the response should always have a next_page key (may be null)
        static::assertArrayHasKey('next_page', $data, 'Response should contain next_page key');

        static::assertCount(3, $data['results']);
        $firstResult = $data['results'][0];
        static::assertArrayHasKey('entityId', $firstResult, 'Each result should have an entityId');
        static::assertArrayHasKey('entityAsString', $firstResult, 'Each result should have an entityAsString');
    }

    public function testAutocompleteReturnsAllEntitiesWithoutQuery(): void
    {
        $autocompleteUrl = $this->generateAutocompleteUrl();

        $this->client->request('GET', $autocompleteUrl);
        $response = $this->client->getResponse();
        $data = json_decode($response->getContent(), true);

        static::assertTrue($response->isSuccessful());
        static::assertArrayHasKey('results', $data);
        static::assertCount(3, $data['results'], 'Should return all 3 categories');
        static::assertSame($this->getCategoryIds(), array_column($data['results'], 'entityId'));
    }

    public function testAutocompleteFiltersResultsByQuery(): void
    {
        // search for "Category 1"
        $autocompleteUrl = $this->generateAutocompleteUrl('Category 1');

        $this->client->request('GET', $autocompleteUrl);
        $response = $this->client->getResponse();
        $data = json_decode($response->getContent(), true);

        static::assertTrue($response->isSuccessful());
        static::assertArrayHasKey('results', $data);
        static::assertCount(1, $data['results'], 'Should return only entities matching "Category 1"');

        $result = $data['results'][0];
        static::assertArrayHasKey('entityId', $result, 'Existing keys are: '.implode(', ', array_keys($result)));
        static::assertSame((string) $this->categories[0]->getId(), $result['entityId']);
        static::assertArrayHasKey('entityAsString', $result, 'Existing keys are: '.implode(', ', array_keys($result)));
        static::assertSame('Category 1', $result['entityAsString']);
    }

    public function testAutocompleteReturnsEmptyForNonMatchingQuery(): void
    {
        $autocompleteUrl = $this->generateAutocompleteUrl('NonExistentEntity');

        $this->client->request('GET', $autocompleteUrl);
        $response = $this->client->getResponse();
        $data = json_decode($response->getContent(), true);

        static::assertTrue($response->isSuccessful());
        static::assertArrayHasKey('results', $data);
        static::assertCount(0, $data['results'], 'Should return no results for non-matching query');
    }

    public function testSelectedEntityIsKeptWhenSubmittingTheUntouchedEditForm(): void
    {
        $relatedEntity = UuidTestEntityFactory::createOne();
        $entity = UidRelationTestEntityFactory::createOne(['uuidRelation' => $relatedEntity]);

        $crawler = $this->client->request('GET', $this->generateEditFormUrl($entity->getId(), null, UidRelationTestEntityCrudController::class));
        $this->client->followRedirects(false);
        $this->client->submit($crawler->filter('form.ea-edit-form')->form());
        static::assertResponseRedirects();

        $this->entityManager->clear();
        $updatedEntity = $this->entityManager->find(UidRelationTestEntity::class, $entity->getId());
        static::assertInstanceOf(UidRelationTestEntity::class, $updatedEntity);
        static::assertEquals($relatedEntity->getId(), $updatedEntity->getUuidRelation()?->getId());
    }

    public function testAutocompleteResultStructure(): void
    {
        $autocompleteUrl = $this->generateAutocompleteUrl();

        $this->client->request('GET', $autocompleteUrl);
        $response = $this->client->getResponse();
        $data = json_decode($response->getContent(), true);

        static::assertTrue($response->isSuccessful());
        static::assertArrayHasKey('results', $data);
        static::assertCount(3, $data['results']);

        $firstResult = $data['results'][0];
        static::assertArrayHasKey('entityId', $firstResult, 'Existing keys are: '.implode(', ', array_keys($firstResult)));
        static::assertSame((string) $this->categories[0]->getId(), $firstResult['entityId']);
        static::assertArrayHasKey('entityAsString', $firstResult, 'Existing keys are: '.implode(', ', array_keys($firstResult)));
        static::assertSame('Category 1', $firstResult['entityAsString']);

        static::assertArrayHasKey('next_page', $data, 'Response should include next_page field');
    }

    public function testAutocompleteRespectsPagination(): void
    {
        // request page 1 (should return results)
        $autocompleteUrl = $this->generateAutocompleteUrl(null, 1);

        $this->client->request('GET', $autocompleteUrl);
        $response = $this->client->getResponse();
        $data = json_decode($response->getContent(), true);

        static::assertTrue($response->isSuccessful());
        static::assertArrayHasKey('results', $data);
        static::assertCount(3, $data['results'], 'Page 1 should have results');
        static::assertNull($data['next_page'], 'All results fit in one page');
    }

    public function testAutocompletePartialNameMatch(): void
    {
        // search for "Category" which should match all categories
        $autocompleteUrl = $this->generateAutocompleteUrl('Category');

        $this->client->request('GET', $autocompleteUrl);
        $response = $this->client->getResponse();
        $data = json_decode($response->getContent(), true);

        static::assertTrue($response->isSuccessful());
        static::assertArrayHasKey('results', $data);
        static::assertCount(3, $data['results'], 'Should return all 3 categories matching "Category"');
    }

    public function testAutocompleteSpecificEntityMatch(): void
    {
        // search for "Category 2"
        $autocompleteUrl = $this->generateAutocompleteUrl('Category 2');

        $this->client->request('GET', $autocompleteUrl);
        $response = $this->client->getResponse();
        $data = json_decode($response->getContent(), true);

        static::assertTrue($response->isSuccessful());
        static::assertArrayHasKey('results', $data);
        static::assertCount(1, $data['results'], 'Should return exactly 1 entity matching "Category 2"');
        static::assertSame((string) $this->categories[1]->getId(), $data['results'][0]['entityId']);
        static::assertSame('Category 2', $data['results'][0]['entityAsString']);
    }

    public function testAutocompleteFromEditContext(): void
    {
        // generate autocomplete URL with edit context
        $autocompleteUrl = $this->generateAutocompleteUrl(null, 1, 'edit');

        $this->client->request('GET', $autocompleteUrl);
        $response = $this->client->getResponse();

        static::assertTrue($response->isSuccessful());
        $data = json_decode($response->getContent(), true);
        static::assertArrayHasKey('results', $data);
        static::assertSame($this->getCategoryIds(), array_column($data['results'], 'entityId'));
    }

    public function testAutocompleteFromNewContext(): void
    {
        // generate autocomplete URL with new form context
        $autocompleteUrl = $this->generateAutocompleteUrl(null, 1, 'new');

        $this->client->request('GET', $autocompleteUrl);
        $response = $this->client->getResponse();

        static::assertTrue($response->isSuccessful());
        $data = json_decode($response->getContent(), true);
        static::assertArrayHasKey('results', $data);
        static::assertSame($this->getCategoryIds(), array_column($data['results'], 'entityId'));
    }

    #[DataProvider('provideFqcnsThatAreNotCrudControllers')]
    public function testAutocompleteRejectsContextControllersThatAreNotCrudControllers(string $crudControllerFqcn): void
    {
        $this->client->request('GET', $this->generateAutocompleteUrl(null, 1, 'new', $crudControllerFqcn));

        static::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public static function provideFqcnsThatAreNotCrudControllers(): \Generator
    {
        yield 'class that is not a controller' => [\ArrayObject::class];
        yield 'dashboard controller' => [DashboardController::class];
        yield 'service ID' => ['router'];
        yield 'class that does not exist' => ['App\Controller\MissingCrudController'];
    }

    public function testAutocompleteDoesNotInstantiateContextClassesThatAreNotCrudControllers(): void
    {
        ConstructorSpy::$wasInstantiated = false;

        $this->client->request('GET', $this->generateAutocompleteUrl(null, 1, 'new', ConstructorSpy::class));

        static::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        static::assertFalse(ConstructorSpy::$wasInstantiated);
    }

    public function testAutocompleteRejectsContextControllersThatAreNotStrings(): void
    {
        $autocompleteUrl = $this->generateAutocompleteUrl().'&autocompleteContext[crudControllerFqcn][]='.urlencode(CategoryCrudController::class);

        $this->client->request('GET', $autocompleteUrl);

        static::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    /**
     * @param string|null $query              Search query
     * @param int         $page               Page number
     * @param string      $originatingPage    The page where autocomplete is called from (new, edit, index)
     * @param string      $crudControllerFqcn The CRUD controller that displays the autocomplete field
     */
    private function generateAutocompleteUrl(?string $query = null, int $page = 1, string $originatingPage = 'new', string $crudControllerFqcn = FilterTestEntityCrudController::class): string
    {
        $options = [
            'autocompleteContext[crudControllerFqcn]' => $crudControllerFqcn,
            'autocompleteContext[propertyName]' => 'relatedEntity',
            'autocompleteContext[originatingPage]' => $originatingPage,
        ];

        if (null !== $query) {
            $options['query'] = $query;
        }

        $options['page'] = $page;

        return $this->getCrudUrl(
            'autocomplete',
            null,
            $options,
            DashboardController::class,
            CategoryCrudController::class
        );
    }

    /**
     * @return list<string>
     */
    private function getCategoryIds(): array
    {
        return array_map(static fn (Category $category): string => (string) $category->getId(), $this->categories);
    }
}
