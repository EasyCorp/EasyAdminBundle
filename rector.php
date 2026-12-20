<?php

use Rector\CodingStyle\Rector\FuncCall\FunctionFirstClassCallableRector;
use Rector\Config\RectorConfig;
use Rector\Doctrine\CodeQuality\Rector\Property\ColumnTypeToTypesConstantRector;
use Rector\Php55\Rector\Class_\ClassConstantToSelfClassRector;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Php74\Rector\Assign\NullCoalescingOperatorRector;
use Rector\Php74\Rector\If_\IfToNullCoalescingAssignRector;
use Rector\Php80\Rector\Catch_\RemoveUnusedVariableInCatchRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;
use Rector\Privatization\Rector\Class_\FinalizeTestCaseClassRector;
use Rector\TypeDeclaration\Rector\ArrowFunction\AddArrowFunctionReturnTypeRector;
use Rector\TypeDeclaration\Rector\Closure\ClosureReturnTypeRector;
use Rector\TypeDeclarationDocblocks\Rector\Property\MergePhpstanDocTagIntoNativeRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/config',
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withRules([
        AddArrowFunctionReturnTypeRector::class,
        ArrayToFirstClassCallableRector::class,
        ClassConstantToSelfClassRector::class,
        ClosureReturnTypeRector::class,
        ColumnTypeToTypesConstantRector::class,
        FinalizeTestCaseClassRector::class,
        FunctionFirstClassCallableRector::class,
        IfToNullCoalescingAssignRector::class,
        MergePhpstanDocTagIntoNativeRector::class,
        NullCoalescingOperatorRector::class,
        RemoveUnusedVariableInCatchRector::class,
        StringClassNameToClassConstantRector::class,
    ])
    ->withSkip([
        // these would only add "mixed" or "null" types
        AddArrowFunctionReturnTypeRector::class => [
            __DIR__.'/src/Filter/EntityFilter.php',
            __DIR__.'/tests/Unit/Field/Configurator/ChoiceConfiguratorTest.php',
        ],
        ClosureReturnTypeRector::class => [
            __DIR__.'/tests/Unit/Dto/CrudDtoTest.php',
        ],
    ])
;
