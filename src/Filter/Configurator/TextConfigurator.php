<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\NestedAssociationResolverInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDto;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;
use EasyCorp\Bundle\EasyAdminBundle\Form\Filter\Type\TextFilterType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use EasyCorp\Bundle\EasyAdminBundle\Orm\FindDoctrineTypeTrait;
use Symfony\Bridge\Doctrine\Types\UlidType as DoctrineUlidType;
use Symfony\Bridge\Doctrine\Types\UuidType as DoctrineUuidType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\UlidType;
use Symfony\Component\Form\Extension\Core\Type\UuidType;

/**
 * @author Yonel Ceruto <yonelceruto@gmail.com>
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final readonly class TextConfigurator implements FilterConfiguratorInterface
{
    use FindDoctrineTypeTrait;
    use ResolveMappedPropertyTrait;

    public function __construct(
        private ?NestedAssociationResolverInterface $associationResolver = null,
        private ?ManagerRegistry $doctrine = null,
    ) {
        if (null === $associationResolver) {
            self::triggerMissingResolverDeprecation();
        }
    }

    public function supports(FilterDto $filterDto, ?FieldDto $fieldDto, EntityDto $entityDto, AdminContext $context): bool
    {
        return TextFilter::class === $filterDto->getFqcn();
    }

    public function configure(FilterDto $filterDto, ?FieldDto $fieldDto, EntityDto $entityDto, AdminContext $context): void
    {
        if (null === $resolvedProperty = $this->resolveMappedProperty($entityDto, $filterDto->getProperty())) {
            return;
        }

        $fieldType = $resolvedProperty->getEntityDto()->getClassMetadata()->getTypeOfField($resolvedProperty->getPropertyName());

        if (Types::JSON === $fieldType) {
            $filterDto->setFormTypeOption('value_type', TextareaType::class);
        }

        // don't use Types::OBJECT because it was removed in Doctrine ORM 3.0
        if (\in_array($fieldType, [Types::BLOB, 'object', Types::TEXT], true)) {
            $filterDto->setFormTypeOptionIfNotSet('value_type', TextareaType::class);
        }

        // custom form types might not define these options
        if (null !== ($uidFormType = $this->getUidFormType($resolvedProperty->getEntityDto(), $fieldType)) && is_a($filterDto->getFormType() ?? '', TextFilterType::class, true)) {
            $filterDto->setFormTypeOptionIfNotSet('value_type', $uidFormType);
            $filterDto->setFormTypeOptionIfNotSet('comparison_type_options.choices', [
                'filter.label.exactly' => ComparisonType::EQ,
                'filter.label.not_exactly' => ComparisonType::NEQ,
            ]);
        }
    }

    /**
     * @return class-string<UuidType|UlidType>|null
     */
    private function getUidFormType(EntityDto $entityDto, ?string $fieldType): ?string
    {
        if (!\in_array($fieldType, [DoctrineUuidType::NAME, DoctrineUlidType::NAME], true)) {
            return null;
        }

        // other packages use the same type names but store the values as text, where partial
        // matches work (e.g. ramsey/uuid-doctrine), so keep all the comparisons for them
        $entityManager = $this->doctrine?->getManagerForClass($entityDto->getFqcn());
        $doctrineType = $entityManager instanceof EntityManagerInterface ? $this->findDoctrineType($entityManager->getConnection(), $fieldType) : null;
        if (null !== $doctrineType && !$doctrineType instanceof DoctrineUuidType && !$doctrineType instanceof DoctrineUlidType) {
            return null;
        }

        return DoctrineUuidType::NAME === $fieldType ? UuidType::class : UlidType::class;
    }
}
