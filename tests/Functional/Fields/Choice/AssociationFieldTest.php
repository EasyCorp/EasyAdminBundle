<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Fields\Choice;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Association\BlogPostWithUserAssociationsCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\CategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic\FieldTestEntityCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;

final class AssociationFieldTest extends AbstractFieldFunctionalTestCase
{
    public function testManyToOneAssociationDisplaysOnIndex(): void
    {
        $category = CategoryFactory::createOne(['name' => 'Category 1']);
        $entity = $this->createFieldTestEntity([
            'manyToOneAssociation' => $category,
        ]);

        $crawler = $this->client->request('GET', $this->generateIndexUrlSortedByIdDesc());

        $entityRow = $crawler->filter(sprintf('tr[data-id="%d"]', $entity->getId()));
        static::assertCount(1, $entityRow, 'Entity row should exist');

        $associationFieldCell = $entityRow->filter('td[data-column="manyToOneAssociation"]');
        static::assertCount(1, $associationFieldCell, 'ManyToOne association field cell should exist');

        $cellText = $associationFieldCell->text();
        static::assertStringContainsString(
            'Category 1',
            $cellText,
            'ManyToOne association should display the related entity name'
        );
    }

    public function testManyToManyAssociationDisplaysOnIndex(): void
    {
        $category1 = CategoryFactory::createOne(['name' => 'Category 1']);
        $category2 = CategoryFactory::createOne(['name' => 'Category 2']);
        $entity = $this->createFieldTestEntity([]);
        $entity->addManyToManyAssociation($category1);
        $entity->addManyToManyAssociation($category2);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', $this->generateIndexUrlSortedByIdDesc());

        $entityRow = $crawler->filter(sprintf('tr[data-id="%d"]', $entity->getId()));
        static::assertCount(1, $entityRow, 'Entity row should exist');

        $associationFieldCell = $entityRow->filter('td[data-column="manyToManyAssociation"]');
        static::assertCount(1, $associationFieldCell, 'ManyToMany association field cell should exist');

        $cellText = $associationFieldCell->text();
        // manyToMany typically shows as a list or comma-separated
        static::assertTrue(
            str_contains($cellText, 'Category 1') || str_contains($cellText, 'Category 2') || str_contains($cellText, '2'),
            'ManyToMany association should display related entities or count'
        );
    }

    public function testManyToOneAssociationDisplaysOnDetail(): void
    {
        $category = CategoryFactory::createOne(['name' => 'Category 1']);
        $entity = $this->createFieldTestEntity([
            'manyToOneAssociation' => $category,
        ]);

        $crawler = $this->client->request('GET', $this->generateDetailUrl($entity->getId()));

        $fieldGroups = $crawler->filter('.content-body .field-group');
        $fieldFound = false;

        foreach ($fieldGroups as $fieldGroup) {
            $groupCrawler = new Crawler($fieldGroup);
            $label = $groupCrawler->filter('.field-label')->text();

            if (false !== stripos($label, 'ManyToOneAssociation') || false !== stripos($label, 'Many To One Association')) {
                $fieldFound = true;
                $fieldValue = $groupCrawler->filter('.field-value');
                $valueText = $fieldValue->text();
                static::assertStringContainsString(
                    'Category 1',
                    $valueText,
                    'ManyToOne association should display the related entity name on detail page'
                );
                break;
            }
        }

        static::assertTrue($fieldFound, 'ManyToOneAssociation field should be displayed on detail page');
    }

