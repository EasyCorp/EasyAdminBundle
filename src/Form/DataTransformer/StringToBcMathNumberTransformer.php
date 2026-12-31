<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Form\DataTransformer;

use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;

/**
 * Transforms between \BcMath\Number objects and numeric string values.
 *
 * @implements DataTransformerInterface<\BcMath\Number, string>
 */
class StringToBcMathNumberTransformer implements DataTransformerInterface
{
    public function transform(mixed $value): ?string
    {
        if (null === $value) {
            return null;
        }

        if (!$value instanceof \BcMath\Number) {
            throw new TransformationFailedException(sprintf('Expected an instance of "%s", got "%s".', \BcMath\Number::class, get_debug_type($value)));
        }

        return (string) $value;
    }

    public function reverseTransform(mixed $value): ?\BcMath\Number
    {
        if (null === $value || '' === $value) {
            return null;
        }

        if (!\is_string($value)) {
            throw new TransformationFailedException(sprintf('Expected a numeric string, got "%s".', get_debug_type($value)));
        }

        try {
            return new \BcMath\Number($value);
        } catch (\ValueError $e) {
            // e.g. float values cast to strings using the exponent notation ('1.0E-7')
            throw new TransformationFailedException(sprintf('The "%s" value cannot be converted into a "%s" instance.', $value, \BcMath\Number::class), 0, $e);
        }
    }
}
