<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Search;

use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\CatalogSearch\Model\Advanced;
use Magento\Framework\Data\Collection;
use TemplateProvider\Hideprice\Model\Access;

/**
 * The advanced search offers a field for every searchable attribute and accepts only these fields.
 */
class HidePriceField
{
    public function __construct(private readonly Access $access)
    {
    }

    /**
     * @template T of iterable<Attribute>
     *
     * @param T $result
     *
     * @return T
     */
    public function afterGetAttributes(Advanced $subject, iterable $result): iterable
    {
        if (!$result instanceof Collection || $this->access->canSeePrices()) {
            return $result;
        }

        foreach ($result as $key => $attribute) {
            if ('price' === $attribute->getAttributeCode()) {
                $result->removeItemByKey((string) $key);
            }
        }

        return $result;
    }
}
