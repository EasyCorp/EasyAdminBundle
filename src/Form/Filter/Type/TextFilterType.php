<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Form\Filter\Type;

use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @author Yonel Ceruto <yonelceruto@gmail.com>
 *
 * @extends AbstractType<array{comparison: string, value: mixed}>
 */
class TextFilterType extends AbstractType
{
    private readonly string $valueType;

    public function __construct(?string $valueType = null)
    {
        $this->valueType = $valueType ?? TextType::class;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addModelTransformer(new CallbackTransformer(
            static fn ($data) => $data,
            static function (array $data): array {
                // the value is a LIKE pattern: '%' and '_' typed by the user must match themselves;
                // TextFilter::apply() declares '!' as the escape character of these comparisons
                $escapedValue = static fn (mixed $value): mixed => \is_string($value) ? preg_replace('/[!%_]/', '!$0', $value) : $value;

                switch ($data['comparison']) {
                    case ComparisonType::STARTS_WITH:
                        $data['comparison'] = ComparisonType::CONTAINS;
                        $data['value'] = $escapedValue($data['value']).'%';
                        break;
                    case ComparisonType::ENDS_WITH:
                        $data['comparison'] = ComparisonType::CONTAINS;
                        $data['value'] = '%'.$escapedValue($data['value']);
                        break;
                    case ComparisonType::CONTAINS:
                    case ComparisonType::NOT_CONTAINS:
                        $data['value'] = '%'.$escapedValue($data['value']).'%';
                }

                return $data;
            }
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'comparison_type_options' => ['type' => 'text'],
            'value_type' => $this->valueType,
        ]);
    }

    public function getParent(): string
    {
        return ComparisonFilterType::class;
    }
}
