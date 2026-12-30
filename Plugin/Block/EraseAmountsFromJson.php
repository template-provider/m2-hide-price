<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Block;

use TemplateProvider\Hideprice\Model\Access;
use TemplateProvider\Hideprice\Model\AmountEraser;

/**
 * The product page carries the prices of all options and variants as JSON for the scripts.
 */
class EraseAmountsFromJson
{
    public function __construct(
        private readonly Access $access,
        private readonly AmountEraser $amountEraser,
    ) {
    }

    public function afterGetJsonConfig(object $subject, string $result): string
    {
        return $this->erase($result);
    }

    public function afterGetPricesJson(object $subject, string $result): string
    {
        return $this->erase($result);
    }

    private function erase(string $json): string
    {
        return $this->access->canSeePrices() ? $json : $this->amountEraser->eraseFromJson($json);
    }
}
