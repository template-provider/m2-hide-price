<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Model\Viewer;

use Magento\Customer\Model\Context as CustomerContext;
use Magento\Framework\App\Http\Context;

/**
 * Reads the group from the HTTP context, because the page cache keeps its pages apart by exactly this value.
 */
class StorefrontViewer implements ViewerInterface
{
    public function __construct(private readonly Context $context)
    {
    }

    public function getCustomerGroupId(): int
    {
        $groupId = $this->context->getValue(CustomerContext::CONTEXT_GROUP);

        return is_numeric($groupId) ? (int) $groupId : self::GUEST;
    }
}
