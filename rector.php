<?php

use Rector\CodeQuality\Rector\BooleanNot\NegatedAndsToPositiveOrsRector;
use Rector\CodeQuality\Rector\BooleanNot\SimplifyDeMorganBinaryRector;
use Rector\CodeQuality\Rector\BooleanOr\RepeatedOrEqualToInArrayRector;
use Rector\CodeQuality\Rector\Catch_\ThrowWithPreviousExceptionRector;
use Rector\CodeQuality\Rector\FunctionLike\SimplifyUselessVariableRector;
use Rector\CodingStyle\Rector\Assign\SplitDoubleAssignRector;
use Rector\CodingStyle\Rector\FuncCall\FunctionFirstClassCallableRector;
use Rector\CodingStyle\Rector\FuncCall\StrictArraySearchRector;
use Rector\CodingStyle\Rector\String_\SimplifyQuoteEscapeRector;
use Rector\CodingStyle\Rector\String_\UseClassKeywordForClassNameResolutionRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveArgumentFromDefaultParentCallRector;
use Rector\Doctrine\CodeQuality\Rector\Property\ColumnTypeToTypesConstantRector;
use Rector\Doctrine\CodeQuality\Rector\Property\TypedPropertyFromToOneRelationTypeRector;
use Rector\EarlyReturn\Rector\If_\RemoveAlwaysElseRector;
use Rector\Php55\Rector\Class_\ClassConstantToSelfClassRector;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Php70\Rector\Variable\WrapVariableVariableNameInCurlyBracesRector;
use Rector\Php74\Rector\Assign\NullCoalescingOperatorRector;
use Rector\Php74\Rector\If_\IfToNullCoalescingAssignRector;
use Rector\Php80\Rector\Catch_\RemoveUnusedVariableInCatchRector;
use Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector;
use Rector\Php80\Rector\Class_\StringableForToStringRector;
use Rector\Php80\Rector\Ternary\GetDebugTypeRector;
use Rector\Php80\Rector\Ternary\TernaryToNullsafeCoalesceRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;
use Rector\Php82\Rector\Class_\ReadOnlyClassRector;
use Rector\PHPUnit\CodeQuality\Rector\Class_\TypeWillReturnCallableArrowFunctionRector;
use Rector\PHPUnit\CodeQuality\Rector\ClassMethod\AddKeysExistsAssertForKeyUseRector;
use Rector\PHPUnit\CodeQuality\Rector\ClassMethod\BareCreateMockAssignToDirectUseRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\WithCallbackIdenticalToStandaloneAssertsRector;
use Rector\PHPUnit\PHPUnit120\Rector\Class_\AssertIsTypeMethodCallRector;
use Rector\Privatization\Rector\Class_\FinalizeTestCaseClassRector;
use Rector\Privatization\Rector\MethodCall\PrivatizeLocalGetterToPropertyRector;
use Rector\Privatization\Rector\Property\PrivatizeFinalClassPropertyRector;
use Rector\TypeDeclaration\Rector\ArrowFunction\AddArrowFunctionReturnTypeRector;
use Rector\TypeDeclaration\Rector\Closure\ClosureReturnTypeRector;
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
    ->withRules([
        AddArrowFunctionReturnTypeRector::class,
        AddKeysExistsAssertForKeyUseRector::class,
        AddReturnDocblockForCommonObjectDenominatorRector::class,
        ArrayToFirstClassCallableRector::class,
        AssertIsTypeMethodCallRector::class,
        BareCreateMockAssignToDirectUseRector::class,
        ClassConstantToSelfClassRector::class,
        ClassPropertyAssignToConstructorPromotionRector::class,
        ClosureReturnTypeRector::class,
        ColumnTypeToTypesConstantRector::class,
        DocblockVarArrayFromPropertyDefaultsRector::class,
        FinalizeTestCaseClassRector::class,
        FunctionFirstClassCallableRector::class,
        GetDebugTypeRector::class,
        IfToNullCoalescingAssignRector::class,
        MergePhpstanDocTagIntoNativeRector::class,
        NarrowArrayCollectionUnionReturnDocblockRector::class,
        NegatedAndsToPositiveOrsRector::class,
        NullCoalescingOperatorRector::class,
        PrivatizeFinalClassPropertyRector::class,
        PrivatizeLocalGetterToPropertyRector::class,
        ReadOnlyClassRector::class,
        RemoveAlwaysElseRector::class,
        RemoveArgumentFromDefaultParentCallRector::class,
        RemoveUnusedVariableInCatchRector::class,
        RepeatedOrEqualToInArrayRector::class,
        SimplifyDeMorganBinaryRector::class,
        SimplifyQuoteEscapeRector::class,
        SimplifyUselessVariableRector::class,
        SplitDoubleAssignRector::class,
        StrictArraySearchRector::class,
        StringClassNameToClassConstantRector::class,
        StringableForToStringRector::class,
        TernaryToNullsafeCoalesceRector::class,
        ThrowWithPreviousExceptionRector::class,
        TypeWillReturnCallableArrowFunctionRector::class,
        TypedPropertyFromToOneRelationTypeRector::class,
        UseClassKeywordForClassNameResolutionRector::class,
        WithCallbackIdenticalToStandaloneAssertsRector::class,
        WrapVariableVariableNameInCurlyBracesRector::class,
    ])
    ->withSkip([
        // the security listener would turn the previous AccessDeniedException into a 403 response
        ThrowWithPreviousExceptionRector::class => [
            __DIR__.'/src/Controller/AbstractCrudController.php',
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
;
