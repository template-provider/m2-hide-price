<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Catalog;

use Closure;
use Magento\Catalog\Api\Data\ProductRenderInterface;
use Magento\Catalog\Api\ProductRenderListInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResults;
use TemplateProvider\Hideprice\Model\Access;
use TemplateProvider\Hideprice\Model\AmountEraser;

/**
 * REST at /V1/products-render-info takes the store view from a parameter.
 */
class EraseListedPrices
{
    public function __construct(
        private readonly Access $access,
        private readonly AmountEraser $amountEraser,
    ) {
    }

    public function aroundGetList(
        ProductRenderListInterface $subject,
        Closure $proceed,
        SearchCriteriaInterface $searchCriteria,
        mixed $storeId,
        mixed $currencyCode,
    ): mixed {
        // Asked first, because Magento switches to the store view of the parameter on the way
        $canSeePrices = $this->access->canSeePrices(is_numeric($storeId) ? (int) $storeId : 0);
        $result = $proceed($searchCriteria, $storeId, $currencyCode);

        if (!$canSeePrices && $result instanceof SearchResults) {
            foreach ($result->getItems() as $item) {
                $priceInfo = $item instanceof ProductRenderInterface ? $item->getPriceInfo() : null;

                if (\is_object($priceInfo)) {
                    $this->amountEraser->eraseFromObject($priceInfo);
                }
            }
        }

        return $result;
    }
}
