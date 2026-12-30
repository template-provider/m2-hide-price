<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Catalog;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\Data\ProductRenderInterface;
use Magento\Catalog\Ui\DataProvider\Product\ProductRenderCollectorComposite;
use TemplateProvider\Hideprice\Model\Access;
use TemplateProvider\Hideprice\Model\AmountEraser;

/**
 * Data for "recently viewed products", in the product page and in REST at /V1/products-render-info.
 */
class ErasePriceInformation
{
    public function __construct(
        private readonly Access $access,
        private readonly AmountEraser $amountEraser,
    ) {
    }

    public function afterCollect(
        ProductRenderCollectorComposite $subject,
        mixed $result,
        ProductInterface $product,
        ProductRenderInterface $productRender,
    ): void {
        $priceInfo = $productRender->getPriceInfo();

        if (\is_object($priceInfo) && !$this->access->canSeePrices()) {
            $this->amountEraser->eraseFromObject($priceInfo);
        }
    }
}
