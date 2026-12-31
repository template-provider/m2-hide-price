<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Catalog;

use Magento\Catalog\Model\Product;
use TemplateProvider\Hideprice\Model\Access;
use TemplateProvider\Hideprice\Model\PriceCalculation;

/**
 * Magento's templates show the button only for products that are salable. This is a plugin and not an observer of the
 * event inside, because the product keeps the result of the event and would use it for its prices as well.
 */
class HideAddToCart
{
    public function __construct(
        private readonly Access $access,
        private readonly PriceCalculation $priceCalculation,
    ) {
    }

    public function afterIsSalable(Product $subject, mixed $result): mixed
    {
        return $this->priceCalculation->isRunning() || $this->access->canAddToCart() ? $result : false;
    }

    /**
     * For configurable products this one does not call the other.
     */
    public function afterGetIsSalable(Product $subject, mixed $result): mixed
    {
        return $this->afterIsSalable($subject, $result);
    }
}
