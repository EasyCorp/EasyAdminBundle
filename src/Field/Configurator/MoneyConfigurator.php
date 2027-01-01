<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Field\Configurator;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Intl\IntlFormatterInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\CurrencyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\EaMoneyType;
use Money\Currencies\CurrencyList;
use Money\Formatter\DecimalMoneyFormatter;
use Money\Money;
use Symfony\Component\Intl\Currencies;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final readonly class MoneyConfigurator implements FieldConfiguratorInterface
{
    public const DEFAULT_DIVISOR = 100;

    public function __construct(
        private IntlFormatterInterface $intlFormatter,
        private PropertyAccessorInterface $propertyAccessor,
    ) {
    }

    public function supports(FieldDto $field, EntityDto $entityDto): bool
    {
        return MoneyField::class === $field->getFieldFqcn();
    }

    public function configure(FieldDto $field, EntityDto $entityDto, AdminContext $context): void
    {
        $defaultCurrencyCode = $context->getCrud()?->getCurrency();

        if ($this->shouldUseMoneyObject($field)) {
            $this->configureForMoneyObject($field, $entityDto, $defaultCurrencyCode);
        } else {
            $this->configureForScalarValue($field, $entityDto, $defaultCurrencyCode);
        }
    }

    private function shouldUseMoneyObject(FieldDto $field): bool
    {
        if (null !== $configOption = $field->getCustomOption(MoneyField::OPTION_USE_MONEY_OBJECT)) {
            return $configOption;
        }

        return $field->getValue() instanceof Money;
    }

    private function configureForMoneyObject(FieldDto $field, EntityDto $entityDto, ?string $defaultCurrencyCode): void
    {
        $value = $field->getValue();

        // determine currency: explicit setCurrency() takes priority, then the property path,
        // then the Money object's currency and finally the default currency of the CRUD config
        $currencyCode = $field->getCustomOption(MoneyField::OPTION_CURRENCY);
        if (null === $currencyCode && null !== $currencyPropertyPath = $field->getCustomOption(MoneyField::OPTION_CURRENCY_PROPERTY_PATH)) {
            $entityInstance = $entityDto->getInstance();
            if (null !== $entityInstance && $this->propertyAccessor->isReadable($entityInstance, $currencyPropertyPath)) {
                $currencyCode = $this->propertyAccessor->getValue($entityInstance, $currencyPropertyPath);
            }
        }
        if (null === $currencyCode && $value instanceof Money) {
            $currencyCode = $value->getCurrency()->getCode();
        }
        $currencyCode ??= $defaultCurrencyCode;

        $field->setFormType(EaMoneyType::class);
        $field->setFormTypeOption('currency', $currencyCode);
        $field->setFormTypeOption('ea_money_object', true);

        // Money stores amounts in the smallest currency unit (e.g. 0 digits for JPY, 3 for BHD)
        $fractionDigits = null !== $currencyCode && Currencies::exists($currencyCode) ? Currencies::getFractionDigits($currencyCode) : 2;
        $currencyDivisor = 10 ** $fractionDigits;
        $field->setFormTypeOptionIfNotSet('divisor', $currencyDivisor);
        $divisor = $field->getFormTypeOption('divisor');
        $numDecimals = $this->configureScale($field, $divisor === $currencyDivisor ? $fractionDigits : 2);

        if (null === $value) {
            return;
        }

        $minorUnits = filter_var($value->getAmount(), \FILTER_VALIDATE_INT);
        if (false === $minorUnits) {
            // use decimal arithmetic when casting to an integer would clamp the amount
            $formatter = new DecimalMoneyFormatter(new CurrencyList([$value->getCurrency()->getCode() => $numDecimals]));
            $displayAmount = $value->multiply(10 ** $numDecimals)->divide($divisor);
            $field->setFormattedValue($formatter->format($displayAmount).' '.$currencyCode);

            return;
        }

        $amount = $minorUnits / $divisor;
        $field->setFormattedValue($this->formatAmount($amount, $currencyCode, $numDecimals));
    }

    private function configureForScalarValue(FieldDto $field, EntityDto $entityDto, ?string $defaultCurrencyCode): void
    {
        $currencyCode = $this->getCurrency($field, $entityDto, $defaultCurrencyCode);
        $field->setFormTypeOption('currency', $currencyCode);

        $numDecimals = $this->configureScale($field, 2);

        $isStoredAsCents = true === $field->getCustomOption(MoneyField::OPTION_STORED_AS_CENTS);
        $field->setFormTypeOptionIfNotSet('divisor', $isStoredAsCents ? self::DEFAULT_DIVISOR : 1);

        if (null === $field->getValue()) {
            return;
        }

        $divisor = $field->getFormTypeOption('divisor');
        $amount = $field->getValue() / $divisor;
        $field->setFormattedValue($this->formatAmount($amount, $currencyCode, $numDecimals));
    }

    private function configureScale(FieldDto $field, int $default): int
    {
        $numDecimals = $field->getCustomOption(MoneyField::OPTION_NUM_DECIMALS) ?? $field->getFormTypeOption('scale') ?? $default;
        $field->setCustomOption(MoneyField::OPTION_NUM_DECIMALS, $numDecimals);
        $field->setFormTypeOption('scale', $numDecimals);

        return $numDecimals;
    }

    private function formatAmount(int|float $amount, string $currencyCode, int $numDecimals): string
    {
        if (CurrencyField::CURRENCY_NONE === $currencyCode || Currencies::exists($currencyCode)) {
            return $this->intlFormatter->formatCurrency($amount, $currencyCode, ['fraction_digit' => $numDecimals]);
        }

        // the currency comes from the entity data (setCurrency() rejects unknown codes), which can be written
        // outside of the backend without validation; ICU can't format some of those codes or alters them
        // (e.g. it truncates them to three letters), so display the amount followed by the stored code
        return sprintf('%s %s', $this->intlFormatter->formatNumber($amount, ['fraction_digit' => $numDecimals]), $currencyCode);
    }

    private function getCurrency(FieldDto $field, EntityDto $entityDto, ?string $defaultCurrencyCode): ?string
    {
        if (null !== $currencyCode = $field->getCustomOption(MoneyField::OPTION_CURRENCY)) {
            return $currencyCode;
        }

        if (null === $currencyPropertyPath = $field->getCustomOption(MoneyField::OPTION_CURRENCY_PROPERTY_PATH)) {
            return $defaultCurrencyCode ?? throw new \InvalidArgumentException(sprintf('You must define the currency for the "%s" money field. Call "setCurrency()" or "setCurrencyPropertyPath()" on the field, or call "%s::setCurrency()" to define the default currency of all money fields.', $field->getProperty(), Crud::class));
        }

        $entityInstance = $entityDto->getInstance();
        $isPropertyReadable = (null !== $entityInstance) && $this->propertyAccessor->isReadable($entityInstance, $currencyPropertyPath);

        if ($isPropertyReadable && (null !== $currencyCode = $this->propertyAccessor->getValue($entityInstance, $currencyPropertyPath))) {
            return $currencyCode;
        }

        if (null === $field->getValue()) {
            return $defaultCurrencyCode;
        }

        if (!$isPropertyReadable) {
            throw new \InvalidArgumentException(sprintf('The "%s" field path used by the "%s" field to get the currency value from the "%s" entity is not readable.', $currencyPropertyPath, $field->getProperty(), $entityDto->getName()));
        }

        return $defaultCurrencyCode ?? throw new \InvalidArgumentException(sprintf('The currency value for the "%s" field cannot be null, but that\'s the value returned by the "%s" field path applied on the "%s" entity.', $field->getProperty(), $currencyPropertyPath, $entityDto->getName()));
    }
}
