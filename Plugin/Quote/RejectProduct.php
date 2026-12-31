<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Quote;

use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use TemplateProvider\Hideprice\Model\Access;

/**
 * Without the button a request can still be sent by hand, or through REST and GraphQL. All of them end here.
 */
class RejectProduct
{
    public function __construct(private readonly Access $access)
    {
    }

    /**
     * @throws LocalizedException
     */
    public function beforeAddProduct(Quote $subject): void
    {
        if (!$this->access->canAddToCart((int) $subject->getStoreId())) {
            throw new LocalizedException(__('You can not add products to cart.'));
        }
    }
}
