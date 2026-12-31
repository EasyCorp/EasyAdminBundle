<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Filter\Configurator;

use Doctrine\DBAL\Types\GuidType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\FieldMapping;
use Doctrine\Persistence\ManagerRegistry;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\CrudContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\DashboardContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\I18nContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\RequestContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\NestedAssociationResolverInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\ResolvedPropertyDto;
use EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator\TextConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\DoctrineTypesTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UlidType;
use Symfony\Component\Form\Extension\Core\Type\UuidType;

final class TextConfiguratorTest extends TestCase
{
    use DoctrineTypesTrait;

    #[DataProvider('fieldProvider')]
    public function testConfigure(string $propertyPath, string $resolvedPropertyName, string $doctrineType, string $formTypeOptionName, mixed $expectedValue): void
    {
        $rootEntityDto = new EntityDto('App\Entity\Post', $this->createStub(ClassMetadata::class));
        $resolvedEntityDto = $this->createEntityDto($resolvedPropertyName, $doctrineType);

        $associationResolver = $this->createMock(NestedAssociationResolverInterface::class);
        $associationResolver->expects(self::once())
            ->method('resolveNestedAssociations')
            ->with(null, $rootEntityDto, $propertyPath)
            ->willReturn(new ResolvedPropertyDto($resolvedEntityDto, null, $resolvedPropertyName));

        $filterDto = new FilterDto();
        $filterDto->setProperty($propertyPath);

        (new TextConfigurator($associationResolver))->configure($filterDto, null, $rootEntityDto, $this->createAdminContext());

        self::assertSame($expectedValue, $filterDto->getFormTypeOption($formTypeOptionName));
    }

    public static function fieldProvider(): iterable
    {
        yield 'text field' => ['content', 'content', Types::TEXT, 'value_type', TextareaType::class];
        yield 'nested text field' => ['author.biography', 'biography', Types::TEXT, 'value_type', TextareaType::class];
        yield 'nested json field' => ['author.settings', 'settings', Types::JSON, 'value_type', TextareaType::class];
        yield 'guid field' => ['guid', 'guid', Types::GUID, 'value_type', null];
        yield 'nested embedded text field' => ['author.address.notes', 'address.notes', Types::TEXT, 'value_type', TextareaType::class];
    }

    /**
     * @param class-string $expectedValueType
     */
    #[TestWith(['uuid', UuidType::class])]
    #[TestWith(['ulid', UlidType::class])]
    public function testConfigureUidProperties(string $doctrineType, string $expectedValueType): void
    {
        $filterDto = TextFilter::new('uid')->getAsDto();

        $this->configureUidFilter($filterDto, $doctrineType);

        self::assertSame($expectedValueType, $filterDto->getFormTypeOption('value_type'));
        self::assertSame([
            'filter.label.exactly' => ComparisonType::EQ,
            'filter.label.not_exactly' => ComparisonType::NEQ,
        ], $filterDto->getFormTypeOption('comparison_type_options.choices'));
    }

    public function testConfigureUidPropertiesKeepsCustomValueType(): void
    {
        $filterDto = TextFilter::new('uid')->setFormTypeOption('value_type', ChoiceType::class)->getAsDto();

        $this->configureUidFilter($filterDto, 'uuid');

        self::assertSame(ChoiceType::class, $filterDto->getFormTypeOption('value_type'));
    }

    public function testConfigureUidPropertiesIgnoresCustomFormTypes(): void
    {
        $filterDto = TextFilter::new('uid')->setFormType(TextType::class)->getAsDto();
        $formTypeOptions = $filterDto->getFormTypeOptions();

        $this->configureUidFilter($filterDto, 'uuid');

        self::assertSame($formTypeOptions, $filterDto->getFormTypeOptions());
    }

    public function testConfigureIgnoresUuidTypesOfOtherPackages(): void
    {
        $doctrine = $this->createStub(ManagerRegistry::class);
        $doctrine->method('getManagerForClass')->willReturn($this->createEntityManagerWithTypes(['uuid' => new GuidType()]));

        $filterDto = TextFilter::new('uid')->getAsDto();
        $formTypeOptions = $filterDto->getFormTypeOptions();

        $this->configureUidFilter($filterDto, 'uuid', $doctrine);

        self::assertSame($formTypeOptions, $filterDto->getFormTypeOptions());
    }

    public function testConfigureIgnoresUnmappedProperties(): void
    {
        $associationResolver = $this->createStub(NestedAssociationResolverInterface::class);
        $associationResolver->method('resolveNestedAssociations')->willThrowException(new \InvalidArgumentException());

        $filterDto = new FilterDto();
        $filterDto->setProperty('customProperty');

        (new TextConfigurator($associationResolver))->configure($filterDto, null, new EntityDto('App\Entity\Post', $this->createStub(ClassMetadata::class)), $this->createAdminContext());

        self::assertSame([], $filterDto->getFormTypeOptions());
    }

    #[IgnoreDeprecations]
    public function testConfigureWithoutAssociationResolverOnlySupportsRootProperties(): void
    {
        $this->expectUserDeprecationMessage('Since easycorp/easyadmin-bundle 5.7.0: Not passing an instance of "'.NestedAssociationResolverInterface::class.'" as the first argument of "'.TextConfigurator::class.'::__construct()" is deprecated and it will be required in EasyAdmin 6.0.');
        $configurator = new TextConfigurator();
        $entityDto = $this->createEntityDto('content', Types::TEXT);

        $rootFilterDto = new FilterDto();
        $rootFilterDto->setProperty('content');
        $configurator->configure($rootFilterDto, null, $entityDto, $this->createAdminContext());

        $nestedFilterDto = new FilterDto();
        $nestedFilterDto->setProperty('author.content');
        $configurator->configure($nestedFilterDto, null, $entityDto, $this->createAdminContext());

        self::assertSame(TextareaType::class, $rootFilterDto->getFormTypeOption('value_type'));
        self::assertSame([], $nestedFilterDto->getFormTypeOptions());
    }

    private function configureUidFilter(FilterDto $filterDto, string $doctrineType, ?ManagerRegistry $doctrine = null): void
    {
        $entityDto = $this->createEntityDto('uid', $doctrineType);
        $associationResolver = $this->createStub(NestedAssociationResolverInterface::class);
        $associationResolver->method('resolveNestedAssociations')->willReturn(new ResolvedPropertyDto($entityDto, null, 'uid'));

        (new TextConfigurator($associationResolver, $doctrine))->configure($filterDto, null, $entityDto, $this->createAdminContext());
    }

    private function createEntityDto(string $propertyName, string $doctrineType): EntityDto
    {
        // Doctrine ORM 2.x uses arrays, Doctrine ORM 3.x uses FieldMapping objects
        $fieldMapping = class_exists(FieldMapping::class)
            ? new FieldMapping($doctrineType, $propertyName, $propertyName)
            : ['fieldName' => $propertyName, 'type' => $doctrineType, 'columnName' => $propertyName];

        $classMetadata = $this->createStub(ClassMetadata::class);
        $classMetadata->method('getTypeOfField')->willReturnMap([[$propertyName, $doctrineType]]);
        $classMetadata->fieldMappings = [$propertyName => $fieldMapping];

        return new EntityDto('App\Entity\User', $classMetadata);
    }

    private function createAdminContext(): AdminContext
    {
        return new AdminContext(
            RequestContext::forTesting(),
            CrudContext::forTesting(),
            DashboardContext::forTesting(),
            I18nContext::forTesting(),
        );
    }
}
