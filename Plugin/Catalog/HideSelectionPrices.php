<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Catalog;

use TemplateProvider\Hideprice\Model\Access;

/**
 * The wish list and the cart describe a bundle as "1 x Name $10.00", without a price box.
 */
class HideSelectionPrices
{
    public function __construct(private readonly Access $access)
    {
    }

    /**
     * @param array<array<mixed>> $result
     *
     * @return array<array<mixed>>
     */
    public function afterGetBundleOptions(object $subject, array $result): array
    {
        if ($this->access->canSeePrices()) {
            return $result;
        }

        foreach ($result as $key => $option) {
            if (\is_array($option['value'] ?? null)) {
                // the prices, with and without tax, are the last part of the text
                $result[$key]['value'] = array_map(
                    static fn (mixed $text): mixed => \is_string($text)
                        ? preg_replace('/\s*<span class="price">.*/s', '', $text)
                        : $text,
                    $option['value'],
                );
            }
        }

        return $result;
    }
}
