<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Dto;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\ActionGroup;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Dto\ActionConfigDto;
use PHPUnit\Framework\TestCase;

final class ActionConfigDtoTest extends TestCase
{
    public function testRemovedActionsAreEmptyByDefault(): void
    {
        $actionConfigDto = new ActionConfigDto();
        $actionConfigDto->appendAction(Crud::PAGE_INDEX, Action::new('approve')->linkToCrudAction('approveCategory')->getAsDto());
        $actionConfigDto->removeAction(Crud::PAGE_INDEX, 'publish');

        $this->assertSame([], $actionConfigDto->getRemovedActions());
    }

    public function testRemovedActionsAreKept(): void
    {
        $approve = Action::new('approve')->linkToCrudAction('approveCategory')->getAsDto();
        $export = ActionGroup::new('export')->addAction(Action::new('exportCsv')->linkToCrudAction('exportCategories'))->getAsDto();

        $actionConfigDto = new ActionConfigDto();
        $actionConfigDto->appendAction(Crud::PAGE_INDEX, $approve);
        $actionConfigDto->appendAction(Crud::PAGE_DETAIL, $approve);
        $actionConfigDto->appendAction(Crud::PAGE_INDEX, $export);
        $actionConfigDto->setActionPermission('approve', 'ROLE_ADMIN');
        $actionConfigDto->disableActions(['exportCsv']);
        $actionConfigDto->removeAction(Crud::PAGE_INDEX, 'approve');
        $actionConfigDto->removeAction(Crud::PAGE_INDEX, 'export');

        $this->assertNull($actionConfigDto->getAction(Crud::PAGE_INDEX, 'approve'));
        $this->assertNull($actionConfigDto->getAction(Crud::PAGE_INDEX, 'export'));
        $this->assertSame($approve, $actionConfigDto->getAction(Crud::PAGE_DETAIL, 'approve'));
        $this->assertSame([$approve, $export], $actionConfigDto->getRemovedActions());
        $this->assertSame(['approve' => 'ROLE_ADMIN'], $actionConfigDto->getActionPermissions());
        $this->assertSame(['exportCsv'], $actionConfigDto->getDisabledActions());
    }

    public function testReplacedActionsAreKept(): void
    {
        $approve = Action::new('approve')->linkToCrudAction('approveCategory')->getAsDto();
        $publish = Action::new('publish')->linkToCrudAction('publishCategory')->getAsDto();
        $newApprove = Action::new('approve')->linkToCrudAction('approveCategoryNow')->getAsDto();
        $newPublish = Action::new('publish')->linkToCrudAction('publishCategoryNow')->getAsDto();

        $actionConfigDto = new ActionConfigDto();
        $actionConfigDto->appendAction(Crud::PAGE_INDEX, $approve);
        $actionConfigDto->appendAction(Crud::PAGE_INDEX, $publish);
        $actionConfigDto->appendAction(Crud::PAGE_INDEX, $newApprove);
        $actionConfigDto->setAction(Crud::PAGE_INDEX, $newPublish);

        $this->assertSame($newApprove, $actionConfigDto->getAction(Crud::PAGE_INDEX, 'approve'));
        $this->assertSame($newPublish, $actionConfigDto->getAction(Crud::PAGE_INDEX, 'publish'));
        $this->assertSame([$approve, $publish], $actionConfigDto->getRemovedActions());
    }
}
