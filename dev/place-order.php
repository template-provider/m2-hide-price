<?php

declare(strict_types = 1);

/*
 * Places the order of a cart without a REST or GraphQL request: php place-order.php <area> <cart id>
 *
 * "crontab" is a cron job, "global" a script on the command line. "frontend" is what payment providers call: a request
 * of the storefront without a customer who is logged in.
 */

use Magento\Framework\App\Area;
use Magento\Framework\App\Bootstrap;
use Magento\Framework\App\State;
use Magento\Framework\ObjectManager\ConfigLoaderInterface;
use Magento\Quote\Api\CartManagementInterface;

require dirname((string) getenv('SHOP_FIXTURES'), 2) . '/app/bootstrap.php';

[, $area, $cartId] = $argv;
$objectManager = Bootstrap::create(BP, $_SERVER)->getObjectManager();
$objectManager->get(State::class)->setAreaCode($area);

if (Area::AREA_GLOBAL !== $area) {
    $objectManager->configure($objectManager->get(ConfigLoaderInterface::class)->load($area));
}

try {
    echo $objectManager->get(CartManagementInterface::class)->placeOrder((int) $cartId);
} catch (Throwable $exception) {
    echo $exception->getMessage();
    exit(1);
}
