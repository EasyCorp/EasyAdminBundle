<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Rendering tests for the <twig:ea:CodeBlock> component. The output is never trimmed,
 * because the component must not add any whitespace to the code.
 */
final class CodeBlockTest extends AbstractFieldFunctionalTestCase
{
    public function testBlock(): void
    {
        self::assertSame(
            '<div class="ea-code-block"><pre class="ea-code-block-pre" dir="ltr" tabindex="0"><code>bin/console cache:clear</code></pre></div>',
            $this->renderCodeBlock('<twig:ea:CodeBlock>bin/console cache:clear</twig:ea:CodeBlock>')
        );
    }

    public function testBlockKeepsTheWhitespaceOfItsContents(): void
    {
        // the component tag drops the whitespace before the first character, so the code starts in the next line
        $template = <<<TWIG
            <div>
                <twig:ea:CodeBlock>
            easy_admin:
                design:

                    brand_color: '#4f46e5'
            </twig:ea:CodeBlock>
            </div>
            TWIG;

        $expectedHtml = <<<HTML
            <div>
                <div class="ea-code-block"><pre class="ea-code-block-pre" dir="ltr" tabindex="0"><code>easy_admin:
                design:

                    brand_color: '#4f46e5'
            </code></pre></div></div>
            HTML;

        // on Windows, Git can check out this file with CRLF line endings, but Twig always renders LF
        self::assertSame(str_replace("\r\n", "\n", $expectedHtml), $this->renderCodeBlock($template));
    }

    public function testBlockKeepsTheWhitespaceOfVariables(): void
    {
        self::assertSame(
            "<div class=\"ea-code-block\"><pre class=\"ea-code-block-pre\" dir=\"ltr\" tabindex=\"0\"><code>  indented\n\n\tafter a tab</code></pre></div>",
            $this->renderCodeBlock('<twig:ea:CodeBlock>{{ snippet }}</twig:ea:CodeBlock>', ['snippet' => "  indented\n\n\tafter a tab"])
        );
    }

    public function testWrappedBlockIsNotFocusable(): void
    {
        self::assertSame(
            '<div class="ea-code-block ea-code-block-wrap"><pre class="ea-code-block-pre" dir="ltr"><code>SELECT * FROM product</code></pre></div>',
            $this->renderCodeBlock('<twig:ea:CodeBlock wrap>SELECT * FROM product</twig:ea:CodeBlock>')
        );
    }

    public function testLanguageOfBlockIsAddedToTheCodeElement(): void
    {
        self::assertSame(
            '<div class="ea-code-block"><pre class="ea-code-block-pre" dir="ltr" tabindex="0"><code class="language-yaml" data-language="yaml">easy_admin: ~</code></pre></div>',
            $this->renderCodeBlock('<twig:ea:CodeBlock language="yaml">easy_admin: ~</twig:ea:CodeBlock>')
        );
    }

    #[TestWith(['sm', 'ea-code-block ea-code-block-sm'])]
    #[TestWith(['md', 'ea-code-block'])]
    #[TestWith(['lg', 'ea-code-block ea-code-block-lg'])]
    public function testSizeOfBlock(string $size, string $expectedCssClass): void
    {
        self::assertSame(
            sprintf('<div class="%s"><pre class="ea-code-block-pre" dir="ltr" tabindex="0"><code>a1b2c3</code></pre></div>', $expectedCssClass),
            $this->renderCodeBlock(sprintf('<twig:ea:CodeBlock size="%s">a1b2c3</twig:ea:CodeBlock>', $size))
        );
    }

    public function testSizeAsEnum(): void
    {
        self::assertStringStartsWith(
            '<div class="ea-code-block ea-code-block-sm">',
            $this->renderCodeBlock('<twig:ea:CodeBlock size="{{ size }}">a1b2c3</twig:ea:CodeBlock>', ['size' => Size::Small])
        );
    }

    public function testExtraAttributesAreMergedIntoTheRootElement(): void
    {
        self::assertSame(
            '<div class="ea-code-block my-3" id="query" data-controller="highlight"><pre class="ea-code-block-pre" dir="ltr" tabindex="0"><code>SELECT 1</code></pre></div>',
            $this->renderCodeBlock('<twig:ea:CodeBlock class="my-3" id="query" data-controller="highlight">SELECT 1</twig:ea:CodeBlock>')
        );
    }

    public function testLeadingWhitespaceOfTheContentsIsDropped(): void
    {
        // this is done by the <twig:...> syntax of Symfony UX, not by the component;
        // if this test fails, update the docs that explain how to keep that whitespace
        self::assertSame(
            "<div class=\"ea-code-block\"><pre class=\"ea-code-block-pre\" dir=\"ltr\" tabindex=\"0\"><code>if (\$product) {\n\t\$product->publish();\n}\n</code></pre></div>",
            $this->renderCodeBlock("<twig:ea:CodeBlock>\n\n\tif (\$product) {\n\t\$product->publish();\n}\n</twig:ea:CodeBlock>")
        );
    }