    public function testManyToManyAssociationDisplaysOnDetail(): void
    {
        $category1 = CategoryFactory::createOne(['name' => 'Category 1']);
        $category2 = CategoryFactory::createOne(['name' => 'Category 2']);
        $entity = $this->createFieldTestEntity([]);
        $entity->addManyToManyAssociation($category1);
        $entity->addManyToManyAssociation($category2);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', $this->generateDetailUrl($entity->getId()));

        $fieldGroups = $crawler->filter('.content-body .field-group');
        $fieldFound = false;

        foreach ($fieldGroups as $fieldGroup) {
            $groupCrawler = new Crawler($fieldGroup);
            $label = $groupCrawler->filter('.field-label')->text();

            if (false !== stripos($label, 'ManyToManyAssociation') || false !== stripos($label, 'Many To Many Association')) {
                $fieldFound = true;
                $fieldValue = $groupCrawler->filter('.field-value');
                $valueText = $fieldValue->text();
                // manyToMany should display related entities
                static::assertTrue(
                    str_contains($valueText, 'Category 1')
                    || str_contains($valueText, 'Category 2')
                    || str_contains($valueText, '2'),
                    'ManyToMany association should display related entities or count on detail page'
                );
                break;
            }
        }

        static::assertTrue($fieldFound, 'ManyToManyAssociation field should be displayed on detail page');
    }

    public function testManyToOneAssociationInForm(): void
    {
        $crawler = $this->client->request('GET', $this->generateNewFormUrl());

        // associationField renders as a select element
        $associationSelect = $crawler->filter('#FieldTestEntity_manyToOneAssociation');
        static::assertGreaterThan(0, $associationSelect->count(), 'ManyToOne association field should exist in form');
    }

    public function testManyToManyAssociationInForm(): void
    {
        $crawler = $this->client->request('GET', $this->generateNewFormUrl());

        // manyToMany AssociationField renders as a select element with multiple attribute
        $associationSelect = $crawler->filter('#FieldTestEntity_manyToManyAssociation');
        static::assertGreaterThan(0, $associationSelect->count(), 'ManyToMany association field should exist in form');
    }

    public function testManyToOneAssociationSubmission(): void
    {
        $category = CategoryFactory::createOne(['name' => 'Category 1']);
        $crawler = $this->client->request('GET', $this->generateNewFormUrl());

        $form = $crawler->filter('form[name="FieldTestEntity"]')->form();
        $form['FieldTestEntity[manyToOneAssociation]'] = $category->getId();
        $form['FieldTestEntity[slugField]'] = 'association-test-submission';

        $this->client->submit($form);

        $entity = $this->fieldTestEntities->findOneBy(['slugField' => 'association-test-submission']);
        static::assertNotNull($entity, 'Entity should be created');
        static::assertNotNull($entity->getManyToOneAssociation(), 'ManyToOne association should be set');
        static::assertSame($category->getId(), $entity->getManyToOneAssociation()->getId());
    }

    public function testManyToOneAssociationEdit(): void
    {
        $category1 = CategoryFactory::createOne(['name' => 'Category 1']);
        $category2 = CategoryFactory::createOne(['name' => 'Category 2']);
        $entity = $this->createFieldTestEntity([
            'manyToOneAssociation' => $category1,
            'slugField' => 'association-edit-test',
        ]);

        $crawler = $this->client->request('GET', $this->generateEditFormUrl($entity->getId()));

        $form = $crawler->filter('form[name="FieldTestEntity"]')->form();
        $form['FieldTestEntity[manyToOneAssociation]'] = $category2->getId();

        $this->client->submit($form);

        $this->entityManager->clear();
        $updatedEntity = $this->fieldTestEntities->find($entity->getId());
        static::assertNotNull($updatedEntity->getManyToOneAssociation());
        static::assertSame(
            $category2->getId(),
            $updatedEntity->getManyToOneAssociation()->getId(),
            'ManyToOne association should be updated'
        );
    }

    #[TestWith(['author', true])]
    #[TestWith(['publisher', false])]
    public function testToOneAssociationIsRequiredWhenItsJoinColumnIsNotNullable(string $propertyName, bool $isRequired): void
    {
        $crawler = $this->client->request('GET', $this->generateNewFormUrl(null, BlogPostWithUserAssociationsCrudController::class));

        // the <select> of a required association has no empty option, so Symfony doesn't add the
        // 'required' attribute to it; only the label tells that the field is required
        static::assertCount(1, $crawler->filter(sprintf('label[for="BlogPost_%s"]', $propertyName)));
        static::assertCount($isRequired ? 1 : 0, $crawler->filter(sprintf('label.required[for="BlogPost_%s"]', $propertyName)));
    }

