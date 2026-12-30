<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use TemplateProvider\Hideprice\Model\Access;

/**
 * Sets the flag that Magento itself checks before it prints a price: price boxes, meta tags, GraphQL and others.
 */
class ForbidPrices implements ObserverInterface
{
    public function __construct(private readonly Access $access)
    {
    }

    public function execute(Observer $observer): void
    {
        if ($this->access->canSeePrices()) {
            return;
        }

        $collection = $observer->getData('collection');

        foreach (is_iterable($collection) ? $collection : [$observer->getData('product')] as $product) {
            if ($product instanceof DataObject) {
                $product->setData('can_show_price', false);
            }
        }
    }
}
