<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Filter;

use EasyCorp\Bundle\EasyAdminBundle\Form\Filter\Type\DateTimeFilterType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\Test\TypeTestCase;

final class DateTimeFilterTypeTest extends TypeTestCase
{
    #[DataProvider('submit')]
    public function test(array $options, array $dataToSubmit, array $expectedData, string $expectedError = ''): void
    {
        $form = $this->factory->create(DateTimeFilterType::class, null, $options);
        $form->submit($dataToSubmit);

        if ($form->isValid()) {
            $this->assertEquals($expectedData, $form->getData());
            $this->assertEmpty($form->getExtraData());
            $this->assertTrue($form->isSynchronized());
            $this->assertInstanceOf(DateTimeFilterType::class, $form->getConfig()->getType()->getInnerType());
        } else {
            $this->assertSame($expectedError, $form->getTransformationFailure()->getMessage());
        }
    }

    public function testCustomValueTypeOptionsKeepTheSingleTextWidget(): void
    {
        $form = $this->factory->create(DateTimeFilterType::class, null, [
            'value_type_options' => ['view_timezone' => 'America/New_York'],
        ]);

        $this->assertSame(['view_timezone' => 'America/New_York', 'widget' => 'single_text'], $form->getConfig()->getOption('value_type_options'));
    }

    /**
     * @param array<string, mixed> $options
     * @param array<string, mixed> $dataToSubmit
     */
    #[DataProvider('malformedData')]
    public function testMalformedDataMakesTheFilterInvalid(array $options, array $dataToSubmit): void
    {
        $form = $this->factory->create(DateTimeFilterType::class, null, $options);
        $form->submit($dataToSubmit);

        $this->assertFalse($form->isSynchronized());
        $this->assertFalse($form->isValid());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function malformedData(): iterable
    {
        yield 'unknown comparison' => [[], ['comparison' => 'bogus']];
        yield 'text value' => [[], ['comparison' => ComparisonType::EQ, 'value' => 'abc']];
        yield 'text second value' => [[], ['comparison' => ComparisonType::BETWEEN, 'value' => '2024-01-01T10:00', 'value2' => 'abc']];
    }

    public static function submit(): iterable
    {
        yield 'date range with string input' => [
            ['value_type' => DateType::class, 'value_type_options' => ['input' => 'string']],
            ['comparison' => ComparisonType::BETWEEN, 'value' => '2026-03-01', 'value2' => '2026-03-15'],
            ['comparison' => 'between', 'value' => '2026-03-01', 'value2' => '2026-03-15'],
        ];
        yield 'reversed time range with string input' => [
            ['value_type' => TimeType::class, 'value_type_options' => ['input' => 'string']],
            ['comparison' => ComparisonType::BETWEEN, 'value' => '13:00', 'value2' => '11:00'],
            ['comparison' => 'between', 'value' => '11:00:00', 'value2' => '13:00:00'],
        ];
        yield [
            [],
            ['comparison' => ComparisonType::EQ, 'value' => '2019-06-17 14:39:00', 'value2' => null],
            ['comparison' => '=', 'value' => new \DateTime('2019-06-17 14:39:00'), 'value2' => null],
        ];
        yield [
            ['value_type' => DateType::class],
            ['comparison' => ComparisonType::GT, 'value' => '2019-06-17 14:39:00', 'value2' => null],
            ['comparison' => '>', 'value' => '2019-06-17', 'value2' => null],
        ];
        yield [
            ['value_type' => TimeType::class],
            ['comparison' => ComparisonType::LTE, 'value' => '14:39', 'value2' => null],
            ['comparison' => '<=', 'value' => '14:39:00', 'value2' => null],
        ];
        yield [
            ['value_type' => TimeType::class],
            ['comparison' => ComparisonType::BETWEEN, 'value' => '14:39', 'value2' => '15:00'],
            ['comparison' => 'between', 'value' => '14:39:00', 'value2' => '15:00:00'],
        ];
        yield [
            ['value_type' => TimeType::class],
            ['comparison' => ComparisonType::BETWEEN, 'value' => '15:00', 'value2' => '14:39'],
            ['comparison' => 'between', 'value' => '14:39:00', 'value2' => '15:00:00'],
        ];
        yield [
            ['value_type' => TimeType::class],
            ['comparison' => ComparisonType::BETWEEN, 'value' => '15:00', 'value2' => null],
            ['comparison' => 'between', 'value' => '15:00:00', 'value2' => null],
            'Unable to reverse value for property path "ea_datetime_filter": Two values must be provided when "BETWEEN" comparison is selected.',
        ];
        yield [
            [],
            ['comparison' => ComparisonType::EQ, 'value' => null, 'value2' => null],
            ['comparison' => 'IS NULL', 'value' => null, 'value2' => null],
        ];
        yield [
            [],
            ['comparison' => ComparisonType::NEQ, 'value' => null, 'value2' => null],
            ['comparison' => 'IS NOT NULL', 'value' => null, 'value2' => null],
        ];
        yield [
            [],
            ['comparison' => ComparisonType::GT, 'value' => null, 'value2' => null],
            ['comparison' => 'IS NOT NULL', 'value' => null, 'value2' => null],
        ];
    }
}
