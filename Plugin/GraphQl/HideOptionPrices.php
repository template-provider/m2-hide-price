<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\GraphQl;

use TemplateProvider\Hideprice\Model\Access;
use TemplateProvider\Hideprice\Model\AmountEraser;

/**
 * Custom options, bundle selections and downloadable links have a price next to other fields.
 */
class HideOptionPrices
{
    public function __construct(
        private readonly Access $access,
        private readonly AmountEraser $amountEraser,
    ) {
    }

    public function afterResolve(object $subject, mixed $result): mixed
    {
        return $this->erase($result);
    }

    public function afterExecute(object $subject, mixed $result): mixed
    {
        return $this->erase($result);
    }

    public function afterGetLinksForOptionId(object $subject, mixed $result): mixed
    {
        return $this->erase($result);
    }

    private function erase(mixed $result): mixed
    {
        return \is_array($result) && !$this->access->canSeePrices()
            ? $this->amountEraser->eraseFromFields($result)
            : $result;
    }
}
