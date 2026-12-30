<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Unit\Model;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use TemplateProvider\Hideprice\Model\Access;
use TemplateProvider\Hideprice\Model\Settings;
use TemplateProvider\Hideprice\Model\Viewer\ViewerInterface;

#[CoversClass(Access::class)]
final class AccessTest extends TestCase
{
    public function test_prices_and_cart_are_decided_independently(): void
    {
        $priceHidden = $this->access(4, isPriceHidden: true, isCartHidden: false);
        self::assertFalse($priceHidden->canSeePrices());
        self::assertTrue($priceHidden->canAddToCart());

        $cartHidden = $this->access(4, isPriceHidden: false, isCartHidden: true);
        self::assertTrue($cartHidden->canSeePrices());
        self::assertFalse($cartHidden->canAddToCart());
    }

    public function test_viewer_without_a_group_is_never_restricted(): void
    {
        $access = $this->access(null, isPriceHidden: true, isCartHidden: true);

        self::assertTrue($access->canSeePrices());
        self::assertTrue($access->canAddToCart());
        self::assertSame('', $access->getPriceReplacement());
    }

    public function test_only_guests_get_the_replacement(): void
    {
        self::assertSame('Log in', $this->access(0, isPriceHidden: true, isCartHidden: true)->getPriceReplacement());
        self::assertSame('', $this->access(4, isPriceHidden: true, isCartHidden: true)->getPriceReplacement());
    }

    private function access(?int $groupId, bool $isPriceHidden, bool $isCartHidden): Access
    {
        $viewer = self::createStub(ViewerInterface::class);
        $viewer->method('getCustomerGroupId')->willReturn($groupId);

        $settings = self::createStub(Settings::class);
        $settings->method('isPriceHiddenFrom')->willReturn($isPriceHidden);
        $settings->method('isCartHiddenFrom')->willReturn($isCartHidden);
        $settings->method('getPriceReplacement')->willReturn('Log in');

        return new Access($viewer, $settings);
    }
}
