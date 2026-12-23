<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator;

use Doctrine\DBAL\Types\Types;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\NestedAssociationResolverInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDto;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;

/**
 * @author Yonel Ceruto <yonelceruto@gmail.com>
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final readonly class TextConfigurator implements FilterConfiguratorInterface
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
    }
}
