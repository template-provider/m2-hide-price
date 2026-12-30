<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Block;

use Magento\Framework\View\Element\AbstractBlock;
use TemplateProvider\Hideprice\Model\Access;

/**
 * Prices that templates write without a price box: the meta tags for social networks before Magento 2.4.8,
 * and the attribute "price" of every choice of an option. The scripts of the shop use neither.
 */
class ErasePricesFromHtml
{
    private const array PRICES = ['/<meta property="product:price:[^>]*>\s*/', '/\sprice="[^"]*"/'];

    public function __construct(private readonly Access $access)
    {
    }

    public function afterToHtml(AbstractBlock $subject, string $result): string
    {
        return $this->access->canSeePrices() ? $result : (string) preg_replace(self::PRICES, '', $result);
    }
}
