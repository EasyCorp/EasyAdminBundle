<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Form\DataTransformer;

use BcMath\Number;
use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;

/**
 * Transforms between \BcMath\Number objects and numeric string values.
 *
 * @implements DataTransformerInterface<Number, string>
 */
class StringToBcMathNumberTransformer implements DataTransformerInterface
{
    public function transform(mixed $value): ?string
    {
        if (null === $value) {
            return null;
        }

        if (!$value instanceof Number) {
            throw new TransformationFailedException(sprintf('Expected an instance of "%s", got "%s".', Number::class, get_debug_type($value)));
        }

        return (string) $value;
    }

    public function reverseTransform(mixed $value): ?Number
    {
        if (null === $value || '' === $value) {
            return null;
        }

        if (!\is_string($value)) {
            throw new TransformationFailedException(sprintf('Expected a numeric string, got "%s".', get_debug_type($value)));
        }

        try {
            return new Number($value);
        } catch (\ValueError $e) {
            // e.g. float values cast to strings using the exponent notation ('1.0E-7')
            throw new TransformationFailedException(sprintf('The "%s" value cannot be converted into a "%s" instance.', $value, Number::class), 0, $e);
        }
    }
}
