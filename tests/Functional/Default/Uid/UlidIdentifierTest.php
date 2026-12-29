<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Default\Uid;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic\UlidTestEntityCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Synthetic\UlidTestEntity;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\UlidTestEntityFactory;
use Symfony\Component\Uid\NilUlid;

final class UlidIdentifierTest extends UidIdentifierTestCase
{
    protected function getControllerFqcn(): string
    {
        return UlidTestEntityCrudController::class;
    }

    protected function getEntityFqcn(): string
    {
        return UlidTestEntity::class;
    }

    protected function getNilId(): string
    {
        return (string) new NilUlid();
    }

    protected function createEntity(string $name): UlidTestEntity
    {
        return UlidTestEntityFactory::createOne(['name' => $name]);
    }
}
