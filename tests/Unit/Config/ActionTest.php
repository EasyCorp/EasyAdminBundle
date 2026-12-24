<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Config;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\TranslatableMessage;
use function Symfony\Component\Translation\t;

final class ActionTest extends TestCase
{
    #[DataProvider('provideAutomaticActionLabels')]
    public function testActionWithAutomaticLabel(string $actionName, string $automaticLabel): void
    {
        $actionConfig = Action::new($actionName)->linkToCrudAction('');

        $this->assertSame($automaticLabel, $actionConfig->getAsDto()->getLabel());
    }

    #[DataProvider('provideActionLabels')]
    public function testAllPossibleValuesForActionLabels(bool|string|\Closure|TranslatableMessage $label): void
    {
        $actionConfig = Action::new(Action::EDIT, $label)->linkToCrudAction('');

        $this->assertSame($label, $actionConfig->getAsDto()->getLabel());
    }

    public function testCallableLabelForDynamicLabelGeneration(): void
    {
        $callable = static function (object $entity): string {
            return sprintf('Delete %s', $entity);
        };

        $actionConfig = Action::new(Action::DELETE)
            ->setLabel($callable)
            ->linkToCrudAction('');

        $dto = $actionConfig->getAsDto();

        $this->assertSame($callable, $dto->getLabel());
    }

    public function testDefaultCssClass(): void
    {
        $actionConfig = Action::new(Action::DELETE)->linkToCrudAction('');

        $this->assertSame('', $actionConfig->getAsDto()->getCssClass());
        $this->assertSame('', $actionConfig->getAsDto()->getAddedCssClass());
    }

    public function testSetCssClass(): void
    {
        $actionConfig = Action::new(Action::DELETE)->linkToCrudAction('')
            ->setCssClass('foo');

        $this->assertSame('foo', $actionConfig->getAsDto()->getCssClass());
        $this->assertSame('', $actionConfig->getAsDto()->getAddedCssClass());
    }

    public function testAddCssClass(): void
    {
        $actionConfig = Action::new(Action::DELETE)->linkToCrudAction('')
            ->addCssClass('foo');

        $this->assertSame('', $actionConfig->getAsDto()->getCssClass());
        $this->assertSame('foo', $actionConfig->getAsDto()->getAddedCssClass());
    }

    public function testSetAndAddCssClass(): void
    {
        $actionConfig = Action::new(Action::DELETE)->linkToCrudAction('')
            ->setCssClass('foo')->addCssClass('bar');

        $this->assertSame('foo', $actionConfig->getAsDto()->getCssClass());
        $this->assertSame('bar', $actionConfig->getAsDto()->getAddedCssClass());
    }

    public function testSetAndAddCssClassWithSpaces(): void
    {
        $actionConfig = Action::new(Action::DELETE)->linkToCrudAction('')
            ->setCssClass('      foo1   foo2  ')->addCssClass('     bar1    bar2   ');

        $this->assertSame('foo1   foo2', $actionConfig->getAsDto()->getCssClass());
        $this->assertSame('bar1    bar2', $actionConfig->getAsDto()->getAddedCssClass());
    }

    public static function provideAutomaticActionLabels(): iterable
    {
        // format: (action name, automatic label generated for the action)
        yield ['Edit', 'Edit'];
        yield ['FooBar', 'Foo Bar'];
        yield ['fooBar', 'Foo Bar'];
        yield ['foo_Bar', 'Foo Bar'];
    }

    public static function provideActionLabels(): iterable
    {
        yield [false];
        yield [''];
        yield ['Edit'];
        yield [static fn (object $entity): string => sprintf('Edit %s', $entity)];
        yield [static function (object $entity): string {
            return sprintf('Edit %s', $entity);
        }];
        yield [t('Edit')];
    }

    public function testGetAsConfigObjectPreservesLinkToUrl(): void
    {
        $action = Action::new('my_action')
            ->linkToUrl('https://example.com');

        $dto = $action->getAsDto();
        $restoredAction = $dto->getAsConfigObject();
        $restoredDto = $restoredAction->getAsDto();

        $this->assertSame('https://example.com', $restoredDto->getUrl());
    }

    public function testGetAsConfigObjectPreservesCallableUrl(): void
    {
        $callable = static fn (): string => 'https://dynamic.example.com';
        $action = Action::new('my_action')
            ->linkToUrl($callable);

        $dto = $action->getAsDto();
        $restoredAction = $dto->getAsConfigObject();
        $restoredDto = $restoredAction->getAsDto();

        $this->assertSame($callable, $restoredDto->getUrl());
    }

    public function testGetAsConfigObjectPreservesLinkToRoute(): void
    {
        $action = Action::new('my_action')
            ->linkToRoute('my_route', ['param1' => 'value1']);

        $dto = $action->getAsDto();
        $restoredAction = $dto->getAsConfigObject();
        $restoredDto = $restoredAction->getAsDto();

        $this->assertSame('my_route', $restoredDto->getRouteName());
        $this->assertSame(['param1' => 'value1'], $restoredDto->getRouteParameters());
    }