    public function testContentBlockKeepsTheIndentationOfTheFirstLine(): void
    {
        self::assertSame(
            "<div class=\"ea-code-block\"><pre class=\"ea-code-block-pre\" dir=\"ltr\" tabindex=\"0\"><code>    \$product->publish();\n}\n</code></pre></div>",
            $this->renderCodeBlock("<twig:ea:CodeBlock><twig:block name=\"content\">\n    \$product->publish();\n}\n</twig:block></twig:ea:CodeBlock>")
        );
    }

    public function testMarkupWrittenInTheContentsIsEscapedWithApplyEscape(): void
    {
        self::assertSame(
            "<div class=\"ea-code-block\"><pre class=\"ea-code-block-pre\" dir=\"ltr\" tabindex=\"0\"><code>    &lt;a href=&quot;/admin&quot;&gt;{{ label }}&lt;/a&gt;\n</code></pre></div>",
            $this->renderCodeBlock("<twig:ea:CodeBlock>{% apply escape %}{% verbatim %}    <a href=\"/admin\">{{ label }}</a>\n{% endverbatim %}{% endapply %}</twig:ea:CodeBlock>")
        );
    }

    public function testEmptyBlock(): void
    {
        self::assertSame(
            '<div class="ea-code-block"><pre class="ea-code-block-pre" dir="ltr" tabindex="0"><code></code></pre></div>',
            $this->renderCodeBlock('<twig:ea:CodeBlock></twig:ea:CodeBlock>')
        );
    }

    #[TestWith(['Shell Session', 'language-shell-session', 'Shell Session'])]
    #[TestWith([' PHP ', 'language-php', 'PHP'])]
    #[TestWith(['0', 'language-0', '0'])]
    #[TestWith(['c++', 'language-c++', 'c++'])]
    #[TestWith(["Shell\td-none", 'language-shell-d-none', "Shell\td-none"])]
    #[TestWith(["Shell\nd-none", 'language-shell-d-none', "Shell\nd-none"])]
    #[TestWith(["Shell\r\n\fd-none", 'language-shell-d-none', "Shell\r\n\fd-none"])]
    public function testLanguageIsTurnedIntoASingleCssClass(string $language, string $expectedCssClass, string $expectedDataLanguage): void
    {
        self::assertSame(
            sprintf('<div class="ea-code-block"><pre class="ea-code-block-pre" dir="ltr" tabindex="0"><code class="%s" data-language="%s">ls</code></pre></div>', $expectedCssClass, $expectedDataLanguage),
            $this->renderCodeBlock('<twig:ea:CodeBlock language="{{ language }}">ls</twig:ea:CodeBlock>', ['language' => $language])
        );
    }

    public function testNamedBlockIsARegion(): void
    {
        self::assertSame(
            '<div class="ea-code-block" role="region" aria-label="Installation commands"><pre class="ea-code-block-pre" dir="ltr" tabindex="0"><code>ls</code></pre></div>',
            $this->renderCodeBlock('<twig:ea:CodeBlock aria-label="Installation commands">ls</twig:ea:CodeBlock>')
        );
        self::assertSame(
            '<div class="ea-code-block ea-code-block-wrap" role="region" aria-labelledby="title"><pre class="ea-code-block-pre" dir="ltr"><code>ls</code></pre></div>',
            $this->renderCodeBlock('<twig:ea:CodeBlock wrap aria-labelledby="title">ls</twig:ea:CodeBlock>')
        );
    }

    public function testTranslatableAriaLabel(): void
    {
        self::assertSame(
            '<div class="ea-code-block" role="region" aria-label="Installation commands"><pre class="ea-code-block-pre" dir="ltr" tabindex="0"><code>ls</code></pre></div>',
            $this->renderCodeBlock('<twig:ea:CodeBlock aria-label="{{ name }}">ls</twig:ea:CodeBlock>', ['name' => new TranslatableMessage('Installation commands')])
        );
    }

    public function testPreAttributesAreMergedIntoThePreElement(): void
    {
        self::assertSame(
            '<div class="ea-code-block" id="query"><pre class="ea-code-block-pre line-numbers" dir="ltr" tabindex="-1"><code>SELECT 1</code></pre></div>',
            $this->renderCodeBlock('<twig:ea:CodeBlock id="query" pre:class="line-numbers" pre:tabindex="-1">SELECT 1</twig:ea:CodeBlock>')
        );
    }

    public function testContentsAndLanguageAreEscaped(): void
    {
        self::assertSame(
            '<div class="ea-code-block"><pre class="ea-code-block-pre" dir="ltr" tabindex="0"><code class="language-&quot;&gt;&lt;script&gt;" data-language="&quot;&gt;&lt;script&gt;">&lt;script&gt;alert(1)&lt;/script&gt;</code></pre></div>',
            $this->renderCodeBlock('<twig:ea:CodeBlock language="{{ language }}">{{ snippet }}</twig:ea:CodeBlock>', [
                'language' => '"><script>',
                'snippet' => '<script>alert(1)</script>',
            ])
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderCodeBlock(string $template, array $context = []): string
    {
        return static::getContainer()->get('twig')->createTemplate($template)->render($context);
    }
}
