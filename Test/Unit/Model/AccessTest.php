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

    public function test_group_and_store_view_of_the_cart_decide_about_the_order(): void
    {
        $settings = self::createStub(Settings::class);
        $settings->method('isCartHiddenFrom')->willReturnMap([[4, 2, true], [4, 1, false], [5, 2, false]]);
        $guest = self::createStub(ViewerInterface::class);
        $guest->method('getCustomerGroupId')->willReturn(0);
        $integration = self::createStub(ViewerInterface::class);
        $integration->method('getCustomerGroupId')->willReturn(null);

        self::assertFalse((new Access($guest, $settings))->canOrder(4, 2));
        self::assertTrue((new Access($guest, $settings))->canOrder(4, 1));
        self::assertTrue((new Access($guest, $settings))->canOrder(5, 2));
        self::assertTrue((new Access($integration, $settings))->canOrder(4, 2));
    }

    public function test_asked_store_view_counts_beside_the_current_one(): void
    {
        $settings = self::createStub(Settings::class);
        $settings->method('isPriceHiddenFrom')->willReturnMap([[0, null, false], [0, 1, true], [0, 2, false], [5, null, true], [5, 2, false]]);
        $settings->method('isCartHiddenFrom')->willReturnMap([[0, null, true], [0, 1, true], [0, 2, false]]);
        $guest = self::createStub(ViewerInterface::class);
        $guest->method('getCustomerGroupId')->willReturn(0);
        $customer = self::createStub(ViewerInterface::class);
        $customer->method('getCustomerGroupId')->willReturn(5);
        $access = new Access($guest, $settings);

        self::assertTrue($access->canSeePrices());
        self::assertFalse($access->canSeePrices(1));
        self::assertTrue($access->canSeePrices(2));
        self::assertFalse((new Access($customer, $settings))->canSeePrices(2));

        // for a cart its own store view is the only one
        self::assertFalse($access->canAddToCart());
        self::assertFalse($access->canAddToCart(1));
        self::assertTrue($access->canAddToCart(2));
    }

    public function test_feeds_follow_the_settings_and_not_the_viewer(): void
    {
        foreach ([true, false] as $isHidden) {
            $settings = self::createStub(Settings::class);
            $settings->method('isPriceHiddenFromAnybody')->willReturn($isHidden);

            self::assertSame(!$isHidden, (new Access(self::createStub(ViewerInterface::class), $settings))->canFeedsContainPrices());
        }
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
