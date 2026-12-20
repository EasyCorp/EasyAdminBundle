<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;

/**
 * Rendering tests for the <twig:ea:ActionMenu:Overlay> component.
 */
final class ActionMenuOverlayTest extends AbstractFieldFunctionalTestCase
{
    private function renderOverlay(string $template): string
    {
        return static::getContainer()->get('twig')->createTemplate($template)->render();
    }

    public function testDefaultOverlay(): void
    {
        $html = $this->renderOverlay('<twig:ea:ActionMenu:Overlay>Menu contents</twig:ea:ActionMenu:Overlay>');

        self::assertMatchesRegularExpression('/<div\s+class="dropdown-overlay">/', $html);
        self::assertStringContainsString('Menu contents', $html);
    }

    public function testStartAlignmentAddsNoClass(): void
    {
        $html = $this->renderOverlay('<twig:ea:ActionMenu:Overlay align="start">Menu contents</twig:ea:ActionMenu:Overlay>');

        self::assertMatchesRegularExpression('/<div\s+class="dropdown-overlay">/', $html);
        self::assertStringNotContainsString('align', $html);
    }

    public function testEndAlignment(): void
    {
        $html = $this->renderOverlay('<twig:ea:ActionMenu:Overlay align="end">Menu contents</twig:ea:ActionMenu:Overlay>');

        self::assertMatchesRegularExpression('/<div\s+class="dropdown-overlay dropdown-overlay-end">/', $html);
        self::assertStringNotContainsString('align=', $html);
    }

    public function testExtraAttributesAreMerged(): void
    {
        $html = $this->renderOverlay('<twig:ea:ActionMenu:Overlay align="end" class="order-actions" data-order-id="42">Menu contents</twig:ea:ActionMenu:Overlay>');

        self::assertStringContainsString('class="dropdown-overlay dropdown-overlay-end order-actions"', $html);
        self::assertStringContainsString('data-order-id="42"', $html);
    }

    public function testUnknownAlignmentIsIgnored(): void
    {
        $html = $this->renderOverlay('<twig:ea:ActionMenu:Overlay align="center">Menu contents</twig:ea:ActionMenu:Overlay>');

        self::assertMatchesRegularExpression('/<div\s+class="dropdown-overlay">/', $html);
    }
}
