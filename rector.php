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
use Rector\TypeDeclarationDocblocks\Rector\Property\MergePhpstanDocTagIntoNativeRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/config',
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withRules([
        ArrayToFirstClassCallableRector::class,
        ClassConstantToSelfClassRector::class,
        ColumnTypeToTypesConstantRector::class,
        FinalizeTestCaseClassRector::class,
        FunctionFirstClassCallableRector::class,
        IfToNullCoalescingAssignRector::class,
        MergePhpstanDocTagIntoNativeRector::class,
        NullCoalescingOperatorRector::class,
        RemoveUnusedVariableInCatchRector::class,
        StringClassNameToClassConstantRector::class,
    ])
;
