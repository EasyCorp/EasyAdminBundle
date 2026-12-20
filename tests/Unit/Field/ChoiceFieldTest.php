<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Field;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\ChoiceConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Field\Fixtures\ChoiceField\PriorityUnitEnum;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Field\Fixtures\ChoiceField\StatusBackedEnum;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Field\Fixtures\ChoiceField\TranslatableStatusBackedEnum;
use EasyCorp\Bundle\EasyAdminBundle\Translation\TranslatableChoiceMessage;
use EasyCorp\Bundle\EasyAdminBundle\Translation\TranslatableChoiceMessageCollection;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use function Symfony\Component\Translation\t;

final class ChoiceFieldTest extends AbstractFieldTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->configurator = new ChoiceConfigurator();
    }

    public function testDefaultOptions(): void
    {
        $field = ChoiceField::new('foo');
        $fieldDto = $this->configure($field);

        self::assertNull($fieldDto->getCustomOption(ChoiceField::OPTION_CHOICES));
        self::assertFalse($fieldDto->getCustomOption(ChoiceField::OPTION_USE_TRANSLATABLE_CHOICES));
        self::assertFalse($fieldDto->getCustomOption(ChoiceField::OPTION_ALLOW_MULTIPLE_CHOICES));
        self::assertNull($fieldDto->getCustomOption(ChoiceField::OPTION_RENDER_AS_BADGES));
        self::assertFalse($fieldDto->getCustomOption(ChoiceField::OPTION_RENDER_EXPANDED));
        // default widget is set to autocomplete by configurator when expanded is false
        self::assertSame(ChoiceField::WIDGET_AUTOCOMPLETE, $fieldDto->getCustomOption(ChoiceField::OPTION_WIDGET));
        self::assertNull($fieldDto->getCustomOption(ChoiceField::OPTION_ESCAPE_HTML_CONTENTS));
        self::assertSame('false', $fieldDto->getFormTypeOption('attr.data-ea-autocomplete-render-items-as-html'));
        self::assertSame(ChoiceType::class, $fieldDto->getFormType());
        self::assertStringContainsString('field-select', $fieldDto->getCssClass());
    }

    public function testFieldWithoutChoices(): void
    {
        $field = ChoiceField::new('foo');
        self::assertSame([], $this->configure($field)->getFormTypeOption(ChoiceField::OPTION_CHOICES));
    }

    public function testFieldWithEmptyChoices(): void
    {
        $field = ChoiceField::new('foo')->setChoices([]);
        self::assertSame([], $this->configure($field)->getFormTypeOption(ChoiceField::OPTION_CHOICES));
    }

    public function testGroupedChoicesWithTheSameLabel(): void
    {
        $field = ChoiceField::new('station')->setChoices([
            'North' => ['Central' => 'n1'],
            'South' => ['Central' => 's1'],
        ])->allowMultipleChoices()->setValue(['n1', 's1']);

        self::assertSame('Central, Central', (string) $this->configure($field)->getFormattedValue());
    }

    public function testFieldWithGroupedChoices(): void
    {
        $field = ChoiceField::new('foo')->setChoices([
            'a' => 1,
            'My group name' => [
                'b' => 2,
            ],
        ]);

        $field->setValue(1);
        self::assertSame('a', (string) $this->configure($field)->getFormattedValue());
        $field->setValue(2);
        self::assertSame('b', (string) $this->configure($field)->getFormattedValue());
    }

    public function testFieldWithUnitEnumChoices(): void
    {
        $field = ChoiceField::new('foo')->setChoices(PriorityUnitEnum::cases());

        $field->setValue(PriorityUnitEnum::High);
        self::assertSame(PriorityUnitEnum::High->name, (string) $this->configure($field)->getFormattedValue());
        $field->setValue(PriorityUnitEnum::Normal);
        self::assertSame(PriorityUnitEnum::Normal->name, (string) $this->configure($field)->getFormattedValue());
        $field->setValue(PriorityUnitEnum::Low);
        self::assertSame(PriorityUnitEnum::Low->name, (string) $this->configure($field)->getFormattedValue());
    }

    public function testFieldWithBackedEnumChoices(): void
    {
        $field = ChoiceField::new('foo')->setChoices(StatusBackedEnum::cases());

        $field->setValue(StatusBackedEnum::Draft);
        self::assertSame(StatusBackedEnum::Draft->name, (string) $this->configure($field)->getFormattedValue());
        $field->setValue(StatusBackedEnum::Published);
        self::assertSame(StatusBackedEnum::Published->name, (string) $this->configure($field)->getFormattedValue());
        $field->setValue(StatusBackedEnum::Deleted);
        self::assertSame(StatusBackedEnum::Deleted->name, (string) $this->configure($field)->getFormattedValue());
    }

    public function testFieldWithLabeledBackedEnumChoices(): void
    {
        $field = ChoiceField::new('foo')->setChoices([
            'status.draft' => StatusBackedEnum::Draft,
            'status.published' => StatusBackedEnum::Published,
        ]);

        $field->setValue(StatusBackedEnum::Draft);
        self::assertSame('status.draft', (string) $this->configure($field)->getFormattedValue());
        $field->setValue(StatusBackedEnum::Published);
        self::assertSame('status.published', (string) $this->configure($field)->getFormattedValue());
        // the property can also store the backing value instead of the enum case
        $field->setValue('published');
        self::assertSame('status.published', (string) $this->configure($field)->getFormattedValue());
    }

    public function testFieldWithLabeledUnitEnumChoices(): void
    {
        $field = ChoiceField::new('foo')->setChoices([
            'priority.high' => PriorityUnitEnum::High,
            'priority.low' => PriorityUnitEnum::Low,
        ]);

        $field->setValue(PriorityUnitEnum::High);
        self::assertSame('priority.high', (string) $this->configure($field)->getFormattedValue());
        $field->setValue(PriorityUnitEnum::Low);
        self::assertSame('priority.low', (string) $this->configure($field)->getFormattedValue());
    }

    public function testFieldWithLabeledEnumChoicesAndMultipleValues(): void
    {
        $field = ChoiceField::new('foo')->allowMultipleChoices()->setChoices([
            'status.draft' => StatusBackedEnum::Draft,
            'status.published' => StatusBackedEnum::Published,
            'status.deleted' => StatusBackedEnum::Deleted,
        ]);

        $field->setValue([StatusBackedEnum::Draft, StatusBackedEnum::Deleted]);
        self::assertSame('status.draft, status.deleted', (string) $this->configure($field)->getFormattedValue());
    }

    public function testFieldWithGroupedLabeledEnumChoices(): void
    {
        $field = ChoiceField::new('foo')->setChoices([
            'status.draft' => StatusBackedEnum::Draft,
            'Visible' => [
                'status.published' => StatusBackedEnum::Published,
            ],
            'Priorities' => [
                'priority.high' => PriorityUnitEnum::High,
            ],
        ]);

        $field->setValue(StatusBackedEnum::Draft);
        self::assertSame('status.draft', (string) $this->configure($field)->getFormattedValue());
        $field->setValue(StatusBackedEnum::Published);
        self::assertSame('status.published', (string) $this->configure($field)->getFormattedValue());
        $field->setValue(PriorityUnitEnum::High);
        self::assertSame('priority.high', (string) $this->configure($field)->getFormattedValue());
    }

    public function testFieldWithEnumChoicesMixedWithOtherChoices(): void
    {
        // the list isn't made only of enum cases, so the cases have no label
        // and their name is displayed
        $field = ChoiceField::new('foo')->setChoices([StatusBackedEnum::Draft, PriorityUnitEnum::High, 'archived']);

        $field->setValue(StatusBackedEnum::Draft);
        self::assertSame('Draft', (string) $this->configure($field)->getFormattedValue());
        $field->setValue(PriorityUnitEnum::High);
        self::assertSame('High', (string) $this->configure($field)->getFormattedValue());
    }

    public function testFieldWithLabeledTranslatableEnumChoices(): void
    {
        $field = ChoiceField::new('foo')->setChoices([
            'status.draft' => TranslatableStatusBackedEnum::Draft,
            'status.published' => TranslatableStatusBackedEnum::Published,
        ]);
        $field->getAsDto()->setDoctrineMetadata(['enumType' => TranslatableStatusBackedEnum::class]);

        $field->setValue(TranslatableStatusBackedEnum::Published);
        $fieldDto = $this->configure($field);

        // the labels given by the developer win over the translation that the enum provides
        self::assertSame('status.published', (string) $fieldDto->getFormattedValue());
        self::assertSame(ChoiceType::class, $fieldDto->getFormType());
        self::assertSame([
            'status.draft' => TranslatableStatusBackedEnum::Draft,
            'status.published' => TranslatableStatusBackedEnum::Published,
        ], $fieldDto->getFormTypeOption('choices'));
    }

    public function testFieldWithTranslatableEnumChoicesWithoutLabels(): void
    {
        $field = ChoiceField::new('foo')->setChoices([TranslatableStatusBackedEnum::Draft, TranslatableStatusBackedEnum::Published]);
        $field->getAsDto()->setDoctrineMetadata(['enumType' => TranslatableStatusBackedEnum::class]);

        $field->setValue(TranslatableStatusBackedEnum::Published);
        $choiceMessages = iterator_to_array($this->configure($field)->getFormattedValue());

        self::assertCount(1, $choiceMessages);
        self::assertSame(TranslatableStatusBackedEnum::Published, $choiceMessages[0]->getMessage());
    }

    public function testBadgesWithLabeledEnumChoices(): void
    {
        $field = ChoiceField::new('foo')
            ->setChoices([
                'status.draft' => StatusBackedEnum::Draft,
                'status.published' => StatusBackedEnum::Published,
            ])
            ->renderAsBadges(['draft' => 'warning', 'published' => 'success']);

        $field->setValue(StatusBackedEnum::Published);
        $value = $this->configure($field)->getFormattedValue();
        self::assertSame('status.published', (string) $value);
        self::assertSame(['success'], $this->badgeVariants($value));

        $field->renderAsBadges(static fn (mixed $value): string => 'draft' === $value ? 'warning' : 'success');
        $field->setValue(StatusBackedEnum::Draft);
        self::assertSame(['warning'], $this->badgeVariants($this->configure($field)->getFormattedValue()));
    }

    public function testFieldWithChoiceGeneratorCallback(): void
    {
        $choices = ['foo' => 1, 'bar' => 2];
        $field = ChoiceField::new('foo')->setChoices(static fn (): array => $choices);

        self::assertSame($choices, $this->configure($field)->getFormTypeOption(ChoiceField::OPTION_CHOICES));

        $field->setValue(1);
        self::assertSame('foo', (string) $this->configure($field)->getFormattedValue());
    }

    public function testFieldWithTranslatableChoices(): void
    {
        $field = ChoiceField::new('foo')->setTranslatableChoices([1 => t('foo'), 2 => 'bar']);

        $field->setValue(1);
        self::assertSame('foo', (string) $this->configure($field)->getFormattedValue());

        $field->setValue(2);
        self::assertSame('bar', (string) $this->configure($field)->getFormattedValue());
    }

    public function testFieldWithWrongVisualOptions(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);
        $field->renderExpanded();
        $field->renderAsNativeWidget(false);
        $this->configure($field);
    }

    public function testDefaultWidget(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);

        $field->renderExpanded(false);
        $field->setCustomOption(ChoiceField::OPTION_WIDGET, null);
        self::assertSame(ChoiceField::WIDGET_AUTOCOMPLETE, $this->configure($field)->getCustomOption(ChoiceField::OPTION_WIDGET));

        $field->renderExpanded(true);
        $field->setCustomOption(ChoiceField::OPTION_WIDGET, null);
        $fieldDto = $this->configure($field);
        self::assertSame(ChoiceField::WIDGET_NATIVE, $fieldDto->getCustomOption(ChoiceField::OPTION_WIDGET));
        self::assertSame('ea-autocomplete', $fieldDto->getFormTypeOption('attr.data-ea-widget'));
    }

    public function testFieldFormOptions(): void
    {
        $choices = ['a' => 1, 'b' => 2, 'c' => 3];
        $field = ChoiceField::new('foo')->setChoices($choices);
        $field->renderExpanded();
        $field->allowMultipleChoices();

        self::assertSame(
            [
                'choices' => $choices,
                'multiple' => true,
                'expanded' => true,
                'placeholder' => '',
                'attr' => ['data-ea-autocomplete-render-items-as-html' => 'false'],
            ],
            $this->configure($field)->getFormTypeOptions()
        );
    }

    public function testBadges(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);

        $field->setValue(1);
        self::assertSame('a', (string) $this->configure($field)->getFormattedValue());

        $field->setValue([1, 3]);
        self::assertSame('a, c', (string) $this->configure($field)->getFormattedValue());

        // when rendered as badges, the badge markup is produced by the <twig:ea:Badge>
        // component in the template; the formatted value exposes the bare badge variant
        // of each choice and stringifies to plain text
        $field->setValue(1)->renderAsBadges();
        $value = $this->configure($field)->getFormattedValue();
        self::assertInstanceOf(TranslatableChoiceMessageCollection::class, $value);
        self::assertTrue($value->isRenderedAsBadge());
        self::assertSame('a', (string) $value);
        self::assertSame(['secondary'], $this->badgeVariants($value));

        $field->setValue([1, 3])->renderAsBadges();
        $value = $this->configure($field)->getFormattedValue();
        self::assertSame('a, c', (string) $value);
        self::assertSame(['secondary', 'secondary'], $this->badgeVariants($value));

        $field->setValue(1)->renderAsBadges([1 => 'warning', '3' => 'danger']);
        self::assertSame(['warning'], $this->badgeVariants($this->configure($field)->getFormattedValue()));

        $field->setValue([1, 3])->renderAsBadges([1 => 'warning', '3' => 'danger']);
        self::assertSame(['warning', 'danger'], $this->badgeVariants($this->configure($field)->getFormattedValue()));

        $field->setValue(1)->renderAsBadges(static fn (mixed $value): string => $value > 1 ? 'success' : 'primary');
        self::assertSame(['primary'], $this->badgeVariants($this->configure($field)->getFormattedValue()));

        $field->setValue([1, 3])->renderAsBadges(static fn (mixed $value): string => $value > 1 ? 'success' : 'primary');
        self::assertSame(['primary', 'success'], $this->badgeVariants($this->configure($field)->getFormattedValue()));
    }

    /**
     * @return list<string|null>
     */
    private function badgeVariants(TranslatableChoiceMessageCollection $collection): array
    {
        return array_map(
            static fn (TranslatableChoiceMessage $message): ?string => $message->getVariant(),
            iterator_to_array($collection)
        );
    }

    public function testAllowMultipleChoicesEnabled(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);
        $field->allowMultipleChoices();
        $fieldDto = $this->configure($field);

        self::assertTrue($fieldDto->getCustomOption(ChoiceField::OPTION_ALLOW_MULTIPLE_CHOICES));
        self::assertTrue($fieldDto->getFormTypeOption('multiple'));
    }

    public function testAllowMultipleChoicesDisabled(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);
        $field->allowMultipleChoices(false);
        $fieldDto = $this->configure($field);

        self::assertFalse($fieldDto->getCustomOption(ChoiceField::OPTION_ALLOW_MULTIPLE_CHOICES));
        self::assertFalse($fieldDto->getFormTypeOption('multiple'));
    }

    public function testMultipleChoicesFormattedValue(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['Option A' => 1, 'Option B' => 2, 'Option C' => 3]);
        $field->allowMultipleChoices();
        $field->setValue([1, 2, 3]);
        $fieldDto = $this->configure($field);

        self::assertSame('Option A, Option B, Option C', (string) $fieldDto->getFormattedValue());
    }

    public function testRenderExpandedEnabled(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);
        $field->renderExpanded();
        $fieldDto = $this->configure($field);

        self::assertTrue($fieldDto->getCustomOption(ChoiceField::OPTION_RENDER_EXPANDED));
        self::assertTrue($fieldDto->getFormTypeOption('expanded'));
        self::assertSame(ChoiceField::WIDGET_NATIVE, $fieldDto->getCustomOption(ChoiceField::OPTION_WIDGET));
    }

    public function testRenderExpandedDisabled(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);
        $field->renderExpanded(false);
        $fieldDto = $this->configure($field);

        self::assertFalse($fieldDto->getCustomOption(ChoiceField::OPTION_RENDER_EXPANDED));
        self::assertFalse($fieldDto->getFormTypeOption('expanded'));
    }

    public function testRenderAsNativeWidgetEnabled(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);
        $field->renderAsNativeWidget();
        $fieldDto = $this->configure($field);

        self::assertSame(ChoiceField::WIDGET_NATIVE, $fieldDto->getCustomOption(ChoiceField::OPTION_WIDGET));
    }

    public function testRenderAsNativeWidgetDisabled(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);
        $field->renderAsNativeWidget(false);
        $fieldDto = $this->configure($field);

        self::assertSame(ChoiceField::WIDGET_AUTOCOMPLETE, $fieldDto->getCustomOption(ChoiceField::OPTION_WIDGET));
    }

    public function testRenderAsBadgesEnabled(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);
        $field->setValue(1);
        $field->renderAsBadges();
        $fieldDto = $this->configure($field);

        self::assertTrue($fieldDto->getCustomOption(ChoiceField::OPTION_RENDER_AS_BADGES));
        self::assertInstanceOf(TranslatableChoiceMessageCollection::class, $fieldDto->getFormattedValue());
        self::assertTrue($fieldDto->getFormattedValue()->isRenderedAsBadge());
    }

    public function testRenderAsBadgesDisabled(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);
        $field->setValue(1);
        $field->renderAsBadges(false);
        $fieldDto = $this->configure($field);

        self::assertFalse($fieldDto->getCustomOption(ChoiceField::OPTION_RENDER_AS_BADGES));
        self::assertStringNotContainsString('badge', (string) $fieldDto->getFormattedValue());
    }

    public function testRenderExpandedWithMultipleRendersAsCheckboxes(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);
        $field->renderExpanded();
        $field->allowMultipleChoices();
        $fieldDto = $this->configure($field);

        self::assertTrue($fieldDto->getFormTypeOption('expanded'));
        self::assertTrue($fieldDto->getFormTypeOption('multiple'));
    }

    public function testRenderExpandedWithSingleRendersAsRadioButtons(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);
        $field->renderExpanded();
        $field->allowMultipleChoices(false);
        $fieldDto = $this->configure($field);

        self::assertTrue($fieldDto->getFormTypeOption('expanded'));
        self::assertFalse($fieldDto->getFormTypeOption('multiple'));
    }

    public function testAutocompleteAddsAttribute(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);
        $field->autocomplete();
        $fieldDto = $this->configure($field);

        self::assertTrue($fieldDto->getCustomOption(ChoiceField::OPTION_AUTOCOMPLETE));
    }

    public function testEscapeHtmlContentsEnabled(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['<b>Bold</b>' => 1, '<i>Italic</i>' => 2]);
        $field->escapeHtml();
        $fieldDto = $this->configure($field);

        self::assertTrue($fieldDto->getCustomOption(ChoiceField::OPTION_ESCAPE_HTML_CONTENTS));
        self::assertSame('false', $fieldDto->getFormTypeOption('attr.data-ea-autocomplete-render-items-as-html'));
    }

    public function testEscapeHtmlContentsDisabled(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['<b>Bold</b>' => 1, '<i>Italic</i>' => 2]);
        $field->escapeHtml(false);
        $fieldDto = $this->configure($field);

        self::assertFalse($fieldDto->getCustomOption(ChoiceField::OPTION_ESCAPE_HTML_CONTENTS));
        self::assertSame('true', $fieldDto->getFormTypeOption('attr.data-ea-autocomplete-render-items-as-html'));
    }

    #[TestWith([Crud::PAGE_INDEX])]
    #[TestWith([Crud::PAGE_DETAIL])]
    public function testLabelsAreRenderedAsHtmlByDefault(string $pageName): void
    {
        $field = ChoiceField::new('foo')->setChoices(['<b>Bold</b>' => 1]);
        $field->setValue(1);
        $fieldDto = $this->configure($field, $pageName);

        self::assertTrue($fieldDto->getCustomOption(FieldDto::OPTION_FORMATTED_VALUE_IS_SAFE_HTML));
    }

    #[TestWith([Crud::PAGE_INDEX])]
    #[TestWith([Crud::PAGE_DETAIL])]
    public function testLabelsAreEscapedWhenEscapeHtmlIsEnabledExplicitly(string $pageName): void
    {
        $field = ChoiceField::new('foo')->setChoices(['<b>Bold</b>' => 1])->escapeHtml();
        $field->setValue(1);
        $fieldDto = $this->configure($field, $pageName);

        self::assertNull($fieldDto->getCustomOption(FieldDto::OPTION_FORMATTED_VALUE_IS_SAFE_HTML));
    }

    #[TestWith([Crud::PAGE_INDEX])]
    #[TestWith([Crud::PAGE_DETAIL])]
    public function testLabelsAreRenderedAsHtmlWhenEscapeHtmlIsDisabled(string $pageName): void
    {
        $field = ChoiceField::new('foo')->setChoices(['<b>Bold</b>' => 1])->escapeHtml(false);
        $field->setValue(1);
        $fieldDto = $this->configure($field, $pageName);

        self::assertTrue($fieldDto->getCustomOption(FieldDto::OPTION_FORMATTED_VALUE_IS_SAFE_HTML));
    }

    public function testFieldWithNullValue(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);
        $field->setValue(null);
        $fieldDto = $this->configure($field);

        self::assertNull($fieldDto->getValue());
    }

    public function testFieldWithValueNotInChoices(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2, 'c' => 3]);
        $field->setValue(999);
        $fieldDto = $this->configure($field);

        self::assertSame('', (string) $fieldDto->getFormattedValue());
    }

    public function testPreferredChoicesWithArray(): void
    {
        $choices = ['a' => 1, 'b' => 2, 'c' => 3];
        $field = ChoiceField::new('foo')->setChoices($choices)->setPreferredChoices([1, 2]);
        $fieldDto = $this->configure($field);

        self::assertSame([1, 2], $fieldDto->getFormTypeOption('preferred_choices'));
    }

    public function testPreferredChoicesWithCallable(): void
    {
        $choices = ['a' => 1, 'b' => 2, 'c' => 3];
        $callable = static fn ($value): bool => $value < 3;
        $field = ChoiceField::new('foo')->setChoices($choices)->setPreferredChoices($callable);
        $fieldDto = $this->configure($field);

        self::assertSame($callable, $fieldDto->getFormTypeOption('preferred_choices'));
    }

    public function testPreferredChoicesDefaultValue(): void
    {
        $field = ChoiceField::new('foo')->setChoices(['a' => 1, 'b' => 2]);
        $fieldDto = $this->configure($field);

        self::assertNull($fieldDto->getCustomOption(ChoiceField::OPTION_PREFERRED_CHOICES));
        self::assertNull($fieldDto->getFormTypeOption('preferred_choices'));
    }
}
