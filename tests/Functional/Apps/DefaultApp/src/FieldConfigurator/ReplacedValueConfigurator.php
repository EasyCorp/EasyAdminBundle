<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\FieldConfigurator;

use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\TextTemplate\ReplacedValueFieldsCrudController;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * Runs after the built-in configurators of the fields and replaces their formatted
 * value. Only the value of the 'slug' field is HTML and is marked as safe.
 */
#[AsTaggedItem(priority: -100)]
final class ReplacedValueConfigurator implements FieldConfiguratorInterface
{
    public function supports(FieldDto $field, EntityDto $entityDto): bool
    {
        return \in_array($field->getProperty(), ['title', 'slug', 'content', 'author.name', 'author.address.city'], true);
    }

    public function configure(FieldDto $field, EntityDto $entityDto, AdminContext $context): void
    {
        if (ReplacedValueFieldsCrudController::class !== $context->getCrud()?->getControllerFqcn()) {
            return;
        }

        if ('slug' === $field->getProperty()) {
            $field->setFormattedValue(sprintf('<mark>%s</mark> (replaced)', htmlspecialchars($field->getValue())));
            $field->setCustomOption(FieldDto::OPTION_FORMATTED_VALUE_IS_SAFE_HTML, true);

            return;
        }

        $field->setFormattedValue($field->getValue().' (replaced)');
    }
}
