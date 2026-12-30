<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Model\Viewer;

/**
 * The default: the backend, cron jobs and the command line work with all prices.
 */
class UnrestrictedViewer implements ViewerInterface
{
    public function getCustomerGroupId(): ?int
    {
        return null;
    }
}
