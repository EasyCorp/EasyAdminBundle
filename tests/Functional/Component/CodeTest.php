<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Rendering tests for the <twig:ea:Code> component. The output is never trimmed,
 * because the component must not add any whitespace to the code.
 */
final class CodeTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultCodeIsInline(): void
    {
        self::assertSame(
            '<code class="ea-code">bin/console cache:clear</code>',
            $this->renderCode('<twig:ea:Code>bin/console cache:clear</twig:ea:Code>')
        );
    }

    public function testInlineCodeAddsNoWhitespaceAroundItself(): void
    {
        self::assertSame(
            '<p>Run <code class="ea-code">composer install</code>, then reload the page.</p>',
            $this->renderCode('<p>Run <twig:ea:Code>composer install</twig:ea:Code>, then reload the page.</p>')
        );
    }

    public function testLanguageOfInlineCode(): void
    {
        self::assertSame(
            '<code class="ea-code language-php" data-language="php">$this-&gt;addFlash()</code>',
            $this->renderCode('<twig:ea:Code language="php">{{ snippet }}</twig:ea:Code>', ['snippet' => '$this->addFlash()'])
        );
    }

    #[TestWith(['sm', 'ea-code ea-code-sm'])]
    #[TestWith(['md', 'ea-code'])]
    #[TestWith(['lg', 'ea-code ea-code-lg'])]
    #[TestWith(['xl', 'ea-code'])]
    public function testSizeOfInlineCode(string $size, string $expectedCssClass): void
    {
        self::assertSame(
            sprintf('<code class="%s">a1b2c3</code>', $expectedCssClass),
            $this->renderCode(sprintf('<twig:ea:Code size="%s">a1b2c3</twig:ea:Code>', $size))
        );
    }

    public function testSizeAsEnum(): void
    {
        self::assertSame(
            '<code class="ea-code ea-code-sm">a1b2c3</code>',
            $this->renderCode('<twig:ea:Code size="{{ size }}">a1b2c3</twig:ea:Code>', ['size' => Size::Small])
        );
    }

    public function testExtraAttributesAreMergedIntoTheRootElement(): void
    {
        self::assertSame(
            '<code class="ea-code language-sql my-2" data-language="sql" id="query" title="Query">SELECT 1</code>',
            $this->renderCode('<twig:ea:Code language="sql" class="my-2" id="query" title="Query">SELECT 1</twig:ea:Code>')
        );
    }

    public function testFalsyLanguageIsNotIgnored(): void
    {
        self::assertSame(
            '<code class="ea-code language-0" data-language="0">ls</code>',
            $this->renderCode('<twig:ea:Code language="0">ls</twig:ea:Code>')
        );
    }

    public function testBlankLanguageIsIgnored(): void
    {
        self::assertSame(
            '<code class="ea-code">ls</code>',
            $this->renderCode('<twig:ea:Code language=" ">ls</twig:ea:Code>')
        );
    }

    public function testContentsAndLanguageAreEscaped(): void
    {
        self::assertSame(
            '<code class="ea-code language-&quot;&gt;&lt;script&gt;" data-language="&quot;&gt;&lt;script&gt;">&lt;script&gt;alert(1)&lt;/script&gt;</code>',
            $this->renderCode('<twig:ea:Code language="{{ language }}">{{ snippet }}</twig:ea:Code>', [
                'language' => '"><script>',
                'snippet' => '<script>alert(1)</script>',
            ])
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderCode(string $template, array $context = []): string
    {
        return static::getContainer()->get('twig')->createTemplate($template)->render($context);
    }
}
