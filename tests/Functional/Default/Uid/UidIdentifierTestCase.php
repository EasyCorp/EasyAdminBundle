<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Default\Uid;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Synthetic\UlidTestEntity;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Synthetic\UuidTestEntity;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Each database stores Uuid and Ulid values in a different way (native UUID type on
 * PostgreSQL, binary strings elsewhere), so these tests use the ids in every place where
 * EasyAdmin converts them: URLs of the entity actions, the search and the filters.
 */
abstract class UidIdentifierTestCase extends AbstractCrudTestCase
{
    protected function getDashboardFqcn(): string
    {
        return DashboardController::class;
    }

    abstract protected function createEntity(string $name): UuidTestEntity|UlidTestEntity;

    /**
     * @return class-string<UuidTestEntity|UlidTestEntity>
     */
    abstract protected function getEntityFqcn(): string;

    abstract protected function getNilId(): string;

    public function testDetailPage(): void
    {
        $entity = $this->createEntity('Entity 1');

        $this->client->request('GET', $this->generateDetailUrl((string) $entity->getId()));

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.field-text .field-value', 'Entity 1');
    }

    public function testEditForm(): void
    {
        $entity = $this->createEntity('Entity 1');
        $entityId = $entity->getId();

        $crawler = $this->client->request('GET', $this->generateEditFormUrl((string) $entityId));
        $this->assertResponseIsSuccessful();

        $form = $crawler->filter('#main form')->form();
        $form[$this->getFormName().'[name]'] = 'Entity 1 edited';
        $this->client->submit($form);

        $this->assertResponseRedirects();
        $this->entityManager->clear();
        $this->assertSame('Entity 1 edited', $this->entityManager->find($this->getEntityFqcn(), $entityId)?->getName());
    }

    public function testDelete(): void
    {
        $entityId = $this->createEntity('Entity 1')->getId();
        $this->createEntity('Entity 2');

        $crawler = $this->client->request('GET', $this->generateIndexUrl());
        $this->assertResponseIsSuccessful();
        $this->assertIndexEntityActionExists(Action::DELETE, (string) $entityId);

        $this->client->request('POST', $this->getCrudUrl(Action::DELETE, (string) $entityId), [
            'token' => $crawler->filter('#action-confirmation-form input[name="token"]')->attr('value'),
        ]);

        $this->assertResponseRedirects();
        $this->entityManager->clear();
        $this->assertNull($this->entityManager->find($this->getEntityFqcn(), $entityId));
        $this->assertSame(1, $this->entityManager->getRepository($this->getEntityFqcn())->count([]));
    }

    public function testMalformedIdShowsNotFoundPage(): void
    {
        $this->createEntity('Entity 1');

        foreach ([Action::DETAIL, Action::EDIT] as $action) {
            $this->client->request('GET', $this->getCrudUrl($action, 'not-an-id'));

            $this->assertResponseStatusCodeSame(404);
        }

        $this->client->request('POST', $this->getCrudUrl(Action::DELETE, 'not-an-id'));
        $this->assertResponseStatusCodeSame(404);
        $this->assertSame(1, $this->entityManager->getRepository($this->getEntityFqcn())->count([]));
    }

    public function testSearchByFullId(): void
    {
        $entity = $this->createEntity('Entity 1');
        $this->createEntity('Entity 2');

        $this->client->request('GET', $this->generateIndexUrl((string) $entity->getId()));

        $this->assertResponseIsSuccessful();
        $this->assertIndexFullEntityCount(1);
        $this->assertIndexEntityActionExists(Action::EDIT, (string) $entity->getId());
    }

    #[TestWith([ComparisonType::EQ, 0])]
    #[TestWith([ComparisonType::NEQ, 1])]
    public function testFilterById(string $comparison, int $expectedEntityIndex): void
    {
        $entities = [$this->createEntity('Entity 1'), $this->createEntity('Entity 2')];

        $this->client->request('GET', $this->getFilteredIndexUrl($comparison, (string) $entities[0]->getId()));

        $this->assertResponseIsSuccessful();
        $this->assertIndexFullEntityCount(1);
        $this->assertIndexEntityActionExists(Action::EDIT, (string) $entities[$expectedEntityIndex]->getId());
    }

