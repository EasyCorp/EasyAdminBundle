<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Factory;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Types\ConversionException;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Persistence\Proxy;
use EasyCorp\Bundle\EasyAdminBundle\Collection\EntityCollection;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Factory\EntityFactoryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntityBuiltEvent;
use EasyCorp\Bundle\EasyAdminBundle\Exception\EntityNotFoundException;
use EasyCorp\Bundle\EasyAdminBundle\Security\Permission;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final readonly class EntityFactory implements EntityFactoryInterface
{
    public function __construct(
        private AuthorizationCheckerInterface $authorizationChecker,
        private ManagerRegistry $doctrine,
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    /**
     * @param class-string $entityFqcn
     */
    public function create(string $entityFqcn, mixed $entityId = null, string|Expression|null $entityPermission = null): EntityDto
    {
        return $this->doCreate($entityFqcn, $entityId, $entityPermission);
    }

    public function createForEntityInstance(object $entityInstance): EntityDto
    {
        return $this->doCreate(null, null, null, $entityInstance);
    }

    /**
     * @param iterable<object>|null $entityInstances
     */
    public function createCollection(EntityDto $entityDto, ?iterable $entityInstances): EntityCollection
    {
        $entityDtos = [];

        foreach ($entityInstances as $entityInstance) {
            $newEntityDto = $entityDto->newWithInstance($entityInstance);
            $newEntityId = $newEntityDto->getPrimaryKeyValueAsString();
            if (!$this->authorizationChecker->isGranted(Permission::EA_ACCESS_ENTITY, $newEntityDto)) {
                $newEntityDto->markAsInaccessible();
            }

            $entityDtos[$newEntityId] = $newEntityDto;
        }

        return new EntityCollection($entityDtos);
    }

    /**
     * @template TEntity of object
     *
     * @param class-string<TEntity> $entityFqcn
     *
     * @return ClassMetadata<TEntity>
     */
    public function getEntityMetadata(string $entityFqcn): ClassMetadata
    {
        $entityManager = $this->getEntityManager($entityFqcn);
        /** @var ClassMetadata<TEntity> $entityMetadata */
        $entityMetadata = $entityManager->getClassMetadata($entityFqcn);

        if ($entityMetadata->isIdentifierComposite) {
            throw new \RuntimeException(sprintf('EasyAdmin does not support Doctrine entities with composite primary keys (such as the ones used in the "%s" entity).', $entityFqcn));
        }

        return $entityMetadata;
    }

    /**
     * @param class-string|null $entityFqcn
     */
    private function doCreate(?string $entityFqcn = null, mixed $entityId = null, string|Expression|null $entityPermission = null, ?object $entityInstance = null): EntityDto
    {
        if (null === $entityInstance && null !== $entityFqcn) {
            $entityInstance = null === $entityId ? null : $this->getEntityInstance($entityFqcn, $entityId);
        }

        if (null !== $entityInstance && null === $entityFqcn) {
            if ($entityInstance instanceof Proxy) {
                $entityInstance->__load();
            }

            $entityFqcn = $this->getRealClass($entityInstance::class);
        }

        $entityMetadata = $this->getEntityMetadata($entityFqcn);
        $entityDto = new EntityDto($entityFqcn, $entityMetadata, $entityPermission, $entityInstance);

        if (!$this->authorizationChecker->isGranted(Permission::EA_ACCESS_ENTITY, $entityDto)) {
            $entityDto->markAsInaccessible();
        }

        $this->eventDispatcher->dispatch(new AfterEntityBuiltEvent($entityDto));

        return $entityDto;
    }

    /**
     * @param class-string $entityFqcn
     */
    private function getEntityManager(string $entityFqcn): ObjectManager
    {
        if (null === $entityManager = $this->doctrine->getManagerForClass($entityFqcn)) {
            throw new \RuntimeException(sprintf('There is no Doctrine Entity Manager defined for the "%s" class', $entityFqcn));
        }

        return $entityManager;
    }

    /**
     * @param class-string $entityFqcn
     */
    private function getEntityInstance(string $entityFqcn, mixed $entityIdValue): object
    {
        $entityManager = $this->getEntityManager($entityFqcn);
        if (!$this->canBeEntityId($entityManager, $entityFqcn, $entityIdValue) || null === $entityInstance = $entityManager->getRepository($entityFqcn)->find($entityIdValue)) {
            $entityIdName = $entityManager->getClassMetadata($entityFqcn)->getIdentifierFieldNames()[0];

            throw new EntityNotFoundException(['entity_name' => $entityFqcn, 'entity_id_name' => $entityIdName, 'entity_id_value' => $entityIdValue]);
        }

        return $entityInstance;
    }

    /**
     * The ID comes from the URL, so it can be a value that the Doctrine type of the ID can't convert
     * (e.g. 'foo' for a UUID). Such a value can't match any entity, so it's handled like an unknown ID.
     * Only the conversion of the ID is checked here: errors while loading the entity still bubble up.
     *
     * @param class-string $entityFqcn
     */
    private function canBeEntityId(ObjectManager $entityManager, string $entityFqcn, mixed $entityIdValue): bool
    {
        if (!$entityManager instanceof EntityManagerInterface || !\is_scalar($entityIdValue)) {
            return true;
        }

        $entityMetadata = $entityManager->getClassMetadata($entityFqcn);
        $entityIdNames = $entityMetadata->getIdentifierFieldNames();
        // IDs that are associations have no field type; composite IDs are not supported by EasyAdmin
        if (1 !== \count($entityIdNames) || null === $entityIdType = $entityMetadata->getTypeOfField($entityIdNames[0])) {
            return true;
        }

        try {
            $entityManager->getConnection()->convertToDatabaseValue($entityIdValue, $entityIdType);
        } catch (ConversionException) {
            return false;
        }

        // Doctrine doesn't check the integers. Most databases don't find any row for a text or
        // for a number that is out of the range of the column, but PostgreSQL returns an error
        $maxInteger = [Types::SMALLINT => 32767, Types::INTEGER => 2147483647, Types::BIGINT => \PHP_INT_MAX][$entityIdType] ?? null;
        if (null === $maxInteger || !$entityManager->getConnection()->getDatabasePlatform() instanceof PostgreSQLPlatform) {
            return true;
        }

        return false !== filter_var($entityIdValue, \FILTER_VALIDATE_INT, ['options' => ['min_range' => -$maxInteger - 1, 'max_range' => $maxInteger]]);
    }

    /**
     * Code copied from Symfony\Bridge\Doctrine\Form\DoctrineOrmTypeGuesser
     * because Doctrine ORM 3.x removed the ClassUtil class where this method was defined
     * (c) Fabien Potencier <fabien@symfony.com> - MIT License.
     *
     * @param class-string $class
     *
     * @return class-string
     */
    private function getRealClass(string $class): string
    {
        if (false === $pos = strrpos($class, '\\'.Proxy::MARKER.'\\')) {
            return $class;
        }

        /** @var class-string $realClass */
        $realClass = substr($class, $pos + Proxy::MARKER_LENGTH + 2);

        return $realClass;
    }
}
