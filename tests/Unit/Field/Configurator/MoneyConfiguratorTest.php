<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Field\Configurator;

use Doctrine\ORM\Mapping\ClassMetadata;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Intl\IntlFormatterInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\MoneyConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Intl\IntlFormatter;
use Money\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Forms;
use Symfony\Component\PropertyAccess\PropertyAccess;

final class MoneyConfiguratorTest extends TestCase
{
    /**
     * The divisor between a Money object's amount (expressed in the smallest currency
     * unit) and the "main unit" value depends on the fraction digits of the currency;
     * it's not always 100 (e.g. JPY has 0 fraction digits and BHD has 3).
     */
    #[DataProvider('provideMoneyValues')]
    public function testDivisorDependsOnCurrencyFractionDigits(Money $value, int $expectedDivisor, string $expectedAmount): void
    {
        $fieldDto = $this->configureField($value);

        $this->assertSame($expectedDivisor, $fieldDto->getFormTypeOption('divisor'));
        $this->assertSame($expectedAmount, $fieldDto->getFormattedValue());
    }

    public static function provideMoneyValues(): \Generator
    {
        yield 'EUR (2 fraction digits)' => [Money::EUR('1250'), 100, '12.5'];
        yield 'JPY (0 fraction digits)' => [Money::JPY('1000'), 1, '1000'];
        yield 'BHD (3 fraction digits)' => [Money::BHD('12345'), 1000, '12.345'];
    }

    #[DataProvider('provideMoneyValues')]
    public function testUnchangedAmountKeepsItsMinorUnits(Money $value, int $expectedDivisor, string $expectedAmount): void
    {
        $field = MoneyField::new('price')->useMoneyObject()->setValue($value)->getAsDto();
        $formatter = new IntlFormatter();
        $configurator = new MoneyConfigurator($formatter, PropertyAccess::createPropertyAccessor());
        $configurator->configure($field, new EntityDto(\stdClass::class, new ClassMetadata(\stdClass::class)), AdminContext::forTesting());

        $this->assertSame($expectedDivisor, $field->getFormTypeOption('divisor'));
        $form = Forms::createFormFactory()->create($field->getFormType(), null, $field->getFormTypeOptions());
        $form->setData($value);
        $form->submit($form->getViewData());

        $this->assertTrue($form->isValid());
        $this->assertEquals($value, $form->getData());
        $this->assertSame($formatter->formatCurrency((float) $expectedAmount, $value->getCurrency()->getCode()), $field->getFormattedValue());
    }

    public function testExplicitDivisorIsNotOverridden(): void
    {
        $fieldDto = $this->configureField(Money::JPY('1000'), customDivisor: 100);

        $this->assertSame(100, $fieldDto->getFormTypeOption('divisor'));
        $this->assertSame(2, $fieldDto->getFormTypeOption('scale'));
    }

    public function testExplicitPrecisionIsNotOverridden(): void
    {
        $field = $this->configureField(Money::BHD('12345'), numDecimals: 2);

        $this->assertSame(2, $field->getFormTypeOption('scale'));
    }

    private function configureField(Money $value, ?int $customDivisor = null, ?int $numDecimals = null): FieldDto
    {
        $field = MoneyField::new('price');
        if (null !== $numDecimals) {
            $field->setNumDecimals($numDecimals);
        }
        if (null !== $customDivisor) {
            $field->setFormTypeOption('divisor', $customDivisor);
        }

        $fieldDto = $field->getAsDto();
        $fieldDto->setValue($value);

        // return the raw amount so tests can assert the exact value passed to the formatter
        $intlFormatter = $this->createMock(IntlFormatterInterface::class);
        $intlFormatter->method('formatCurrency')->willReturnCallback(static fn (int|float $amount): string => (string) $amount);

        $configurator = new MoneyConfigurator($intlFormatter, PropertyAccess::createPropertyAccessor());
        $entityDto = new EntityDto(\stdClass::class, new ClassMetadata(\stdClass::class));
        $configurator->configure($fieldDto, $entityDto, AdminContext::forTesting());

        return $fieldDto;
    }
}
