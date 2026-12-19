<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Context;

use EasyCorp\Bundle\EasyAdminBundle\Contracts\Registry\AdminControllerRegistryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\CrudDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Registry\AdminControllerRegistry;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * Encapsulates CRUD operation-related data for the admin context.
 * Don't use this class directly; use @AdminContext class instead.
 *
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 *
 * @template TEntity of object
 */
final readonly class CrudContext
{
    /**
     * @param EntityDto<TEntity>|null $entityDto
     */
    public function __construct(
        private ?CrudDto $crudDto,
        private ?EntityDto $entityDto,
        private ?SearchDto $searchDto,
        private AdminControllerRegistryInterface $adminControllers,
    ) {
    }

    public function getCrud(): ?CrudDto
    {
        return $this->crudDto;
    }

    /**
     * @return EntityDto<TEntity>|null
     */
    public function getEntity(): ?EntityDto
    {
        return $this->entityDto;
    }

    public function getSearch(): ?SearchDto
    {
        return $this->searchDto;
    }

    public function getAdminControllers(): AdminControllerRegistryInterface
    {
        return $this->adminControllers;
    }

    /**
     * Creates a CrudContext instance suitable for testing.
     *
     * @template T of object = object
     *
     * @param EntityDto<T>|null $entityDto
     *
     * @return self<T>
     */
    public static function forTesting(
        ?CrudDto $crudDto = null,
        ?EntityDto $entityDto = null,
        ?SearchDto $searchDto = null,
        ?AdminControllerRegistryInterface $adminControllers = null,
    ): self {
        $adminControllers ??= new AdminControllerRegistry(new ArrayAdapter());

        return new self(
            $crudDto ?? new CrudDto(),
            $entityDto,
            $searchDto,
            $adminControllers,
        );
    }
}
