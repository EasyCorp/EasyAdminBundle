<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator;

use Doctrine\DBAL\Types\Types;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\NestedAssociationResolverInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\NumericFilter;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;

/**
 * @author Yonel Ceruto <yonelceruto@gmail.com>
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final readonly class NumericConfigurator implements FilterConfiguratorInterface
{
    use ResolveMappedPropertyTrait;

    public function __construct(
        private ?NestedAssociationResolverInterface $associationResolver = null,
    ) {
        if (null === $associationResolver) {
            self::triggerMissingResolverDeprecation();
        }
    }

    public function supports(FilterDto $filterDto, ?FieldDto $fieldDto, EntityDto $entityDto, AdminContext $context): bool
    {
        return NumericFilter::class === $filterDto->getFqcn();
    }

    public function configure(FilterDto $filterDto, ?FieldDto $fieldDto, EntityDto $entityDto, AdminContext $context): void
    {
        if (null === $resolvedProperty = $this->resolveMappedProperty($entityDto, $filterDto->getProperty())) {
            return;
        }

        $fieldType = $resolvedProperty->getEntityDto()->getClassMetadata()->getTypeOfField($resolvedProperty->getPropertyName());

        if (Types::DECIMAL === $fieldType) {
            $filterDto->setFormTypeOptionIfNotSet('value_type_options.input', 'string');
        }

        // amounts stored as cents are integers, but users type them with decimals (e.g. 19.99)
        $isStoredAsCents = true === $fieldDto?->getCustomOption(MoneyField::OPTION_STORED_AS_CENTS);
        if (!$isStoredAsCents && \in_array($fieldType, [Types::BIGINT, Types::INTEGER, Types::SMALLINT], true)) {
            $filterDto->setFormTypeOptionIfNotSet('value_type', IntegerType::class);
        }
    }
}
