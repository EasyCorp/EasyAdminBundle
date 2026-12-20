<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Color;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Rendering tests for the <twig:ea:Rating> component.
 */
final class RatingTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultRatingDisplaysFiveEmptyStars(): void
    {
        $rating = $this->renderRating('<twig:ea:Rating />')->filter('span.ea-rating');

        self::assertSame('ea-rating', $rating->attr('class'));
        self::assertSame('img', $rating->attr('role'));
        self::assertSame('0 out of 5', $rating->attr('aria-label'));
        self::assertCount(5, $rating->filter('.ea-rating-item'));
        self::assertCount(0, $rating->filter('.ea-rating-item-filled, .ea-rating-item-partial'));
        self::assertCount(5, $rating->filter('.ea-rating-item > span.icon.ea-rating-icon.ea-rating-icon-outline[aria-hidden="true"] > svg'));
        self::assertCount(0, $rating->filter('.ea-rating-icon-solid'));
    }

    public function testFilledStarsAreSolidAndEmptyStarsAreOutlines(): void
    {
        $rating = $this->renderRating('<twig:ea:Rating value="{{ 3.5 }}" />');
        $solidStarSvg = $this->renderRating('<twig:ea:Icon name="internal:star" />')->filter('svg')->outerHtml();
        $outlineStarSvg = $this->renderRating('<twig:ea:Icon name="internal:star-outline" />')->filter('svg')->outerHtml();
        self::assertNotSame($solidStarSvg, $outlineStarSvg);

        self::assertSame(
            [[$solidStarSvg], [$solidStarSvg], [$solidStarSvg], [$outlineStarSvg, $solidStarSvg], [$outlineStarSvg]],
            $rating->filter('.ea-rating > .ea-rating-item')->each(static fn (Crawler $item): array => $item->filter('svg')->each(static fn (Crawler $svg): string => $svg->outerHtml()))
        );
        self::assertCount(3, $rating->filter('.ea-rating-item-filled > .ea-rating-icon-solid'));
        self::assertCount(1, $rating->filter('.ea-rating-item-partial > .ea-rating-icon-outline + .ea-rating-fill > .ea-rating-icon-solid'));
        self::assertCount(2, $rating->filter('.ea-rating > .ea-rating-item:not(.ea-rating-item-filled) > .ea-rating-icon-outline'));
    }

    public function testInputModeRendersBothStarsInEveryItem(): void
    {
        $fieldset = $this->renderRating('<twig:ea:Rating name="score" value="{{ 2 }}" />')->filter('fieldset');

        $solidStarSvg = $this->renderRating('<twig:ea:Icon name="internal:star" />')->filter('svg')->outerHtml();
        $outlineStarSvg = $this->renderRating('<twig:ea:Icon name="internal:star-outline" />')->filter('svg')->outerHtml();

        self::assertSame(
            array_fill(0, 5, [$outlineStarSvg, $solidStarSvg]),
            $fieldset->filter('label.ea-rating-item')->each(static fn (Crawler $item): array => $item->filter('span.icon.ea-rating-icon[aria-hidden="true"] > svg')->each(static fn (Crawler $svg): string => $svg->outerHtml()))
        );
        self::assertCount(5, $fieldset->filter('label.ea-rating-item > .ea-rating-icon-outline + .ea-rating-icon-solid'));
    }

    public function testWholeValueFillsThatNumberOfStars(): void
    {
        $rating = $this->renderRating('<twig:ea:Rating value="{{ 3 }}" />')->filter('.ea-rating');

        self::assertSame('3 out of 5', $rating->attr('aria-label'));
        self::assertSame(
            ['ea-rating-item ea-rating-item-filled', 'ea-rating-item ea-rating-item-filled', 'ea-rating-item ea-rating-item-filled', 'ea-rating-item', 'ea-rating-item'],
            $rating->filter('.ea-rating > .ea-rating-item')->each(static fn (Crawler $item): ?string => $item->attr('class'))
        );
    }

    public function testFractionalValueDrawsAPartialStar(): void
    {
        $rating = $this->renderRating('<twig:ea:Rating value="{{ 3.5 }}" />')->filter('.ea-rating');

        self::assertSame('3.5 out of 5', $rating->attr('aria-label'));
        self::assertCount(3, $rating->filter('.ea-rating-item-filled'));

        $partialStar = $rating->filter('.ea-rating-item-partial');
        self::assertCount(1, $partialStar);
        self::assertSame('ea-rating-item ea-rating-item-partial ea-rating-item-partial-50', $partialStar->attr('class'));
        self::assertCount(1, $partialStar->filter('.ea-rating-item-partial > .ea-rating-icon-outline'));
        self::assertCount(1, $partialStar->filter('.ea-rating-fill > .ea-rating-icon-solid'));
        self::assertCount(2, $partialStar->filter('svg'));
    }

    #[TestWith([4.26, 'ea-rating-item-partial-30'])]
    #[TestWith([4.94, 'ea-rating-item-partial-90'])]
    #[TestWith(['2.1', 'ea-rating-item-partial-10'])]
    public function testFractionsAreRoundedToTenths(float|string $value, string $expectedClass): void
    {
        $rating = $this->renderRating('<twig:ea:Rating value="{{ value }}" />', ['value' => $value]);

        self::assertCount(1, $rating->filter('.'.$expectedClass));
    }

    public function testFractionsCloseToAWholeStarAreNotDrawnAsPartial(): void
    {
        $rating = $this->renderRating('<twig:ea:Rating value="{{ 3.97 }}" />');

        self::assertCount(4, $rating->filter('.ea-rating-item-filled'));
        self::assertCount(0, $rating->filter('.ea-rating-item-partial'));
        self::assertSame('3.97 out of 5', $rating->filter('.ea-rating')->attr('aria-label'));
    }

    #[TestWith([-2, '0 out of 5', 0])]
    #[TestWith([9, '5 out of 5', 5])]
    public function testValueIsClampedBetweenZeroAndMax(int $value, string $expectedLabel, int $expectedFilledStars): void
    {
        $rating = $this->renderRating('<twig:ea:Rating value="{{ value }}" />', ['value' => $value]);

        self::assertSame($expectedLabel, $rating->filter('.ea-rating')->attr('aria-label'));
        self::assertCount($expectedFilledStars, $rating->filter('.ea-rating-item-filled'));
    }

    public function testNullValueDisplaysEmptyStars(): void
    {
        $rating = $this->renderRating('<twig:ea:Rating value="{{ value }}" />', ['value' => null]);

        self::assertSame('0 out of 5', $rating->filter('.ea-rating')->attr('aria-label'));
        self::assertCount(5, $rating->filter('.ea-rating-item'));
        self::assertCount(0, $rating->filter('.ea-rating-item-filled, .ea-rating-item-partial'));
    }

    public function testValueCloseToMaxDoesNotOverflow(): void
    {
        $rating = $this->renderRating('<twig:ea:Rating value="{{ 4.96 }}" />');

        self::assertSame('4.96 out of 5', $rating->filter('.ea-rating')->attr('aria-label'));
        self::assertCount(5, $rating->filter('.ea-rating-item'));
        self::assertCount(5, $rating->filter('.ea-rating-item-filled'));
    }

    #[TestWith([0, 1, '1 out of 1'])]
    #[TestWith([-3, 1, '1 out of 1'])]
    #[TestWith([4.6, 5, '3 out of 5'])]
    #[TestWith(['10', 10, '3 out of 10'])]
    public function testMaxIsAPositiveInteger(int|float|string $max, int $expectedStars, string $expectedLabel): void
    {
        $rating = $this->renderRating('<twig:ea:Rating value="{{ 3 }}" max="{{ max }}" />', ['max' => $max]);

        self::assertCount($expectedStars, $rating->filter('.ea-rating-item'));
        self::assertSame($expectedLabel, $rating->filter('.ea-rating')->attr('aria-label'));
    }

    public function testMaxChangesTheNumberOfStars(): void
    {
        $rating = $this->renderRating('<twig:ea:Rating value="{{ 7 }}" max="{{ 10 }}" />');

        self::assertSame('7 out of 10', $rating->filter('.ea-rating')->attr('aria-label'));
        self::assertCount(10, $rating->filter('.ea-rating-item'));
        self::assertCount(7, $rating->filter('.ea-rating-item-filled'));
    }

    #[TestWith(['sm', 'ea-rating ea-rating-sm'])]
    #[TestWith(['md', 'ea-rating'])]
    #[TestWith(['lg', 'ea-rating ea-rating-lg'])]
    #[TestWith(['xl', 'ea-rating'])]
    public function testSizeAsString(string $size, string $expectedClass): void
    {
        $rating = $this->renderRating('<twig:ea:Rating size="{{ size }}" />', ['size' => $size]);

        self::assertSame($expectedClass, $rating->filter('.ea-rating')->attr('class'));
    }

    public function testSizeAsEnum(): void
    {
        $rating = $this->renderRating('<twig:ea:Rating size="{{ size }}" />', ['size' => Size::Large]);

        self::assertSame('ea-rating ea-rating-lg', $rating->filter('.ea-rating')->attr('class'));
    }

    #[TestWith(['primary'])]
    #[TestWith(['success'])]
    #[TestWith(['warning'])]
    #[TestWith(['danger'])]
    #[TestWith(['info'])]
    public function testColorAsString(string $color): void
    {
        $rating = $this->renderRating('<twig:ea:Rating color="{{ color }}" />', ['color' => $color]);

        self::assertSame('ea-rating ea-rating-'.$color, $rating->filter('.ea-rating')->attr('class'));
    }

    public function testColorAsEnum(): void
    {
        $rating = $this->renderRating('<twig:ea:Rating color="{{ color }}" />', ['color' => Color::Danger]);

        self::assertSame('ea-rating ea-rating-danger', $rating->filter('.ea-rating')->attr('class'));
    }

    #[TestWith([null])]
    #[TestWith(['purple'])]
    public function testNullOrUnknownColorKeepsTheDefaultLook(?string $color): void
    {
        $rating = $this->renderRating('<twig:ea:Rating color="{{ color }}" />', ['color' => $color]);

        self::assertSame('ea-rating', $rating->filter('.ea-rating')->attr('class'));
    }

    public function testExtraAttributesAreMergedIntoTheRootElement(): void
    {
        $rating = $this->renderRating('<twig:ea:Rating value="{{ 4 }}" class="ms-2" id="product-rating" data-product="42" />')->filter('.ea-rating');

        self::assertSame('ea-rating ms-2', $rating->attr('class'));
        self::assertSame('product-rating', $rating->attr('id'));
        self::assertSame('42', $rating->attr('data-product'));
    }

    public function testCustomAriaLabelOverridesTheDefaultOne(): void
    {
        $rating = $this->renderRating('<twig:ea:Rating value="{{ 4 }}" aria-label="Rated 4 stars by customers" />');

        self::assertSame('Rated 4 stars by customers', $rating->filter('.ea-rating')->attr('aria-label'));
    }

    public function testInputModeRendersAFieldsetOfRadioInputs(): void
    {
        $fieldset = $this->renderRating('<twig:ea:Rating name="review[score]" />')->filter('fieldset');

        self::assertSame('ea-rating ea-rating-input', $fieldset->attr('class'));
        self::assertNull($fieldset->attr('role'));
        self::assertNull($fieldset->attr('aria-label'));
        self::assertNull($fieldset->attr('disabled'));
        self::assertSame('Rating', $fieldset->filter('legend.visually-hidden')->text());

        $radios = $fieldset->filter('label.ea-rating-item > input[type="radio"].ea-rating-radio');
        self::assertSame(['1', '2', '3', '4', '5'], $radios->each(static fn (Crawler $radio): ?string => $radio->attr('value')));
        self::assertSame(['review[score]'], array_unique($radios->each(static fn (Crawler $radio): ?string => $radio->attr('name'))));
        self::assertCount(0, $fieldset->filter('input:checked, input[required]'));
        self::assertSame(
            ['1 out of 5', '2 out of 5', '3 out of 5', '4 out of 5', '5 out of 5'],
            $fieldset->filter('label.ea-rating-item > .visually-hidden')->each(static fn (Crawler $text): string => $text->text())
        );
        self::assertCount(5, $fieldset->filter('label.ea-rating-item > span.icon.ea-rating-icon-outline[aria-hidden="true"]'));
        self::assertCount(5, $fieldset->filter('label.ea-rating-item > span.icon.ea-rating-icon-solid[aria-hidden="true"]'));
    }

    #[TestWith([4, '4'])]
    #[TestWith([3.6, '4'])]
    #[TestWith([2.4, '2'])]
    public function testValueChecksTheClosestOptionInInputMode(float|int $value, string $expectedCheckedValue): void
    {
        $radios = $this->renderRating('<twig:ea:Rating name="score" value="{{ value }}" />', ['value' => $value])->filter('input[checked]');

        self::assertCount(1, $radios);
        self::assertSame($expectedCheckedValue, $radios->attr('value'));
    }

    public function testInputModeProps(): void
    {
        $fieldset = $this->renderRating('<twig:ea:Rating name="score" max="{{ 3 }}" required disabled size="sm" color="primary" class="mb-3" />')->filter('fieldset');

        self::assertSame('ea-rating ea-rating-sm ea-rating-primary ea-rating-input mb-3', $fieldset->attr('class'));
        self::assertNotNull($fieldset->attr('disabled'));
        self::assertCount(3, $fieldset->filter('input[type="radio"][required]'));
        self::assertSame('3 out of 3', $fieldset->filter('label.ea-rating-item')->last()->text());
    }

    public function testEmptyNameDisplaysTheScore(): void
    {
        $rating = $this->renderRating('<twig:ea:Rating name="" value="{{ 3 }}" />');

        self::assertCount(0, $rating->filter('fieldset, input'));
        self::assertSame('3 out of 5', $rating->filter('span.ea-rating')->attr('aria-label'));
    }

    public function testSeveralInputsInTheSameFormDontUseIds(): void
    {
        $html = $this->renderRatingHtml('<form><twig:ea:Rating name="review[product]" /><twig:ea:Rating name="review[delivery]" /></form>');

        self::assertStringNotContainsString(' id="', $html);
        self::assertStringNotContainsString(' for="', $html);
        self::assertCount(10, (new Crawler($html))->filter('label.ea-rating-item > input[type="radio"]'));
    }

    public function testAriaLabelNamesTheFieldInInputMode(): void
    {
        $fieldset = $this->renderRating('<twig:ea:Rating name="score" aria-label="Rate the delivery" />')->filter('fieldset');

        self::assertSame('Rate the delivery', $fieldset->attr('aria-label'));
        self::assertSame('Rating', $fieldset->filter('legend.visually-hidden')->text());
    }

    public function testTextPropsAreEscaped(): void
    {
        $html = $this->renderRatingHtml('<twig:ea:Rating name="{{ name }}" aria-label="{{ label }}" />', [
            'name' => 'score"><script>alert(1)</script>',
            'label' => '<b>Rate</b> this',
        ]);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('<b>', $html);
        self::assertStringContainsString('name="score&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', $html);
        self::assertStringContainsString('&lt;b&gt;Rate&lt;/b&gt; this', $html);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderRating(string $template, array $context = []): Crawler
    {
        return new Crawler('<div id="root">'.$this->renderRatingHtml($template, $context).'</div>');
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderRatingHtml(string $template, array $context = []): string
    {
        return trim(static::getContainer()->get('twig')->createTemplate($template)->render($context));
    }
}
