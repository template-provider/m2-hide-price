<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Unit\Plugin\Catalog;

use Magento\Catalog\Model\Product;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use TemplateProvider\Hideprice\Model\Access;
use TemplateProvider\Hideprice\Model\PriceCalculation;
use TemplateProvider\Hideprice\Plugin\Catalog\HideAddToCart;

#[CoversClass(HideAddToCart::class)]
final class HideAddToCartTest extends TestCase
{
    /**
     * A product that is sold out is so for everybody, also while a price is calculated.
     */
    #[TestWith([false, true, false, false])]
    #[TestWith([false, true, true, true])]
    #[TestWith([false, false, true, false])]
    #[TestWith([true, true, false, true])]
    #[TestWith([true, false, false, false])]
    public function test_it_hides_the_button_but_never_makes_a_product_salable(
        bool $canAddToCart,
        bool $isSalable,
        bool $isCalculatingPrice,
        bool $expected,
    ): void {
        $access = self::createStub(Access::class);
        $access->method('canAddToCart')->willReturn($canAddToCart);
        $calculation = new PriceCalculation();
        $plugin = new HideAddToCart($access, $calculation);

        foreach ([$plugin->afterIsSalable(...), $plugin->afterGetIsSalable(...)] as $method) {
            $ask = static fn (): mixed => $method(self::createStub(Product::class), $isSalable);

            self::assertSame($expected, $isCalculatingPrice ? $calculation->run($ask) : $ask());
        }
    }
}
