<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Quote;

use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteManagement;
use TemplateProvider\Hideprice\Model\Access;

/**
 * The second line behind RejectProduct: a cart that got its products in another way does not become an order.
 */
class RejectOrder
{
    public function __construct(private readonly Access $access)
    {
    }

    /**
     * @throws LocalizedException
     */
    public function beforeSubmit(QuoteManagement $subject, Quote $quote): void
    {
        $this->check($quote);
    }

    /**
     * The checkout for several addresses, an optional module, does not use the class above.
     *
     * @throws LocalizedException
     */
    public function beforeCreateOrders(DataObject $subject): void
    {
        $quote = $subject->getDataUsingMethod('quote');

        if ($quote instanceof Quote) {
            $this->check($quote);
        }
    }

    /**
     * @throws LocalizedException
     */
    private function check(Quote $quote): void
    {
        if (!$this->access->canOrder((int) $quote->getCustomerGroupId(), (int) $quote->getStoreId())) {
            throw new LocalizedException(__('You can not order these products.'));
        }
    }
}
