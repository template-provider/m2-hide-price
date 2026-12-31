<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Model;

use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Api\Data\CartItemInterface;
use Magento\Quote\Model\ResourceModel\Quote;

/**
 * Finds the store views of the carts that an asynchronous request is about. The database is asked directly, because
 * the cart repository answers with the store view of the current request.
 */
class CartStore
{
    public function __construct(private readonly Quote $quoteResource)
    {
    }

    /**
     * @param array<mixed> $requests the parameters of each request, in the order of the service method
     *
     * @return list<int>
     */
    public function getStoreIds(array $requests): array
    {
        $cartIds = [];
        $maskedIds = [];

        foreach ($requests as $parameters) {
            foreach (\is_array($parameters) ? array_values($parameters) : [$parameters] as $position => $parameter) {
                $id = match (true) {
                    $parameter instanceof CartItemInterface => $parameter->getQuoteId(),
                    $parameter instanceof CartInterface => $parameter->getId(),
                    default => $parameter,
                };

                // a number further back can be the id of an item
                if (is_numeric($id) && (0 === $position || \is_object($parameter))) {
                    $cartIds[] = (int) $id;
                }

                if (\is_string($id)) {
                    $maskedIds[] = $id;
                }
            }
        }

        return [
            ...$this->fetchStoreIds('cart.entity_id IN (?)', $cartIds),
            ...$this->fetchStoreIds('mask.masked_id IN (?)', $maskedIds),
        ];
    }

    /**
     * @param list<int|string> $ids
     *
     * @return list<int>
     */
    private function fetchStoreIds(string $condition, array $ids): array
    {
        $connection = $this->quoteResource->getConnection();

        if ([] === $ids || false === $connection) {
            return [];
        }

        $masks = $this->quoteResource->getTable('quote_id_mask');
        $select = $connection->select()
            ->distinct()
            ->from(['cart' => $this->quoteResource->getTable('quote')], ['store_id'])
            ->joinLeft(['mask' => $masks], 'mask.quote_id = cart.entity_id', [])
            ->where($condition, $ids);

        return array_map(
            static fn (mixed $storeId): int => (int) $storeId,
            array_values(array_filter($connection->fetchCol($select), is_numeric(...))),
        );
    }
}
