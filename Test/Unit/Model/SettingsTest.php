<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Unit\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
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
        $price = self::settings(['catalog/available/hide_price' => $flag, 'catalog/available/hide_price_groups' => $groups]);
        self::assertSame($isHidden, $price->isPriceHiddenFrom($groupId));
        self::assertFalse($price->isCartHiddenFrom($groupId));

        $cart = self::settings(['catalog/available/hide_add_to_cart' => $flag, 'catalog/available/hide_add_to_cart_groups' => $groups]);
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

    public function test_replacement_is_trimmed_and_may_be_missing(): void
    {
        self::assertSame('Log in', self::settings(['catalog/available/hide_price_text' => " Log in\n"])->getPriceReplacement());
        self::assertSame('', self::settings([])->getPriceReplacement());
    }

    /**
     * @param array<string, mixed> $values
     */
    private static function settings(array $values): Settings
    {
        return new Settings(new readonly class($values) implements ScopeConfigInterface {
            /**
             * @param array<string, mixed> $values
             */
            public function __construct(private array $values)
            {
            }

            public function getValue($path, $scopeType = self::SCOPE_TYPE_DEFAULT, $scopeCode = null): mixed
            {
                return 'store' === $scopeType ? $this->values[$path] ?? null : null;
            }

            public function isSetFlag($path, $scopeType = self::SCOPE_TYPE_DEFAULT, $scopeCode = null): bool
            {
                return (bool) $this->getValue($path, $scopeType, $scopeCode);
            }
        });
    }
}
