<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\GraphQl;

use TemplateProvider\Hideprice\Model\Access;
use TemplateProvider\Hideprice\Model\AmountEraser;

/**
 * Options that were chosen for the wish list. The schema of Magento does not allow null for their prices.
 */
class HideSelectedOptionPrices
{
    public function __construct(
        private readonly Access $access,
        private readonly AmountEraser $amountEraser,
    ) {
    }

    public function afterGetData(object $subject, mixed $result): mixed
    {
        return \is_array($result) && !$this->access->canSeePrices()
            ? $this->amountEraser->eraseFromRequiredFields($result)
            : $result;
    }
}
