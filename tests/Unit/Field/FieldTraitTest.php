<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Field;

use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use PHPUnit\Framework\TestCase;

final class FieldTraitTest extends TestCase
{
    public function testSetFormTypeOption(): void
    {
        $field = TextField::new('test');
        $field->setFormTypeOption('entry_options.attr.class', 'foo');

        $formTypeOptions = $field->getAsDto()->getFormTypeOptions();
        $this->assertSame('foo', $formTypeOptions['entry_options']['attr']['class']);
    }

    public function testSetFormTypeOptionIfNotSet(): void
    {
        $field = TextField::new('test');
        $field->setFormTypeOption('entry_options.attr.class', 'foo');
        $field->setFormTypeOptionIfNotSet('entry_options.attr.class', 'bar');
        $field->setFormTypeOptionIfNotSet('entry_options.attr.id', 'bar');

        $formTypeOptions = $field->getAsDto()->getFormTypeOptions();
        $this->assertSame('foo', $formTypeOptions['entry_options']['attr']['class']);
        $this->assertSame('bar', $formTypeOptions['entry_options']['attr']['id']);
    }

    public function testAddRepriseEntriesThrowsWhenRepriseNotInstalled(): void
    {
        // Symfony Reprise is not a dependency of this package, so the guard must throw.
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('composer require symfony/reprise');

        TextField::new('test')->addRepriseEntries('admin');
    }
}
