<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Model\Viewer;

/**
 * Who looks at the prices in the current request.
 */
interface ViewerInterface
{
    public const int GUEST = 0;

    /**
     * The customer group, or null when prices are never hidden from this viewer.
     */
    public function getCustomerGroupId(): ?int;
}