    #[TestWith([ComparisonType::EQ])]
    #[TestWith([ComparisonType::NEQ])]
    public function testFilterByMalformedIdIsIgnored(string $comparison): void
    {
        $this->createEntity('Entity 1');
        $this->createEntity('Entity 2');

        $this->client->request('GET', $this->getFilteredIndexUrl($comparison, 'not-an-id'));

        $this->assertResponseIsSuccessful();
        $this->assertIndexFullEntityCount(2);
    }

    #[TestWith([ComparisonType::EQ, ['value' => '']])]
    #[TestWith([ComparisonType::NEQ, ['value' => '']])]
    #[TestWith([ComparisonType::EQ, []])]
    #[TestWith([ComparisonType::NEQ, []])]
    public function testFilterByEmptyIdIsIgnored(string $comparison, array $filterValue): void
    {
        $this->createEntity('Entity 1');
        $this->createEntity('Entity 2');

        $this->client->request('GET', $this->getCrudUrl(Action::INDEX, null, ['filters' => ['id' => ['comparison' => $comparison] + $filterValue]]));

        $this->assertResponseIsSuccessful();
        $this->assertIndexFullEntityCount(2);
    }

    #[TestWith([ComparisonType::EQ, 0])]
    #[TestWith([ComparisonType::NEQ, 2])]
    public function testFilterByNilIdIsApplied(string $comparison, int $expectedCount): void
    {
        $this->createEntity('Entity 1');
        $this->createEntity('Entity 2');

        $this->client->request('GET', $this->getFilteredIndexUrl($comparison, $this->getNilId()));

        $this->assertResponseIsSuccessful();
        $this->assertIndexFullEntityCount($expectedCount);
    }

    #[TestWith([ComparisonType::CONTAINS])]
    #[TestWith([ComparisonType::NOT_CONTAINS])]
    #[TestWith([ComparisonType::STARTS_WITH])]
    #[TestWith([ComparisonType::ENDS_WITH])]
    public function testFilterByPartOfTheIdIsIgnored(string $comparison): void
    {
        $entity = $this->createEntity('Entity 1');
        $this->createEntity('Entity 2');

        $this->client->request('GET', $this->getFilteredIndexUrl($comparison, (string) $entity->getId()));

        $this->assertResponseIsSuccessful();
        $this->assertIndexFullEntityCount(2);
    }

    public function testFilterFormOnlyOffersExactComparisons(): void
    {
        $crawler = $this->client->request('GET', $this->getCrudUrl('renderFilters'));

        $this->assertResponseIsSuccessful();
        $this->assertSame([ComparisonType::EQ, ComparisonType::NEQ], $crawler->filter('select[name="filters[id][comparison]"] option')->extract(['value']));
        $this->assertSelectorExists('input[type="text"].form-control[name="filters[id][value]"]');
    }

    public function testFilterFormShowsTheErrorOfMalformedIds(): void
    {
        $id = (string) $this->createEntity('Entity 1')->getId();

        $this->client->request('GET', $this->getCrudUrl('renderFilters', null, ['filters[id][comparison]' => ComparisonType::EQ, 'filters[id][value]' => $id]));
        $this->assertResponseIsSuccessful();
        $this->assertInputValueSame('filters[id][value]', $id);

        $this->client->request('GET', $this->getCrudUrl('renderFilters', null, ['filters[id][comparison]' => ComparisonType::EQ, 'filters[id][value]' => 'not-an-id']));
        $this->assertResponseStatusCodeSame(422);
        $this->assertInputValueSame('filters[id][value]', 'not-an-id');
        $this->assertSelectorTextContains('.invalid-feedback', 'valid U');
    }

    private function getFilteredIndexUrl(string $comparison, string $value): string
    {
        return $this->getCrudUrl(Action::INDEX, null, [
            'filters[id][comparison]' => $comparison,
            'filters[id][value]' => $value,
        ]);
    }

    private function getFormName(): string
    {
        return (new \ReflectionClass($this->getEntityFqcn()))->getShortName();
    }
}
