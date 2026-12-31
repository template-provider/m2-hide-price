<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Unit\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TemplateProvider\Hideprice\Model\Settings;

#[CoversClass(Settings::class)]
final class SettingsTest extends TestCase
{
    #[DataProvider('configurations')]
    public function test_price_and_cart_are_read_from_their_own_settings(mixed $flag, mixed $groups, int $groupId, bool $isHidden): void
    {
        $price = $this->settings(['catalog/available/hide_price' => $flag, 'catalog/available/hide_price_groups' => $groups]);
        self::assertSame($isHidden, $price->isPriceHiddenFrom($groupId));
        self::assertFalse($price->isCartHiddenFrom($groupId));

        $cart = $this->settings(['catalog/available/hide_add_to_cart' => $flag, 'catalog/available/hide_add_to_cart_groups' => $groups]);
        self::assertSame($isHidden, $cart->isCartHiddenFrom($groupId));
        self::assertFalse($cart->isPriceHiddenFrom($groupId));
    }

    /**
     * @return iterable<string, array{mixed, mixed, int, bool}>
     */
    public static function configurations(): iterable
    {
        yield 'group is listed' => ['1', '0,4,14', 4, true];

        yield 'group is listed with spaces' => ['1', '0, 4', 4, true];

        yield 'guest is listed' => ['1', '0', 0, true];

        yield 'group is not listed' => ['1', '0,14', 4, false];

        yield 'switched off' => ['0', '0,4', 4, false];

        yield 'not a number, as older versions compared loosely' => ['1', '4abc', 4, false];

        yield 'no groups selected, guest' => ['1', '', 0, false];

        yield 'groups never saved, guest' => ['1', null, 0, false];

        yield 'a single group saved as a number' => ['1', 4, 4, true];
    }

    public function test_price_is_hidden_from_anybody_when_a_group_is_selected(): void
    {
        $isHidden = fn (mixed $flag, mixed $groups): bool => $this->settings([
            'catalog/available/hide_price' => $flag,
            'catalog/available/hide_price_groups' => $groups,
        ])->isPriceHiddenFromAnybody();

        self::assertTrue($isHidden('1', '0'));
        self::assertTrue($isHidden('1', '4,5'));
        self::assertFalse($isHidden('1', ''));
        self::assertFalse($isHidden('1', null));
        self::assertFalse($isHidden('0', '4'));
    }

    public function test_cart_can_be_asked_for_another_store_view(): void
    {
        $settings = $this->settings([
            'catalog/available/hide_add_to_cart@2' => '1',
            'catalog/available/hide_add_to_cart_groups@2' => '4',
        ]);

        self::assertTrue($settings->isCartHiddenFrom(4, 2));
        self::assertFalse($settings->isCartHiddenFrom(4, 1));
        self::assertFalse($settings->isCartHiddenFrom(4));
    }

    public function test_replacement_is_trimmed_and_may_be_missing(): void
    {
        self::assertSame('Log in', $this->settings(['catalog/available/hide_price_text' => " Log in\n"])->getPriceReplacement());
        self::assertSame('', $this->settings([])->getPriceReplacement());
    }

    /**
     * rest/all works in store 0.
     */
    public function test_what_any_store_view_hides_is_hidden_without_a_store_view(): void
    {
        $values = [
            'catalog/available/hide_price@1' => '0',
            'catalog/available/hide_price_groups@1' => '7',
            'catalog/available/hide_price@2' => '1',
            'catalog/available/hide_price_groups@2' => '0,4',
            'catalog/available/hide_price@3' => '1',
            'catalog/available/hide_price_groups@3' => '5',
        ];

        foreach ([[$this->settings($values, currentStoreId: 0), null], [$this->settings($values), 0]] as [$settings, $storeId]) {
            self::assertTrue($settings->isPriceHiddenFrom(0, $storeId));
            self::assertTrue($settings->isPriceHiddenFrom(5, $storeId));
            self::assertFalse($settings->isPriceHiddenFrom(7, $storeId));
            self::assertFalse($settings->isCartHiddenFrom(0, $storeId));
        }

        self::assertFalse($this->settings($values)->isPriceHiddenFrom(0));
        self::assertTrue($this->settings($values)->isPriceHiddenFromAnybody());
        self::assertFalse($this->settings([])->isPriceHiddenFromAnybody());
    }

    /**
     * @param array<string, mixed> $values with "@" and the store view, otherwise for store view 1
     */
    private function settings(array $values, int $currentStoreId = 1): Settings
    {
        $scopeConfig = self::createStub(ScopeConfigInterface::class);
        $read = static fn (string $path, string $scope, ?int $storeId): mixed => 'store' === $scope
            ? $values[$path . '@' . ($storeId ?? $currentStoreId)] ?? (1 === ($storeId ?? $currentStoreId) ? $values[$path] ?? null : null)
            : null;
        $scopeConfig->method('getValue')->willReturnCallback($read);
        $scopeConfig->method('isSetFlag')->willReturnCallback(static fn (string $path, string $scope, ?int $storeId): bool => (bool) $read($path, $scope, $storeId));

        $store = static function (int $id): StoreInterface {
            $store = self::createStub(StoreInterface::class);
            $store->method('getId')->willReturn((string) $id);

            return $store;
        };
        $storeManager = self::createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store($currentStoreId));
        $storeManager->method('getStores')->willReturn(['default' => $store(1), 'second' => $store(2), 'third' => $store(3)]);

        return new Settings($scopeConfig, $storeManager);
    }
}
