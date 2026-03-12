<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Form\DataTransformer;

use EasyCorp\Bundle\EasyAdminBundle\Form\DataTransformer\StringToBcMathNumberTransformer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Exception\TransformationFailedException;

class StringToBcMathNumberTransformerTest extends TestCase
{
    private StringToBcMathNumberTransformer $transformer;

    protected function setUp(): void
    {
        if (!class_exists(\BcMath\Number::class)) {
            $this->markTestSkipped('The BcMath\Number class requires PHP 8.4 or higher and the "bcmath" PHP extension.');
        }

        $this->transformer = new StringToBcMathNumberTransformer();
    }

    public function testTransformNull(): void
    {
        self::assertNull($this->transformer->transform(null));
    }

    public function testTransformBcMathNumber(): void
    {
        $number = new \BcMath\Number('123.45');

        self::assertSame('123.45', $this->transformer->transform($number));
    }

    public function testTransformInvalidTypeThrowsException(): void
    {
        $this->expectException(TransformationFailedException::class);

        $this->transformer->transform(123.45);
    }

    /**
     * @testWith ["1.0E-7"]
     *           ["abc"]
     */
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

        self::assertInstanceOf(\BcMath\Number::class, $result);
        self::assertSame('123.45', (string) $result);
    }

    public function testReverseTransformInteger(): void
    {
        $result = $this->transformer->reverseTransform('42');

        self::assertInstanceOf(\BcMath\Number::class, $result);
        self::assertSame('42', (string) $result);
    }

    public function testReverseTransformNegativeNumber(): void
    {
        $result = $this->transformer->reverseTransform('-99.99');

        self::assertInstanceOf(\BcMath\Number::class, $result);
        self::assertSame('-99.99', (string) $result);
    }
}
