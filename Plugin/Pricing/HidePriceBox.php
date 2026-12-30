<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Pricing;

use Magento\Framework\Escaper;
use Magento\Framework\Pricing\Render\PriceBox;
use TemplateProvider\Hideprice\Model\Access;

/**
 * Every price box of every product type extends this class. The plugin stands in front of the block cache,
 * so neither the text nor the price gets into the cache for the wrong visitor.
 */
class HidePriceBox
{
    /** The main price of a product gets the text; tier prices and others just disappear. */
    private const array MAIN_PRICES = ['final_price', 'configured_price', 'wishlist_configured_price'];

    private const array ALLOWED_TAGS = ['a', 'b', 'br', 'em', 'i', 'span', 'strong'];

    public function __construct(
        private readonly Access $access,
        private readonly Escaper $escaper,
    ) {
    }

    /**
     * @param callable(): string $proceed
     */
    public function aroundToHtml(PriceBox $subject, callable $proceed): string
    {
        if ($this->access->canSeePrices()) {
            return $proceed();
        }

        $text = $this->access->getPriceReplacement();

        if ('' === $text || !\in_array($subject->getPrice()->getPriceCode(), self::MAIN_PRICES, true)) {
            return '';
        }

        $html = $this->escaper->escapeHtml((string) __($text), self::ALLOWED_TAGS);

        return '<span class="price-hidden">' . $html . '</span>';
    }
}