    public function testGetAsConfigObjectPreservesLinkToCrudAction(): void
    {
        $action = Action::new('my_action')
            ->linkToCrudAction('edit');

        $dto = $action->getAsDto();
        $restoredAction = $dto->getAsConfigObject();
        $restoredDto = $restoredAction->getAsDto();

        $this->assertSame('edit', $restoredDto->getCrudActionName());
    }

    public function testSetHtmlAttributeKeepsTheOtherAttributes(): void
    {
        $translatableValue = new TranslatableMessage('Value 2');
        $actionConfig = Action::new('action1')
            ->linkToCrudAction('')
            ->setHtmlAttributes(['data-first' => 'Value 1'])
            ->setHtmlAttribute('data-second', $translatableValue);

        $this->assertSame(['data-first' => 'Value 1', 'data-second' => $translatableValue], $actionConfig->getAsDto()->getHtmlAttributes());
    }

    public function testAskConfirmationDefaultDisabled(): void
    {
        $actionConfig = Action::new('archive')->linkToCrudAction('archive');

        $this->assertFalse($actionConfig->getAsDto()->hasConfirmation());
        $this->assertFalse($actionConfig->getAsDto()->getConfirmationMessage());
    }

    public function testAskConfirmationEnabled(): void
    {
        $actionConfig = Action::new('archive')
            ->linkToCrudAction('archive')
            ->askConfirmation();

        $this->assertTrue($actionConfig->getAsDto()->hasConfirmation());
        $this->assertTrue($actionConfig->getAsDto()->getConfirmationMessage());
    }

    public function testAskConfirmationDisabled(): void
    {
        $actionConfig = Action::new('archive')
            ->linkToCrudAction('archive')
            ->askConfirmation()
            ->askConfirmation(false);

        $this->assertFalse($actionConfig->getAsDto()->hasConfirmation());
        $this->assertFalse($actionConfig->getAsDto()->getConfirmationMessage());
    }

    public function testAskConfirmationWithCustomMessage(): void
    {
        $customMessage = 'Are you sure you want to archive %entity_name%?';
        $actionConfig = Action::new('archive')
            ->linkToCrudAction('archive')
            ->askConfirmation($customMessage);

        $this->assertTrue($actionConfig->getAsDto()->hasConfirmation());
        $this->assertSame($customMessage, $actionConfig->getAsDto()->getConfirmationMessage());
    }

    public function testAskConfirmationWithTranslatableMessage(): void
    {
        $translatableMessage = new TranslatableMessage('action.archive.confirm');
        $actionConfig = Action::new('archive')
            ->linkToCrudAction('archive')
            ->askConfirmation($translatableMessage);

        $this->assertTrue($actionConfig->getAsDto()->hasConfirmation());
        $this->assertSame($translatableMessage, $actionConfig->getAsDto()->getConfirmationMessage());
    }

    public function testAskConfirmationWithClosure(): void
    {
        $closure = static fn (object $entity): string => sprintf('Archive %s?', $entity);
        $actionConfig = Action::new('archive')
            ->linkToCrudAction('archive')
            ->askConfirmation($closure, 'Archive');

        $this->assertSame($closure, $actionConfig->getAsDto()->getConfirmationMessage());
        $this->assertSame('Archive', $actionConfig->getAsDto()->getConfirmationButtonLabel());
    }

    public function testAskConfirmationWithCustomButtonLabel(): void
    {
        $actionConfig = Action::new('publish')
            ->linkToCrudAction('publish')
            ->askConfirmation('Do you accept publishing this?', 'Accept');

        $this->assertTrue($actionConfig->getAsDto()->hasConfirmation());
        $this->assertSame('Accept', $actionConfig->getAsDto()->getConfirmationButtonLabel());
    }

    public function testAskConfirmationWithTranslatableButtonLabel(): void
    {
        $translatableButton = new TranslatableMessage('action.publish.button');
        $actionConfig = Action::new('publish')
            ->linkToCrudAction('publish')
            ->askConfirmation(true, $translatableButton);

        $this->assertTrue($actionConfig->getAsDto()->hasConfirmation());
        $this->assertSame($translatableButton, $actionConfig->getAsDto()->getConfirmationButtonLabel());
    }

    public function testAskConfirmationButtonLabelDefaultsToNull(): void
    {
        $actionConfig = Action::new('archive')
            ->linkToCrudAction('archive')
            ->askConfirmation();

        $this->assertTrue($actionConfig->getAsDto()->hasConfirmation());
        $this->assertNull($actionConfig->getAsDto()->getConfirmationButtonLabel());
    }
}
