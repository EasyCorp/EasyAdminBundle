<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Orm;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Type;

/**
 * @internal
 */
trait FindDoctrineTypeTrait
{
    private function findDoctrineType(Connection $connection, string $typeName): ?Type
    {
        $configuration = $connection->getConfiguration();

        // Doctrine DBAL 4.6 deprecated the global type registry and each connection has its own types
        // @phpstan-ignore function.alreadyNarrowedType (backward compatibility with Doctrine DBAL < 4.6)
        if (method_exists($configuration, 'getTypeProvider')) {
            $typeProvider = $configuration->getTypeProvider();

            return $typeProvider->has($typeName) ? $typeProvider->get($typeName) : null;
        }

        return Type::hasType($typeName) ? Type::getType($typeName) : null;
    }
}
