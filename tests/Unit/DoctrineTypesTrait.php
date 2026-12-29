<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit;

use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\TypeRegistry;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\After;

/**
 * Since Doctrine DBAL 4.6 each connection has its own types; older versions only have a
 * global registry, which is replaced during the test and restored afterwards.
 */
trait DoctrineTypesTrait
{
    private ?TypeRegistry $originalTypeRegistry = null;
    private bool $isGlobalTypeRegistryReplaced = false;

    #[After]
    protected function restoreGlobalTypeRegistry(): void
    {
        if ($this->isGlobalTypeRegistryReplaced) {
            (new \ReflectionProperty(Type::class, 'typeRegistry'))->setValue(null, $this->originalTypeRegistry);
            $this->isGlobalTypeRegistryReplaced = false;
        }
    }

    /**
     * @param array<string, Type> $doctrineTypes
     */
    private function createEntityManagerWithTypes(array $doctrineTypes): EntityManagerInterface
    {
        $configuration = new Configuration();
        $typeRegistry = new TypeRegistry($doctrineTypes);

        if (method_exists($configuration, 'setTypeProvider')) {
            $configuration->setTypeProvider($typeRegistry);
        } else {
            $globalTypeRegistry = new \ReflectionProperty(Type::class, 'typeRegistry');
            if (!$this->isGlobalTypeRegistryReplaced) {
                $this->originalTypeRegistry = $globalTypeRegistry->getValue();
                $this->isGlobalTypeRegistryReplaced = true;
            }
            $globalTypeRegistry->setValue(null, $typeRegistry);
        }

        $connection = $this->createStub(Connection::class);
        $connection->method('getConfiguration')->willReturn($configuration);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);

        return $entityManager;
    }
}
