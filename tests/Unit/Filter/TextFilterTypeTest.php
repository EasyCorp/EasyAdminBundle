<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Filter;

use EasyCorp\Bundle\EasyAdminBundle\Form\Filter\Type\TextFilterType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\Test\TypeTestCase;

final class TextFilterTypeTest extends TypeTestCase
{
    #[DataProvider('submit')]
    public function test(array $dataToSubmit, array $expectedData): void
    {
        $form = $this->factory->create(TextFilterType::class);
        $form->submit($dataToSubmit);

        $this->assertSame($dataToSubmit, $form->getViewData());
        $this->assertSame($expectedData, $form->getData());
        $this->assertEmpty($form->getExtraData());
        $this->assertTrue($form->isSynchronized());
        $this->assertInstanceOf(TextFilterType::class, $form->getConfig()->getType()->getInnerType());
    }

    /**
     * @param array<string, mixed> $options
     * @param array<string, mixed> $dataToSubmit
     */
    #[DataProvider('malformedData')]
    public function testMalformedDataMakesTheFilterInvalid(array $options, array $dataToSubmit): void
    {
        $form = $this->factory->create(TextFilterType::class, null, $options);
        $form->submit($dataToSubmit);

        $this->assertFalse($form->isSynchronized());
        $this->assertFalse($form->isValid());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function malformedData(): iterable
    {
        yield 'unknown comparison' => [[], ['comparison' => 'bogus', 'value' => 'abc']];
        yield 'array comparison' => [[], ['comparison' => ['like'], 'value' => 'abc']];
        yield 'array value' => [[], ['comparison' => ComparisonType::CONTAINS, 'value' => ['abc']]];
        yield 'array value with starts with' => [[], ['comparison' => ComparisonType::STARTS_WITH, 'value' => ['abc']]];
    }

    public static function submit(): iterable
    {
        yield [
            ['comparison' => ComparisonType::CONTAINS, 'value' => 'abc'],
            ['comparison' => 'like', 'value' => '%abc%'],
        ];
        yield [
            ['comparison' => ComparisonType::NOT_CONTAINS, 'value' => 'abc'],
            ['comparison' => 'not like', 'value' => '%abc%'],
        ];
        yield [
            ['comparison' => ComparisonType::STARTS_WITH, 'value' => 'abc'],
            ['comparison' => 'like', 'value' => 'abc%'],
        ];
        yield [
            ['comparison' => ComparisonType::ENDS_WITH, 'value' => 'abc'],
            ['comparison' => 'like', 'value' => '%abc'],
        ];
        yield 'wildcards of contains are escaped' => [
            ['comparison' => ComparisonType::CONTAINS, 'value' => '50%_a!b[c]'],
            ['comparison' => 'like', 'value' => '%50!%!_a!!b[c]%'],
        ];
        yield 'wildcards of starts with are escaped' => [
            ['comparison' => ComparisonType::STARTS_WITH, 'value' => '5%'],
            ['comparison' => 'like', 'value' => '5!%%'],
        ];
        yield 'wildcards of ends with are escaped' => [
            ['comparison' => ComparisonType::ENDS_WITH, 'value' => 'a_'],
            ['comparison' => 'like', 'value' => '%a!_'],
        ];
        yield 'wildcards of exact comparisons are kept' => [
            ['comparison' => ComparisonType::EQ, 'value' => '50%_a!'],
            ['comparison' => '=', 'value' => '50%_a!'],
        ];
        yield [
            ['comparison' => ComparisonType::EQ, 'value' => 'abc'],
            ['comparison' => '=', 'value' => 'abc'],
        ];
        yield [
            ['comparison' => ComparisonType::NEQ, 'value' => 'abc'],
            ['comparison' => '!=', 'value' => 'abc'],
        ];
    }
}
