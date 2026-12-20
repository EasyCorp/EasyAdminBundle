<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;

/**
 * Rendering tests for the <twig:ea:NativeSelect> component.
 */
final class NativeSelectTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultSelectUsesTheClassesOfTheFormTheme(): void
    {
        self::assertSame(
            '<select class="form-select ea-native-select"></select>',
            $this->renderSelect('<twig:ea:NativeSelect />')
        );
    }

    public function testOptionsPlaceholderAndSelectedValue(): void
    {
        self::assertSame(
            '<select class="form-select ea-native-select" name="status"><option value="">Select a status</option><option value="draft">Draft</option><option value="published" selected>Published</option></select>',
            $this->renderSelect('<twig:ea:NativeSelect name="status" value="published" placeholder="Select a status" options="{{ {draft: \'Draft\', published: \'Published\'} }}" />')
        );
    }

    public function testValuesAreComparedAsStrings(): void
    {
        self::assertSame(
            '<select class="form-select ea-native-select"><option value="0">Zero</option><option value="1" selected>One</option><option value="01">Zero one</option></select>',
            $this->renderSelect('<twig:ea:NativeSelect value="1" options="{{ {0: \'Zero\', 1: \'One\', \'01\': \'Zero one\'} }}" />')
        );
    }

    public function testNestedOptionsAreRenderedAsOptionGroups(): void
    {
        self::assertSame(
            '<select class="form-select ea-native-select"><optgroup label="Europe"><option value="es">Spain</option><option value="fr" selected>France</option></optgroup><optgroup label="America"><option value="mx">Mexico</option></optgroup></select>',
            $this->renderSelect('<twig:ea:NativeSelect value="fr" options="{{ {Europe: {es: \'Spain\', fr: \'France\'}, America: {mx: \'Mexico\'} } }}" />')
        );
    }

    public function testMultipleSelectedValues(): void
    {
        self::assertSame(
            '<select class="form-select ea-native-select" name="tags[]" multiple><option value="php" selected>PHP</option><option value="twig">Twig</option><option value="css" selected>CSS</option></select>',
            $this->renderSelect('<twig:ea:NativeSelect name="tags[]" multiple value="{{ [\'php\', \'css\'] }}" options="{{ {php: \'PHP\', twig: \'Twig\', css: \'CSS\'} }}" />')
        );
    }

    public function testContentIsRenderedAfterTheOptions(): void
    {
        self::assertSame(
            '<select class="form-select ea-native-select"><option value="es">Spain</option><option value="other">Other country</option></select>',
            $this->renderSelect('<twig:ea:NativeSelect options="{{ {es: \'Spain\'} }}"><option value="other">Other country</option></twig:ea:NativeSelect>')
        );
    }

    public function testDisabledRequiredAndInvalidSelect(): void
    {
        self::assertSame(
            '<select class="form-select ea-native-select is-invalid" disabled required aria-invalid="true"></select>',
            $this->renderSelect('<twig:ea:NativeSelect disabled required invalid />')
        );
    }

    public function testExtraAttributesAreAddedToTheSelect(): void
    {
        self::assertSame(
            '<select class="form-select ea-native-select w-auto" id="country" data-country-picker="true"></select>',
            $this->renderSelect('<twig:ea:NativeSelect class="w-auto" id="country" data-country-picker="true" />')
        );
    }

    public function testTextPropsAndOptionsAreEscaped(): void
    {
        self::assertSame(
            '<select class="form-select ea-native-select" name="a&quot;b"><option value="">&lt;b&gt;</option><option value="&quot;&gt;">&lt;script&gt;</option><optgroup label="&lt;i&gt;"><option value="x">&lt;u&gt;</option></optgroup></select>',
            $this->renderSelect('<twig:ea:NativeSelect name="{{ \'a"b\' }}" placeholder="{{ \'<b>\' }}" options="{{ {\'">\': \'<script>\', \'<i>\': {x: \'<u>\'} } }}" />')
        );
    }

    public function testPlaceholderAndLabelsAcceptTranslatableMessages(): void
    {
        self::assertSame(
            '<select class="form-select ea-native-select"><option value="">Cancel</option><option value="save" selected>Save changes</option></select>',
            $this->renderSelect('<twig:ea:NativeSelect value="save" placeholder="{{ t(\'action.cancel\', {}, \'EasyAdminBundle\') }}" options="{{ {save: t(\'action.save\', {}, \'EasyAdminBundle\')} }}" />')
        );
    }

    /**
     * TwigComponent 2.x renders boolean attributes as 'disabled' and 3.x as 'disabled=""',
     * so the output is normalized to the first form.
     */
    private function renderSelect(string $template): string
    {
        $html = static::getContainer()->get('twig')->createTemplate($template)->render();

        return trim(preg_replace('/ (checked|disabled|multiple|readonly|required)=""/', ' $1', $html));
    }
}
