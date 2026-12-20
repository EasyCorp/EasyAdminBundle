<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Dto;

use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FieldDtoTest extends TestCase
{
    #[DataProvider('propertyNameWithSuffixProvider')]
    public function testGetPropertyNameWithSuffix(string $property, ?string $propertySuffix, string $expected): void
    {
        $dto = new FieldDto();
        $dto->setProperty($property);
        $dto->setPropertyNameSuffix($propertySuffix);

        $this->assertSame($expected, $dto->getPropertyNameWithSuffix());
    }

    public function testSetFormattedValueRemovesTheSafeHtmlOption(): void
    {
        $dto = new FieldDto();
        $dto->setFormattedValue('&lt;b&gt;escaped&lt;/b&gt;');
        $dto->setCustomOption(FieldDto::OPTION_FORMATTED_VALUE_IS_SAFE_HTML, true);
        $dto->setCustomOption('foo', 'bar');

        $dto->setFormattedValue('<b>not escaped</b>');

        $this->assertNull($dto->getCustomOption(FieldDto::OPTION_FORMATTED_VALUE_IS_SAFE_HTML));
        $this->assertSame('bar', $dto->getCustomOption('foo'));
    }

    public static function propertyNameWithSuffixProvider(): \Generator
    {
        yield ['foo', null, 'foo'];
        yield ['foo', 'bar', 'foo_bar'];
    }
}
