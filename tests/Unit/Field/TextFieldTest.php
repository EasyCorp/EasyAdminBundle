<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Field;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\TextConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Field\Fixtures\ChoiceField\IntegerStatus;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Field\Fixtures\ChoiceField\StatusBackedEnum;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\Extension\Core\Type\TextType;

final class TextFieldTest extends AbstractFieldTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->configurator = new TextConfigurator();
    }

    public function testDefaultOptions(): void
    {
        $field = TextField::new('foo');
        $fieldDto = $this->configure($field);

        self::assertNull($fieldDto->getCustomOption(TextField::OPTION_MAX_LENGTH));
        self::assertFalse($fieldDto->getCustomOption(TextField::OPTION_RENDER_AS_HTML));
        self::assertFalse($fieldDto->getCustomOption(TextField::OPTION_STRIP_TAGS));
        self::assertSame(TextType::class, $fieldDto->getFormType());
        self::assertStringContainsString('field-text', $fieldDto->getCssClass());
    }

    public function testFieldWithNullValue(): void
    {
        $field = TextField::new('foo');
        $field->setValue(null);
        $fieldDto = $this->configure($field);

        self::assertNull($fieldDto->getValue());
    }

    public function testIntegerBackedEnumValue(): void
    {
        $field = TextField::new('status')->setValue(IntegerStatus::Draft);

        self::assertSame('0', $this->configure($field)->getFormattedValue());
    }

    public function testFieldWithStringValue(): void
    {
        $field = TextField::new('foo');
        $field->setValue('Hello World');
        $fieldDto = $this->configure($field);

        self::assertSame('Hello World', $fieldDto->getValue());
    }

    public function testFieldTruncatesOnIndexPage(): void
    {
        $longText = str_repeat('a', 100);
        $field = TextField::new('foo');
        $field->setValue($longText);
        $fieldDto = $this->configure($field);

        // default max length on index page is 64
        self::assertStringEndsWith('…', $fieldDto->getFormattedValue());
        self::assertLessThanOrEqual(64, mb_strlen($fieldDto->getFormattedValue()));
    }

    public function testFieldDoesNotTruncateOnDetailPage(): void
    {
        $longText = str_repeat('a', 100);
        $field = TextField::new('foo');
        $field->setValue($longText);
        $fieldDto = $this->configure($field, Crud::PAGE_DETAIL, 'en', Action::DETAIL);

        // on detail page, max length is PHP_INT_MAX (effectively no truncation)
        self::assertSame($longText, $fieldDto->getFormattedValue());
    }

    public function testSetMaxLength(): void
    {
        $field = TextField::new('foo');
        $field->setValue('123456789012345');
        $field->setMaxLength(10);
        $fieldDto = $this->configure($field);

        self::assertSame(10, $fieldDto->getCustomOption(TextField::OPTION_MAX_LENGTH));
        self::assertLessThanOrEqual(10, mb_strlen($fieldDto->getFormattedValue()));
    }

    public function testSetMaxLengthThrowsExceptionForZeroOrNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        TextField::new('foo')->setMaxLength(0);
    }

    public function testRenderAsHtml(): void
    {
        $htmlContent = '<strong>Bold</strong> and <em>italic</em>';
        $field = TextField::new('foo');
        $field->setValue($htmlContent);
        $field->renderAsHtml();
        $fieldDto = $this->configure($field);

        self::assertTrue($fieldDto->getCustomOption(TextField::OPTION_RENDER_AS_HTML));
        // hTML content should be preserved, not escaped
        self::assertSame($htmlContent, $fieldDto->getFormattedValue());
    }

    public function testRenderAsHtmlIgnoresMaxLength(): void
    {
        $htmlContent = '<strong>'.str_repeat('a', 100).'</strong>';
        $field = TextField::new('foo');
        $field->setValue($htmlContent);
        $field->renderAsHtml();
        $field->setMaxLength(10);
        $fieldDto = $this->configure($field);

        // when renderAsHtml is true, maxLength is ignored
        self::assertSame($htmlContent, $fieldDto->getFormattedValue());
    }

    public function testStripTags(): void
    {
        $htmlContent = '<strong>Bold</strong> and <em>italic</em>';
        $field = TextField::new('foo');
        $field->setValue($htmlContent);
        $field->stripTags();
        $fieldDto = $this->configure($field);

        self::assertTrue($fieldDto->getCustomOption(TextField::OPTION_STRIP_TAGS));
        self::assertSame('Bold and italic', $fieldDto->getFormattedValue());
    }

    public function testHtmlEntitiesAreEscapedByDefault(): void
    {
        $field = TextField::new('foo');
        $field->setValue('<script>alert("xss")</script>');
        $fieldDto = $this->configure($field);

        // hTML should be escaped by default
        self::assertStringContainsString('&lt;script&gt;', $fieldDto->getFormattedValue());
    }

    #[DataProvider('provideTextsWithSpecialCharsAndMaxLength')]
    public function testMaxLengthCountsCharactersBeforeEscaping(string $value, int $maxLength, string $expected): void
    {
        $field = TextField::new('foo')->setValue($value)->setMaxLength($maxLength);

        self::assertSame($expected, $this->configure($field)->getFormattedValue());
    }

    public static function provideTextsWithSpecialCharsAndMaxLength(): \Generator
    {
        yield 'short text is not truncated' => ['A&B', 5, 'A&amp;B'];
        yield 'special char at the cut' => ['abcdefg & hijk', 10, 'abcdefg &amp;…'];
        yield 'HTML tag cut in half' => ['<script>alert(1)</script>', 5, '&lt;scr…'];
        yield 'text that already contains entities' => ['A &amp; B', 20, 'A &amp; B'];
    }

    public function testDefaultMaxLengthCountsCharactersBeforeEscaping(): void
    {
        $field = TextField::new('foo')->setValue(str_repeat('<', 64));

        self::assertSame(str_repeat('&lt;', 64), $this->configure($field)->getFormattedValue());
    }

    public function testInvalidUtf8ValueIsDisplayedAsEmptyText(): void
    {
        $field = TextField::new('foo')->setValue("caf\xE9 & co");

        self::assertSame('', $this->configure($field)->getFormattedValue());
    }

    public function testStringableValueIsConvertedOnlyOnce(): void
    {
        $value = new class implements \Stringable {
            public int $numConversions = 0;

            public function __toString(): string
            {
                return 1 === ++$this->numConversions ? 'A & B' : "caf\xE9";
            }
        };
        $fieldDto = $this->configure(TextField::new('foo')->setValue($value));

        self::assertSame('A &amp; B', $fieldDto->getFormattedValue());
        self::assertSame(1, $value->numConversions);
    }

    public function testTemplateRendersTextTruncatedAtSpecialChar(): void
    {
        $field = TextField::new('foo')->setValue('abcdefg <b>hijk</b>')->setMaxLength(10);

        $html = $this->renderFieldTemplate($this->configure($field), $this->entityDto, $this->adminContext);

        self::assertStringContainsString('>abcdefg &lt;…</span>', $html);
    }

    public function testPrependAndAppendStoreTheRawValues(): void
    {
        $field = TextField::new('foo')->prepend('https://')->append('Search', icon: 'internal:search');

        self::assertSame(['icon' => null, 'content' => 'https://'], $field->getAsDto()->getCustomOption(TextField::OPTION_PREPEND));
        self::assertSame(['icon' => 'internal:search', 'content' => 'Search'], $field->getAsDto()->getCustomOption(TextField::OPTION_APPEND));
    }

    public function testPrependThrowsExceptionWhenCalledWithNoArguments(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        TextField::new('foo')->prepend();
    }

    public function testAppendThrowsExceptionWhenCalledWithNoArguments(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        TextField::new('foo')->append();
    }

    public function testRenderAsLinkToDetailAction(): void
    {
        $field = TextField::new('foo');
        $field->renderAsLinkToDetailAction();
        $fieldDto = $this->configure($field);

        self::assertTrue($fieldDto->getCustomOption(TextField::OPTION_RENDER_AS_LINK_TO_DETAIL_ACTION));
    }

    public function testRenderAsLinkToDetailActionDefaultIsFalse(): void
    {
        $field = TextField::new('foo');
        $fieldDto = $this->configure($field);

        self::assertFalse($fieldDto->getCustomOption(TextField::OPTION_RENDER_AS_LINK_TO_DETAIL_ACTION));
    }

    public function testBackedEnumValue(): void
    {
        // create a backed enum for testing
        $enumValue = StatusBackedEnum::Draft;
        $field = TextField::new('foo');
        $field->setValue($enumValue);
        $fieldDto = $this->configure($field);

        // backedEnum should be converted to its value
        self::assertSame('draft', $fieldDto->getFormattedValue());
    }
}
