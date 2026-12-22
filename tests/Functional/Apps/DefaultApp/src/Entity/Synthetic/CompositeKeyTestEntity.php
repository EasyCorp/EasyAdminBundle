<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Synthetic;

use Doctrine\ORM\Mapping as ORM;

/**
 * EasyAdmin doesn't support composite primary keys, so this entity is only used to
 * check that they are rejected and that the entities associated with it still work.
 * Tests only read its metadata and never persist it.
 */
#[ORM\Entity]
class CompositeKeyTestEntity
{
    #[ORM\Id]
    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Id]
    #[ORM\Column]
    private ?int $year = null;

    #[ORM\ManyToOne(inversedBy: 'compositeKeyEntities')]
    private ?CompositeKeyCollectionTestEntity $parent = null;
}
