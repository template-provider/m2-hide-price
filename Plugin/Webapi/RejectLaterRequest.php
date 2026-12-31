<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Webapi;

use Magento\Framework\Exception\LocalizedException;
use TemplateProvider\Hideprice\Model\Access;
use TemplateProvider\Hideprice\Model\CartStore;

/**
 * Asynchronous and bulk requests are worked off later, when nobody knows any more who has sent them.
 * So everything about carts and orders is decided when the request arrives.
 */
class RejectLaterRequest
{
    /**
     * Matches the service class in every topic of Magento that fills or orders a cart. "One click" is PayPal's name for
     * a cart that is made on the product page.
     */
    private const string CART_OR_ORDER = '/cart|checkout|oneclick|order|quote/i';

    public function __construct(
        private readonly Access $access,
        private readonly CartStore $cartStore,
    ) {
    }

    /**
     * @param array<mixed> $requests
     *
     * @throws LocalizedException
     */
    public function beforePublishMass(object $subject, string $topicName, array $requests): void
    {
        if (1 !== preg_match(self::CART_OR_ORDER, $topicName)) {
            return;
        }

        // A new cart belongs to the store view of the request, and the number in that request is the customer's
        $storeIds = str_contains($topicName, 'createemptycart') ? [] : $this->cartStore->getStoreIds($requests);

        foreach ([] === $storeIds ? [null] : $storeIds as $storeId) {
            if (!$this->access->canAddToCart($storeId)) {
                throw new LocalizedException(__('You can not add products to cart.'));
            }
        }
    }
}
