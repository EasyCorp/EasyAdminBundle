<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Rendering tests for the <twig:ea:ActionMenu:ActionList:Header> component.
 */
final class ActionMenuHeaderTest extends AbstractFieldFunctionalTestCase
{
    #[TestWith(['', 'class="dropdown-header"'])]
    #[TestWith(['class="my-header"', 'class="dropdown-header my-header"'])]
    #[TestWith([':htmlAttributes="{class: \'my-header\', \'data-foo\': \'bar\'}"', 'class="dropdown-header my-header" data-foo="bar"'])]
    #[TestWith(['class="my-header" :htmlAttributes="{class: \'other-header\'}"', 'class="dropdown-header other-header my-header"'])]
    public function testCustomClassesAreAddedToTheDefaultClass(string $attributes, string $expectedAttributes): void
    {
        $html = static::getContainer()->get('twig')
            ->createTemplate(sprintf('<twig:ea:ActionMenu:ActionList:Header label="Actions" %s />', $attributes))
            ->render();

        self::assertStringContainsString($expectedAttributes, $html);
    }
}
