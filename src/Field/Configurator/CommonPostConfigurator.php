<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Field\Configurator;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use Twig\Markup;
use function Symfony\Component\String\u;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final readonly class CommonPostConfigurator implements FieldConfiguratorInterface
{
    public function __construct(
        private AdminContextProviderInterface $adminContextProvider,
        private string $charset,
    ) {
    }

    public function supports(FieldDto $field, EntityDto $entityDto): bool
    {
        // this configurator applies to all kinds of properties
        return true;
    }

    public function configure(FieldDto $field, EntityDto $entityDto, AdminContext $context): void
    {
        // EasyAdmin by default allows using HTML contents in labels, help messages, etc.
        // so we must enable the 'label_html' form option unless a field has configured it explicitly
        $field->setFormTypeOptionIfNotSet('label_html', true);

        // without a formatValue() callable, the formatted value and its safe HTML option
        // are kept as the previous configurators left them
        if (null !== $field->getFormatValueCallable() && \in_array($context->getCrud()->getCurrentPage(), [Crud::PAGE_INDEX, Crud::PAGE_DETAIL], true)) {
            $formattedValue = $this->buildFormattedValueOption($field->getFormattedValue(), $field, $entityDto);
            $field->setFormattedValue($formattedValue);
            // this option is set after the value because setFormattedValue() removes it
            if ($formattedValue instanceof Markup) {
                $field->setCustomOption(FieldDto::OPTION_FORMATTED_VALUE_IS_SAFE_HTML, true);
            }
        }

        $this->updateFieldTemplate($field);
    }

    private function buildFormattedValueOption(mixed $value, FieldDto $field, EntityDto $entityDto): mixed
    {
        if (null === $callable = $field->getFormatValueCallable()) {
            return $value;
        }

        $formatted = $callable($field->getValue(), $entityDto->getInstance());
        if (!\is_string($formatted)) {
            return $formatted;
        }

        // if the callable returns a string, wrap it in a Twig Markup to render the
        // HTML and CSS/JS elements that it might contain
        return new Markup($formatted, $this->charset);
    }

    private function updateFieldTemplate(FieldDto $field): void
    {
        $usesEasyAdminTemplate = u($field->getTemplatePath())->startsWith('@EasyAdmin/');
        $isNullValue = null === $field->getFormattedValue();
        $isEmpty = is_countable($field->getFormattedValue()) && 0 === \count($field->getFormattedValue());

        $adminContext = $this->adminContextProvider->getContext();
        if ($usesEasyAdminTemplate && $isNullValue) {
            $field->setTemplatePath($adminContext->getTemplatePath('label/null'));
        }

        if ($usesEasyAdminTemplate && $isEmpty) {
            $field->setTemplatePath($adminContext->getTemplatePath('label/empty'));
        }
    }
}
