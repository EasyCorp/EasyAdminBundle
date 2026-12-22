<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Form\DataAccessor;

use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Form\DataAccessor\NestedPropertyPathAccessors;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyPath;

final class NestedPropertyPathAccessorsTest extends TestCase
{
    public function testValuesAreReadAndWrittenWithTheGivenPropertyAccessor(): void
    {
        // the default property accessor doesn't call __call(), so this only works
        // when the accessors use the property accessor that they receive
        $propertyAccessor = PropertyAccess::createPropertyAccessorBuilder()->enableMagicCall()->getPropertyAccessor();

        $publisher = new class {
            /**
             * @var array<string, string[]>
             */
            private array $values = ['blogPosts' => ['first post']];

            /**
             * @param array<int, mixed> $arguments
             */
            public function __call(string $name, array $arguments): mixed
            {
                $property = lcfirst(substr($name, 3));
                if (str_starts_with($name, 'set')) {
                    $this->values[$property] = $arguments[0];

                    return null;
                }

                return $this->values[$property];
            }
        };
        $blogPost = new \stdClass();
        $blogPost->publisher = $publisher;

        $form = $this->createStub(FormInterface::class);
        $form->method('getPropertyPath')->willReturn(new PropertyPath('publisher.blogPosts'));

        $field = new FieldDto();
        (new NestedPropertyPathAccessors($propertyAccessor))->configure($field);
        $getter = $field->getFormTypeOption('getter');
        $setter = $field->getFormTypeOption('setter');

        static::assertSame(['first post'], $getter($blogPost, $form));

        $setter($blogPost, ['second post'], $form);

        static::assertSame(['second post'], $publisher->getBlogPosts());
    }
}
