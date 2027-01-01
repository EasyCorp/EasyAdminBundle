<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Field;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\MoneyConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\CurrencyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Form\DataTransformer\MoneyToNumericTransformer;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\EaMoneyType;
use EasyCorp\Bundle\EasyAdminBundle\Intl\IntlFormatter;
use Money\Currency;
use Money\Money;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Forms;

final class MoneyFieldTest extends AbstractFieldTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->configurator = new MoneyConfigurator(new IntlFormatter(), static::getContainer()->get('property_accessor'));
    }

    public function testFieldWithoutCurrency(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Crud::setCurrency()');

        $field = MoneyField::new('foo')->setValue(100);
        $this->configure($field);
    }

    public function testNullFieldWithoutCurrency(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $field = MoneyField::new('foo')->setValue(null);
        $this->configure($field);
    }

    public function testFieldWithNullValues(): void
    {
        $field = MoneyField::new('foo')->setValue(null)->setCurrency('EUR');
        $fieldDto = $this->configure($field);

        self::assertSame('EUR', $fieldDto->getCustomOption(MoneyField::OPTION_CURRENCY));
    }

    public function testFieldWithWrongCurrency(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $field = MoneyField::new('foo')->setValue(100)->setCurrency('THIS_DOES_NOT_EXIST');
        $this->configure($field);
    }

    public function testFieldWithNoCurrency(): void
    {
        $field = MoneyField::new('foo')->setValue(100)->setCurrency(CurrencyField::CURRENCY_NONE);
        $fieldDto = $this->configure($field);

        self::assertSame('XXX', $fieldDto->getCustomOption(MoneyField::OPTION_CURRENCY));
        self::assertSame('XXX', $fieldDto->getFormTypeOption('currency'));
        self::assertStringContainsString('¤', $fieldDto->getFormattedValue());
    }

    public function testFieldWithHardcodedCurrency(): void
    {
        $field = MoneyField::new('foo')->setValue(100)->setCurrency('EUR');
        $fieldDto = $this->configure($field);

        self::assertSame('EUR', $fieldDto->getCustomOption(MoneyField::OPTION_CURRENCY));
        self::assertSame('EUR', $fieldDto->getFormTypeOption('currency'));
    }

    protected function getEntityDto(): EntityDto
    {
        $reflectedClass = new \ReflectionClass(EntityDto::class);
        $entityDto = $reflectedClass->newInstanceWithoutConstructor();
        $primaryKeyValueProperty = $reflectedClass->getProperty('primaryKeyValue');
        $primaryKeyValueProperty->setValue($entityDto, 1);
        $fqcnProperty = $reflectedClass->getProperty('fqcn');
        $fqcnProperty->setValue($entityDto, 'App\Entity\MyEntity');
        $instanceProperty = $reflectedClass->getProperty('entityInstance');
        $instanceProperty->setValue($entityDto, new class {
            public int $id = 1;
            public string $bar = 'USD';
            public ?string $nullCurrency = null;
        });

        return $this->entityDto = $entityDto;
    }

    public function testFieldWithPropertyPathCurrency(): void
    {
        $field = MoneyField::new('foo')->setValue(100)->setCurrencyPropertyPath('bar');
        $fieldDto = $this->configure($field);

        self::assertSame('USD', $fieldDto->getFormTypeOption('currency'));
    }

    public function testFieldDecimals(): void
    {
        $field = MoneyField::new('foo')->setValue(100)->setCurrency('EUR');
        $fieldDto = $this->configure($field);
        self::assertSame(2, $fieldDto->getCustomOption('numDecimals'));
        self::assertSame(2, $fieldDto->getFormTypeOption('scale'));

        $field->setNumDecimals(3);
        $fieldDto = $this->configure($field);
        self::assertSame(3, $fieldDto->getCustomOption('numDecimals'));
        self::assertSame(3, $fieldDto->getFormTypeOption('scale'));
    }

    public function testFieldsDefaultsToCents(): void
    {
        $field = MoneyField::new('foo')->setValue(100)->setCurrency('EUR');
        $fieldDto = $this->configure($field);

        self::assertSame('€1.00', $fieldDto->getFormattedValue());
        self::assertSame(100, $fieldDto->getFormTypeOption('divisor'));
    }

    public function testFieldCents(): void
    {
        $field = MoneyField::new('foo')->setValue(100)->setCurrency('EUR');
        $field->setStoredAsCents(false);
        $fieldDto = $this->configure($field);

        self::assertSame('€100.00', $fieldDto->getFormattedValue());
        self::assertSame(1, $fieldDto->getFormTypeOption('divisor'));
    }

    public function testFieldWithCustomDivisor(): void
    {
        $field = MoneyField::new('foo')->setValue(725)->setCurrency('EUR');
        $field->setFormTypeOption('divisor', 10000);
        $fieldDto = $this->configure($field);

        self::assertSame('€0.07', $fieldDto->getFormattedValue());
        self::assertSame(10000, $fieldDto->getFormTypeOption('divisor'));
    }

    #[TestWith(['123456789012345', 100, true])]
    #[TestWith(['-123456789012345', 100, true])]
    #[TestWith(['1000000000000000', 100, true])]
    #[TestWith(['1000000000000003', 100, true])]
    #[TestWith(['7036874417766401', 1, true])]
    #[TestWith(['7036874417766401', 100, false])]
    public function testSubmittingALargeMoneyAmount(string $amount, int $divisor, bool $valid): void
    {
        if (4 === \PHP_INT_SIZE) {
            self::markTestSkipped('This test requires 64-bit integers.');
        }

        $money = Money::USD($amount);
        $field = $this->configure(MoneyField::new('price')->setValue($money)->setFormTypeOption('divisor', $divisor));
        $form = Forms::createFormFactory()->create($field->getFormType(), null, $field->getFormTypeOptions());
        $form->setData($money);
        $form->submit($form->getViewData());

        self::assertSame($valid, $form->isValid());
        self::assertEquals($valid ? $money : null, $form->getData());
    }

    #[TestWith(['1.234.567.890.123,46', '123456789012346'])]
    #[TestWith(['1.234.567.890.123,456', null])]
    public function testSubmittingALargeLocalizedMoneyAmount(string $submitted, ?string $expected): void
    {
        if (4 === \PHP_INT_SIZE) {
            self::markTestSkipped('This test requires 64-bit integers.');
        }

        $locale = \Locale::getDefault();
        try {
            \Locale::setDefault('de_DE');
            $form = Forms::createFormFactory()->create(EaMoneyType::class, null, [
                'ea_money_object' => true,
                'currency' => 'EUR',
                'divisor' => 100,
                'grouping' => true,
                'scale' => 3,
            ]);
            $form->submit($submitted);

            self::assertSame(null !== $expected, $form->isValid());
            self::assertEquals(null === $expected ? null : Money::EUR($expected), $form->getData());
        } finally {
            \Locale::setDefault($locale);
        }
    }

    public function testMoneyAmountOutsideTheIntegerRangeIsNotClamped(): void
    {
        $money = Money::USD('10000000000000000000');
        $field = $this->configure(MoneyField::new('price')->setValue($money));

        self::assertSame('100000000000000000.00 USD', $field->getFormattedValue());

        $field = $this->configure(MoneyField::new('price')->setValue($money)->setFormTypeOption('divisor', 1000));
        self::assertSame('10000000000000000.00 USD', $field->getFormattedValue());
    }

    public function testNativeIntegerLimitsAreAccepted(): void
    {
        $transformer = new MoneyToNumericTransformer('USD');
        self::assertSame(\PHP_INT_MAX, $transformer->transform(Money::USD(\PHP_INT_MAX)));
        self::assertSame(\PHP_INT_MIN, $transformer->transform(Money::USD(\PHP_INT_MIN)));
    }

    #[TestWith([1.5])]
    #[TestWith([1e20])]
    #[TestWith([-1e20])]
    public function testInvalidMinorUnitsAreRejected(float $amount): void
    {
        $this->expectException(TransformationFailedException::class);

        (new MoneyToNumericTransformer('USD'))->reverseTransform($amount);
    }

    #[TestWith(['9223372036854775808'])]
    #[TestWith(['-9223372036854775809'])]
    public function testMoneyAmountOutsideTheIntegerRangeCannotBeEdited(string $amount): void
    {
        $this->expectException(TransformationFailedException::class);

        (new MoneyToNumericTransformer('USD'))->transform(Money::USD($amount));
    }

    public function testFieldWithMoneyObject(): void
    {
        $money = new Money('500', new Currency('EUR'));
        $field = MoneyField::new('foo')->setValue($money);
        $fieldDto = $this->configure($field);

        self::assertSame('€5.00', $fieldDto->getFormattedValue());
        self::assertSame(EaMoneyType::class, $fieldDto->getFormType());
        self::assertSame('EUR', $fieldDto->getFormTypeOption('currency'));
        self::assertTrue($fieldDto->getFormTypeOption('ea_money_object'));
        self::assertSame(100, $fieldDto->getFormTypeOption('divisor'));
    }

    #[TestWith(['ZZZ'])]
    #[TestWith(['X'])]
    public function testFieldWithMoneyObjectInUnknownCurrency(string $currencyCode): void
    {
        $money = new Money('500', new Currency($currencyCode));
        $field = MoneyField::new('foo')->setValue($money);
        $fieldDto = $this->configure($field);

        self::assertSame('5.00 '.$currencyCode, $fieldDto->getFormattedValue());
        self::assertSame($currencyCode, $fieldDto->getFormTypeOption('currency'));
        self::assertSame(100, $fieldDto->getFormTypeOption('divisor'));
    }

    public function testFieldWithMoneyObjectAndExplicitCurrency(): void
    {
        $money = new Money('500', new Currency('EUR'));
        $field = MoneyField::new('foo')->setValue($money)->setCurrency('USD');
        $fieldDto = $this->configure($field);

        self::assertSame('USD', $fieldDto->getFormTypeOption('currency'));
        self::assertSame(EaMoneyType::class, $fieldDto->getFormType());
    }

    public function testFieldWithMoneyObjectNull(): void
    {
        $field = MoneyField::new('foo')->setValue(null)->useMoneyObject()->setCurrency('EUR');
        $fieldDto = $this->configure($field);

        self::assertSame(EaMoneyType::class, $fieldDto->getFormType());
        self::assertSame('EUR', $fieldDto->getFormTypeOption('currency'));
        self::assertTrue($fieldDto->getFormTypeOption('ea_money_object'));
    }

    public function testFieldWithMoneyObjectAndCustomDivisor(): void
    {
        $money = new Money('7500', new Currency('EUR'));
        $field = MoneyField::new('foo')->setValue($money);
        $field->setFormTypeOption('divisor', 1000);
        $fieldDto = $this->configure($field);

        self::assertSame('€7.50', $fieldDto->getFormattedValue());
        self::assertSame(1000, $fieldDto->getFormTypeOption('divisor'));
        self::assertSame(EaMoneyType::class, $fieldDto->getFormType());
    }

    #[TestWith([100])]
    #[TestWith([null])]
    public function testDefaultCurrency(?int $value): void
    {
        $fieldDto = $this->configureWithDefaultCurrency(MoneyField::new('foo')->setValue($value));

        self::assertSame('GBP', $fieldDto->getFormTypeOption('currency'));
        self::assertSame(null === $value ? null : '£1.00', $fieldDto->getFormattedValue());
    }

    public function testFieldCurrencyOverridesDefaultCurrency(): void
    {
        $fieldDto = $this->configureWithDefaultCurrency(MoneyField::new('foo')->setValue(100)->setCurrency('EUR'));

        self::assertSame('EUR', $fieldDto->getFormTypeOption('currency'));
    }

    public function testPropertyPathCurrencyOverridesDefaultCurrency(): void
    {
        $fieldDto = $this->configureWithDefaultCurrency(MoneyField::new('foo')->setValue(100)->setCurrencyPropertyPath('bar'));

        self::assertSame('USD', $fieldDto->getFormTypeOption('currency'));
    }

    #[TestWith([100])]
    #[TestWith([null])]
    public function testDefaultCurrencyIsUsedWhenPropertyPathIsNull(?int $value): void
    {
        $fieldDto = $this->configureWithDefaultCurrency(MoneyField::new('foo')->setValue($value)->setCurrencyPropertyPath('nullCurrency'));

        self::assertSame('GBP', $fieldDto->getFormTypeOption('currency'));
    }

    public function testNullPropertyPathWithoutDefaultCurrency(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot be null');

        $this->configure(MoneyField::new('foo')->setValue(100)->setCurrencyPropertyPath('nullCurrency'));
    }

    public function testDefaultCurrencyDoesNotHideUnreadablePropertyPath(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('is not readable');

        $this->configureWithDefaultCurrency(MoneyField::new('foo')->setValue(100)->setCurrencyPropertyPath('thisDoesNotExist'));
    }

    public function testMoneyObjectCurrencyOverridesDefaultCurrency(): void
    {
        $fieldDto = $this->configureWithDefaultCurrency(MoneyField::new('foo')->setValue(new Money('500', new Currency('EUR'))));

        self::assertSame('EUR', $fieldDto->getFormTypeOption('currency'));
        self::assertSame('€5.00', $fieldDto->getFormattedValue());
    }

    #[TestWith(['bar', 'USD'])]
    #[TestWith(['nullCurrency', 'EUR'])]
    #[TestWith(['thisDoesNotExist', 'EUR'])]
    public function testCurrencyPriorityWithPropertyPathMoneyObjectAndDefault(string $propertyPath, string $expectedCurrencyCode): void
    {
        $field = MoneyField::new('foo')->setValue(new Money('500', new Currency('EUR')))->setCurrencyPropertyPath($propertyPath);
        $fieldDto = $this->configureWithDefaultCurrency($field);

        self::assertSame($expectedCurrencyCode, $fieldDto->getFormTypeOption('currency'));
    }

    #[TestWith(['bar', 'USD'])]
    #[TestWith(['nullCurrency', 'GBP'])]
    #[TestWith(['thisDoesNotExist', 'GBP'])]
    public function testCurrencyPriorityWithPropertyPathAndNullMoneyObject(string $propertyPath, string $expectedCurrencyCode): void
    {
        $field = MoneyField::new('foo')->setValue(null)->useMoneyObject()->setCurrencyPropertyPath($propertyPath);
        $fieldDto = $this->configureWithDefaultCurrency($field);

        self::assertSame($expectedCurrencyCode, $fieldDto->getFormTypeOption('currency'));
    }

    public function testDefaultCurrencyIsUsedWhenMoneyObjectIsNull(): void
    {
        $fieldDto = $this->configureWithDefaultCurrency(MoneyField::new('foo')->setValue(null)->useMoneyObject(), 'JPY');

        self::assertSame('JPY', $fieldDto->getFormTypeOption('currency'));
        self::assertSame(1, $fieldDto->getFormTypeOption('divisor'));
    }

    private function configureWithDefaultCurrency(MoneyField $field, string $currencyCode = 'GBP'): FieldDto
    {
        $adminContext = $this->getAdminContext(Crud::PAGE_INDEX, 'en', Action::INDEX);
        $adminContext->getCrud()->setCurrency($currencyCode);

        $fieldDto = $field->getAsDto();
        $this->configurator->configure($fieldDto, $this->getEntityDto(), $adminContext);

        return $fieldDto;
    }
}
