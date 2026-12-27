<?php

use Rector\CodeQuality\Rector\Catch_\ThrowWithPreviousExceptionRector;
use Rector\CodeQuality\Rector\Class_\ConvertStaticToSelfRector;
use Rector\CodeQuality\Rector\Concat\DirnameDirConcatStringToDirectStringPathRector;
use Rector\CodeQuality\Rector\If_\ExplicitNullableObjectInstanceRector;
use Rector\CodingStyle\Rector\Assign\SplitDoubleAssignRector;
use Rector\CodingStyle\Rector\FuncCall\StrictArraySearchRector;
use Rector\CodingStyle\Rector\String_\SimplifyQuoteEscapeRector;
use Rector\CodingStyle\Rector\String_\UseClassKeywordForClassNameResolutionRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\Assign\RemoveUnusedVariableAssignRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveEmptyClassMethodRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPublicMethodParameterRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUselessParamTagRector;
use Rector\DeadCode\Rector\If_\RemoveAlwaysTrueIfConditionRector;
use Rector\DeadCode\Rector\Property\RemoveUnusedPrivatePropertyRector;
use Rector\Doctrine\Set\DoctrineSetList;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector;
use Rector\PHPUnit\CodeQuality\Rector\Class_\PreferPHPUnitThisCallRector;
use Rector\PHPUnit\CodeQuality\Rector\ClassMethod\AddKeysExistsAssertForKeyUseRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\StringCastAssertStringContainsStringRector;
use Rector\PHPUnit\CodeQuality\Rector\StmtsAwareInterface\DeclareStrictTypesTestsRector;
use Rector\PHPUnit\PHPUnit60\Rector\ClassMethod\AddDoesNotPerformAssertionToNonAssertingTestRector;
use Rector\Symfony\CodeQuality\Rector\Class_\EventSubscriberToAttributeRector;
use Rector\Symfony\Symfony51\Rector\String_\PreviousAdminRoleToIsImpersonatorRector;
use Rector\Symfony\Symfony73\Rector\Class_\AuthorizationCheckerToAccessDecisionManagerInVoterRector;
use Rector\TypeDeclaration\Rector\ArrowFunction\AddArrowFunctionReturnTypeRector;
use Rector\TypeDeclaration\Rector\Closure\ClosureReturnTypeRector;
use Rector\TypeDeclaration\Rector\StmtsAwareInterface\SafeDeclareStrictTypesRector;
use Rector\TypeDeclarationDocblocks\Rector\Class_\DocblockVarArrayFromPropertyDefaultsRector;
use Rector\TypeDeclarationDocblocks\Rector\ClassMethod\AddReturnDocblockForCommonObjectDenominatorRector;
use Rector\TypeDeclarationDocblocks\Rector\ClassMethod\NarrowArrayCollectionUnionReturnDocblockRector;
use Rector\TypeDeclarationDocblocks\Rector\Property\MergePhpstanDocTagIntoNativeRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/config',
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withImportNames(importShortClasses: false)
    ->withPhpSets()
    ->withAttributesSets()
    ->withComposerBased(twig: true, doctrine: true, phpunit: true, symfony: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        privatization: true,
        phpunitCodeQuality: true,
        phpunitMockToStub: true,
        doctrineCodeQuality: true,
        symfonyCodeQuality: true,
    )
    ->withRules([
        AddKeysExistsAssertForKeyUseRector::class,
        AddReturnDocblockForCommonObjectDenominatorRector::class,
        ClassPropertyAssignToConstructorPromotionRector::class,
        DocblockVarArrayFromPropertyDefaultsRector::class,
        MergePhpstanDocTagIntoNativeRector::class,
        NarrowArrayCollectionUnionReturnDocblockRector::class,
        SimplifyQuoteEscapeRector::class,
        SplitDoubleAssignRector::class,
        StrictArraySearchRector::class,
        StringClassNameToClassConstantRector::class,
        UseClassKeywordForClassNameResolutionRector::class,
    ])
    ->withSets([DoctrineSetList::TYPED_COLLECTIONS])
    ->withSkip([
        // AGENTS.md: no declare(strict_types=1)
        DeclareStrictTypesTestsRector::class,
        SafeDeclareStrictTypesRector::class,
        // keep the assert arguments as they are
        StringCastAssertStringContainsStringRector::class,
        // keep the project code style
        ConvertStaticToSelfRector::class,
        DirnameDirConcatStringToDirectStringPathRector::class,
        ExplicitNullableObjectInstanceRector::class,
        PreferPHPUnitThisCallRector::class,

        // the services are registered and tagged by hand in config/services.php
        EventSubscriberToAttributeRector::class,
        AuthorizationCheckerToAccessDecisionManagerInVoterRector::class,

        // the test apps run on older Symfony versions in CI
        RemoveAlwaysTrueIfConditionRector::class => [
            __DIR__.'/tests/Functional/Apps/*/config/packages/framework.php',
        ],
        // the controller resolver returns these as [$controller, 'index'] callables
        RemoveEmptyClassMethodRector::class => [
            __DIR__.'/tests/Unit/Factory/ControllerFactoryTest.php',
        ],
        // a previous AccessDeniedException would turn the 400 response into 403
        ThrowWithPreviousExceptionRector::class => [
            __DIR__.'/src/Controller/AbstractCrudController.php',
        ],
        // public API
        RemoveUnusedPublicMethodParameterRector::class => [
            __DIR__.'/src/Dto/CrudDto.php',
        ],
        // the "false" in the docblock is narrower than the native "bool"
        RemoveUselessParamTagRector::class => [
            __DIR__.'/src/Field/FormField.php',
        ],
        // anonymous classes need the property
        RemoveUnusedPrivatePropertyRector::class => [
            __DIR__.'/tests/Unit/Orm/EntityUpdaterTest.php',
            __DIR__.'/tests/Unit/Twig/EasyAdminTwigExtensionTest.php',
        ],
        // keep the variable names that describe the action groups
        RemoveUnusedVariableAssignRector::class => [
            __DIR__.'/tests/Functional/Apps/DefaultApp/src/Controller/Actions/ActionGroupsEntityCrudController.php',
        ],
        // the tests assert through a dynamic $this->{$assertMethod}() call
        AddDoesNotPerformAssertionToNonAssertingTestRector::class => [
            __DIR__.'/tests/Unit/Intl/IntlFormatterTest.php',
        ],
        // the test checks both roles on purpose
        PreviousAdminRoleToIsImpersonatorRector::class => [
            __DIR__.'/tests/Unit/Security/SecurityVoterTest.php',
        ],

        // these would only add "mixed" or "null" types
        AddArrowFunctionReturnTypeRector::class => [
            __DIR__.'/src/Filter/EntityFilter.php',
            __DIR__.'/tests/Unit/Field/Configurator/ChoiceConfiguratorTest.php',
        ],
        ClosureReturnTypeRector::class => [
            __DIR__.'/tests/Unit/Dto/CrudDtoTest.php',
        ],
    ])
    ->reportUnusedSkips()
;
