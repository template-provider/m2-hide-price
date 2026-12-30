<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use TemplateProvider\Hideprice\Model\Access;

/**
 * The RSS feed of special products has a flag of its own.
 */
class ForbidPricesInFeed implements ObserverInterface
{
    public function __construct(private readonly Access $access)
    {
    }

    public function execute(Observer $observer): void
    {
        $product = $observer->getData('product');

        if ($product instanceof DataObject && !$this->access->canSeePrices()) {
            $product->setData('allowed_price_in_rss', false);
        }
    }
}
