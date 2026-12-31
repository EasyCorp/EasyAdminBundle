<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Default\Uid;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic\UuidTestEntityCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Synthetic\UuidTestEntity;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\UuidTestEntityFactory;
use Symfony\Component\Uid\Uuid;

final class UuidIdentifierTest extends UidIdentifierTestCase
{
    public function testSearchByGuidAlongsideUuid(): void
    {
        $externalId = Uuid::v7()->toRfc4122();
        $match = UuidTestEntityFactory::createOne(['externalId' => $externalId]);
        $other = $this->createEntity('Entity 2');

        $this->client->request('GET', $this->generateIndexUrl($externalId));

        $this->assertResponseIsSuccessful();
        static::assertSelectorExists($this->getIndexEntityRowSelector((string) $match->getId()));
        static::assertSelectorNotExists($this->getIndexEntityRowSelector((string) $other->getId()));
    }

    protected function getControllerFqcn(): string
    {
        return UuidTestEntityCrudController::class;
    }

    protected function getEntityFqcn(): string
    {
        return UuidTestEntity::class;
    }

    protected function createEntity(string $name): UuidTestEntity
    {
        return UuidTestEntityFactory::createOne(['name' => $name]);
    }
}
