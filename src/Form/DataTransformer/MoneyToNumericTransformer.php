<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Form\DataTransformer;

use Money\Currency;
use Money\Money;
use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;

/**
 * Transforms between Money\Money objects and numeric (int) values.
 *
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 *
 * @implements DataTransformerInterface<Money, int>
 */
class MoneyToNumericTransformer implements DataTransformerInterface
{
    public function __construct(
        private readonly string $currencyCode,
        private readonly int $divisor = 1,
    ) {
    }

    public function transform(mixed $value): ?int
    {
        if (null === $value) {
            return null;
        }

        if (!$value instanceof Money) {
            throw new \InvalidArgumentException(sprintf('Expected an instance of "%s", got "%s".', Money::class, get_debug_type($value)));
        }

        $amount = filter_var($value->getAmount(), \FILTER_VALIDATE_INT);
        if (false === $amount) {
            throw new TransformationFailedException('The amount is outside the PHP integer range.');
        }

        return $amount;
    }

    public function reverseTransform(mixed $value): ?Money
    {
        if (null === $value) {
            return null;
        }

        if (\is_float($value)) {
            // casting an integral float to a string can produce scientific notation, which Money rejects
            $amount = sprintf('%.0F', $value);
            if (floor($value) !== $value || false === filter_var($amount, \FILTER_VALIDATE_INT)) {
                throw new TransformationFailedException('The amount must be a whole number of minor units within the PHP integer range.');
            }

            // before expanding the float, check that adjacent amounts are distinct at the form's divisor
            $displayAmount = $value / $this->divisor;
            if (($value - 1) / $this->divisor === $displayAmount || ($value + 1) / $this->divisor === $displayAmount) {
                throw new TransformationFailedException('The submitted amount is ambiguous at the configured divisor.');
            }

            $value = $amount;
        }

        return new Money((string) $value, new Currency($this->currencyCode));
    }
}