    public function testNullManyToOneAssociationDisplaysOnIndex(): void
    {
        $entity = $this->createFieldTestEntity([
            'manyToOneAssociation' => null,
        ]);

        $crawler = $this->client->request('GET', $this->generateIndexUrlSortedByIdDesc());

        $entityRow = $crawler->filter(sprintf('tr[data-id="%d"]', $entity->getId()));
        static::assertCount(1, $entityRow, 'Entity row should exist');

        $associationFieldCell = $entityRow->filter('td[data-column="manyToOneAssociation"]');
        static::assertCount(1, $associationFieldCell, 'ManyToOne association field cell should exist');

        // null association should render as empty, dash, or empty link area
        $cellText = trim($associationFieldCell->text());
        static::assertTrue(
            '' === $cellText || '-' === $cellText || !str_contains($cellText, 'Category'),
            'Null ManyToOne association should render as empty or dash'
        );
    }

    public function testEmptyManyToManyAssociationDisplaysOnIndex(): void
    {
        $entity = $this->createFieldTestEntity([]);

        $crawler = $this->client->request('GET', $this->generateIndexUrlSortedByIdDesc());

        $entityRow = $crawler->filter(sprintf('tr[data-id="%d"]', $entity->getId()));
        static::assertCount(1, $entityRow, 'Entity row should exist');

        $associationFieldCell = $entityRow->filter('td[data-column="manyToManyAssociation"]');
        static::assertCount(1, $associationFieldCell, 'ManyToMany association field cell should exist');

        // empty ManyToMany should render as empty or "0" count
        $cellText = trim($associationFieldCell->text());
        static::assertTrue(
            '' === $cellText || '-' === $cellText || '0' === $cellText,
            'Empty ManyToMany association should render as empty, dash, or zero count'
        );
    }

    public function testAssociationFieldAutocompleteEndpoint(): void
    {
        CategoryFactory::createOne(['name' => 'Category 1']);
        CategoryFactory::createOne(['name' => 'Category 2']);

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
        static::assertArrayHasKey('next_page', $data, 'Response should contain next_page key');
        static::assertSame(
            ['Category 1', 'Category 2'],
            array_column($data['results'], 'entityAsString'),
        );
    }

    public function testAssociationFieldAutocompleteFiltersResults(): void
    {
        // create entities with distinct names
        CategoryFactory::createOne(['name' => 'Unique Alpha Category']);
        CategoryFactory::createOne(['name' => 'Common Beta Category']);

        $autocompleteUrl = $this->generateAutocompleteUrl('Unique Alpha');

        $this->client->request('GET', $autocompleteUrl);
        $response = $this->client->getResponse();
        $data = json_decode($response->getContent(), true);

        static::assertTrue($response->isSuccessful());
        static::assertArrayHasKey('results', $data);

        static::assertSame(['Unique Alpha Category'], array_column($data['results'], 'entityAsString'));
    }

    public function testAssociationFieldHasCorrectFormWidget(): void
    {
        $crawler = $this->client->request('GET', $this->generateNewFormUrl());

        // check for the field-association CSS class on the form row
        $associationField = $crawler->filter('.field-association');
        static::assertGreaterThan(0, $associationField->count(), 'Form should contain field-association elements');
    }

    /**
     * Generate the autocomplete URL for Category.
     */
    private function generateAutocompleteUrl(?string $query = null, int $page = 1): string
    {
        $options = [
            'autocompleteContext[crudControllerFqcn]' => FieldTestEntityCrudController::class,
            'autocompleteContext[propertyName]' => 'manyToOneAssociation',
            'autocompleteContext[originatingPage]' => 'new',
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
}
