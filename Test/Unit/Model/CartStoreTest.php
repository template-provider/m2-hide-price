<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Unit\Model;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Api\Data\CartItemInterface;
use Magento\Quote\Model\ResourceModel\Quote;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use TemplateProvider\Hideprice\Model\CartStore;

#[CoversClass(CartStore::class)]
final class CartStoreTest extends TestCase
{
    public function test_carts_are_found_in_every_request(): void
    {
        $item = self::createStub(CartItemInterface::class);
        $item->method('getQuoteId')->willReturn('masked-one');
        $itemOfCustomer = self::createStub(CartItemInterface::class);
        $itemOfCustomer->method('getQuoteId')->willReturn('12');
        $cart = self::createStub(CartInterface::class);
        $cart->method('getId')->willReturn(13);
        $conditions = [];

        $storeIds = $this->cartStore($conditions)->getStoreIds([
            ['cartItem' => $item],
            [$itemOfCustomer],
            [$cart],
            ['cartId' => 11, 'itemId' => 99],
            ['method', 'masked-two', null],
        ]);

        self::assertSame([1, 2, 1, 2], $storeIds);
        self::assertSame([
            ['cart.entity_id IN (?)', [12, 13, 11]],
            ['mask.masked_id IN (?)', ['masked-one', '12', 'method', 'masked-two']],
        ], $conditions);
    }

    public function test_database_is_not_asked_without_a_cart(): void
    {
        $conditions = [];

        self::assertSame([], $this->cartStore($conditions)->getStoreIds([[], [null]]));
        self::assertSame([], $conditions);
    }

    /**
     * @param list<array{string, mixed}> $conditions
     */
    private function cartStore(array &$conditions): CartStore
    {
        $select = $this->createMock(Select::class);
        $select->method('distinct')->willReturnSelf();
        $select->method('from')->with(['cart' => 'prefix_quote'], ['store_id'])->willReturnSelf();
        $select->method('joinLeft')->with(['mask' => 'prefix_quote_id_mask'], 'mask.quote_id = cart.entity_id', [])->willReturnSelf();
        $select->method('where')->willReturnCallback(static function (string $condition, mixed $value) use (&$conditions, $select): Select {
            $conditions[] = [$condition, $value];

            return $select;
        });
        $connection = self::createStub(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchCol')->willReturn(['1', '2']);
        $resource = self::createStub(Quote::class);
        $resource->method('getConnection')->willReturn($connection);

        $resource->method('getTable')->willReturnCallback(static fn (string $table): string => 'prefix_' . $table);

        return new CartStore($resource);
    }
}
