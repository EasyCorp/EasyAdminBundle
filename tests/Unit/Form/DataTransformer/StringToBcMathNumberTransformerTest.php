<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Form\DataTransformer;

use BcMath\Number;
use EasyCorp\Bundle\EasyAdminBundle\Form\DataTransformer\StringToBcMathNumberTransformer;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Exception\TransformationFailedException;

final class StringToBcMathNumberTransformerTest extends TestCase
{
    private StringToBcMathNumberTransformer $transformer;

    protected function setUp(): void
    {
        if (!class_exists(Number::class)) {
            $this->markTestSkipped('The BCMath number class requires PHP 8.4 or higher and the "bcmath" PHP extension.');
        }

        $this->transformer = new StringToBcMathNumberTransformer();
    }

    public function testTransformNull(): void
    {
        self::assertNull($this->transformer->transform(null));
    }

    public function testTransformBcMathNumber(): void
    {
        $number = new Number('123.45');

        self::assertSame('123.45', $this->transformer->transform($number));
    }

    public function testTransformInvalidTypeThrowsException(): void
    {
        $this->expectException(TransformationFailedException::class);

        $this->transformer->transform(123.45);
    }

    #[TestWith(['1.0E-7'])]
    #[TestWith(['abc'])]
    public function testReverseTransformInvalidStringThrowsException(string $value): void
    {
        $this->expectException(TransformationFailedException::class);

        $this->transformer->reverseTransform($value);
    }

    public function testReverseTransformNonStringThrowsException(): void
    {
        $this->expectException(TransformationFailedException::class);

        $this->transformer->reverseTransform(123.45);
    }

    public function testReverseTransformNull(): void
    {
        self::assertNull($this->transformer->reverseTransform(null));
    }

    public function testReverseTransformEmptyString(): void
    {
        self::assertNull($this->transformer->reverseTransform(''));
    }

    public function testReverseTransformString(): void
    {
        $result = $this->transformer->reverseTransform('123.45');

        self::assertInstanceOf(Number::class, $result);
        self::assertSame('123.45', (string) $result);
    }

    public function testReverseTransformInteger(): void
    {
        $result = $this->transformer->reverseTransform('42');

        self::assertInstanceOf(Number::class, $result);
        self::assertSame('42', (string) $result);
    }

    public function testReverseTransformNegativeNumber(): void
    {
        $result = $this->transformer->reverseTransform('-99.99');

        self::assertInstanceOf(Number::class, $result);
        self::assertSame('-99.99', (string) $result);
    }
}
