<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use TemplateProvider\Hideprice\Model\Access;

/**
 * Magento's templates show the button only for products that are salable.
 */
class HideAddToCart implements ObserverInterface
{
    public function __construct(private readonly Access $access)
    {
    }

    public function execute(Observer $observer): void
    {
        $salable = $observer->getData('salable');

        if ($salable instanceof DataObject && !$this->access->canAddToCart()) {
            $salable->setData('is_salable', false);
        }
    }
}
