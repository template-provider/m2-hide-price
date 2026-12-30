<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Unit\Plugin\Pricing;

use Magento\Framework\Escaper;
use Magento\Framework\Pricing\Price\PriceInterface;
use Magento\Framework\Pricing\Render\PriceBox;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use TemplateProvider\Hideprice\Model\Access;
use TemplateProvider\Hideprice\Plugin\Pricing\HidePriceBox;

#[CoversClass(HidePriceBox::class)]
final class HidePriceBoxTest extends TestCase
{
    #[TestWith([true, 'final_price', 'Log in', '$10.00'])]
    #[TestWith([false, 'final_price', 'Log in', '<span class="price-hidden">Log in</span>'])]
    #[TestWith([false, 'configured_price', 'Log in', '<span class="price-hidden">Log in</span>'])]
    #[TestWith([false, 'wishlist_configured_price', 'Log in', '<span class="price-hidden">Log in</span>'])]
    #[TestWith([false, 'tier_price', 'Log in', ''])]
    #[TestWith([false, 'final_price', '', ''])]
    public function test_box(bool $canSeePrices, string $priceCode, string $text, string $expected): void
    {
        $access = self::createStub(Access::class);
        $access->method('canSeePrices')->willReturn($canSeePrices);
        $access->method('getPriceReplacement')->willReturn($text);

        $price = self::createStub(PriceInterface::class);
        $price->method('getPriceCode')->willReturn($priceCode);
        $priceBox = self::createStub(PriceBox::class);
        $priceBox->method('getPrice')->willReturn($price);

        $escaper = self::createStub(Escaper::class);
        $escaper->method('escapeHtml')->willReturnCallback(
            static function (string $html, array $allowedTags): string {
                self::assertSame(['a', 'b', 'br', 'em', 'i', 'span', 'strong'], $allowedTags);

                return $html;
            },
        );

        self::assertSame(
            $expected,
            (new HidePriceBox($access, $escaper))->aroundToHtml($priceBox, static fn (): string => '$10.00'),
        );
    }
}
