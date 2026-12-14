<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Form\Type;

use EasyCorp\Bundle\EasyAdminBundle\Form\DataTransformer\MoneyToNumericTransformer;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\DataTransformer\MoneyToLocalizedStringTransformer;
use Symfony\Component\Form\Extension\Core\DataTransformer\NumberToLocalizedStringTransformer;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Extends MoneyType to support Money\Money objects via a data transformer.
 *
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
class EaMoneyType extends MoneyType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if (true !== $options['ea_money_object']) {
            parent::buildForm($builder, $options);

            return;
        }

        $divisor = $options['divisor'] ?? 1;
        $locale = true === $options['html5'] ? 'en' : null;
        $grouping = $options['grouping'];
        $money = new MoneyToLocalizedStringTransformer($options['scale'], $grouping, $options['rounding_mode'], $divisor, $locale);

        $builder->addViewTransformer(new CallbackTransformer(
            $money->transform(...),
            static function ($value) use ($money, $divisor, $grouping, $locale): int|float|null {
                $amount = $money->reverseTransform($value);
                if (!\is_float($amount) || !str_contains((string) $amount, 'E')) {
                    return $amount;
                }

                // Older Symfony versions round through a string cast that drops significant digits.
                // Parse the submitted number without rounding and verify it survives the conversion.
                $parser = new NumberToLocalizedStringTransformer(null, $grouping, null, $locale);
                $number = $parser->reverseTransform($value);
                $amount = (float) sprintf('%.0F', $number * $divisor);
                if ($amount / $divisor !== (float) $number || $parser->reverseTransform($money->transform($amount)) !== $number) {
                    throw new TransformationFailedException('The submitted amount cannot be represented in minor units.');
                }

                return $amount;
            },
        ));
        $builder->addModelTransformer(new MoneyToNumericTransformer($options['currency'], $divisor));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);

        $resolver->setDefault('ea_money_object', false);
        $resolver->setAllowedTypes('ea_money_object', 'bool');
    }

    public function getBlockPrefix(): string
    {
        return 'money';
    }
}
