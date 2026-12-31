<?php

/**
 * Creates the catalog, customers and store views the HTTP tests work with.
 *
 * Every price is unique, so that a test can search a whole response for it.
 */

declare(strict_types = 1);

use Magento\Bundle\Api\Data\LinkInterfaceFactory;
use Magento\Bundle\Api\Data\OptionInterfaceFactory;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Api\Data\ProductCustomOptionInterfaceFactory;
use Magento\Catalog\Api\Data\ProductCustomOptionValuesInterfaceFactory;
use Magento\Catalog\Api\Data\ProductLinkInterfaceFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ProductFactory;
use Magento\Catalog\Model\ResourceModel\Eav\AttributeFactory;
use Magento\Catalog\Setup\CategorySetup;
use Magento\Catalog\Setup\CategorySetupFactory;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Config\Model\ResourceModel\Config;
use Magento\ConfigurableProduct\Helper\Product\Options\Factory as ConfigurableOptionsFactory;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Downloadable\Api\Data\LinkInterfaceFactory as DownloadableLinkFactory;
use Magento\Downloadable\Api\DomainManagerInterface;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\App\Bootstrap;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\State;
use Magento\Framework\ObjectManager\ConfigLoaderInterface;
use Magento\Framework\Registry;
use Magento\Integration\Api\IntegrationServiceInterface;
use Magento\Integration\Api\OauthServiceInterface;
use Magento\Integration\Model\Integration;
use Magento\Store\Model\StoreFactory;
use Magento\Store\Model\StoreManagerInterface;

require '/magento/app/bootstrap.php';

$objectManager = Bootstrap::create(BP, $_SERVER)->getObjectManager();
$objectManager->get(State::class)->setAreaCode('adminhtml');
$objectManager->configure(
    $objectManager->get(ConfigLoaderInterface::class)->load('adminhtml'),
);
$objectManager->get(Registry::class)->register('isSecureArea', true);

$config = $objectManager->get(Config::class);
$products = $objectManager->get(ProductRepositoryInterface::class);
$storeManager = $objectManager->get(StoreManagerInterface::class);

// Customer groups and customers

$groupIds = [];

foreach (['Hidden', 'Trusted'] as $code) {
    $group = $objectManager->get(GroupInterfaceFactory::class)->create()->setCode($code)->setTaxClassId(3);
    $groupIds[$code] = (int) $objectManager->get(GroupRepositoryInterface::class)->save($group)->getId();
}

foreach (['hidden@example.com' => 'Hidden', 'trusted@example.com' => 'Trusted', 'moving@example.com' => 'Hidden'] as $email => $code) {
    $customer = $objectManager->get(CustomerInterfaceFactory::class)->create()
        ->setEmail($email)
        ->setFirstname($code)
        ->setLastname('Customer')
        ->setWebsiteId(1)
        ->setStoreId(1)
        ->setGroupId($groupIds[$code]);
    $objectManager->get(AccountManagementInterface::class)->createAccount($customer, 'Password-123');
}

// Store views, one for each combination of the settings

$settings = [
    'default' => ['hide_price' => 1, 'hide_add_to_cart' => 1, 'hide_price_text' => 'Log in to see prices'],
    'open' => ['hide_price' => 0, 'hide_add_to_cart' => 0],
    'no_cart' => ['hide_price' => 0, 'hide_add_to_cart' => 1],
    'no_price' => [
        'hide_price' => 1,
        'hide_add_to_cart' => 0,
        'hide_price_text' => '<a href="/customer/account/login">Log in</a><script>alert("text")</script>',
    ],
];

foreach ($settings as $code => $values) {
    $store = $objectManager->get(StoreFactory::class)->create()->load($code);

    if (!$store->getId()) {
        $store->setCode($code)->setName($code)->setWebsiteId(1)->setGroupId(1)->setIsActive(1)->save();
    }

    $values += [
        'hide_price_groups' => '0,' . $groupIds['Hidden'],
        'hide_add_to_cart_groups' => '0,' . $groupIds['Hidden'],
    ];

    foreach ($values as $name => $value) {
        $config->saveConfig('catalog/available/' . $name, $value, 'stores', (int) $store->getId());
    }
}

// Off by default, as in a shop where only one website hides something
$config->saveConfig('catalog/available/hide_price', '0');
$config->saveConfig('catalog/available/hide_add_to_cart', '0');

$config->saveConfig('web/url/use_store', '1');
$config->saveConfig('rss/config/active', '1');
$config->saveConfig('rss/catalog/special', '1');
$config->saveConfig('rss/catalog/category', '1');
$config->saveConfig('rss/catalog/new', '1');
$config->saveConfig('rss/wishlist/active', '1');
$config->saveConfig('oauth/consumer/enable_integration_as_bearer', '1');
$config->saveConfig('admin/security/use_form_key', '0');
$config->saveConfig('customer/captcha/enable', '0');
$storeManager->reinitStores();
$objectManager->get(ReinitableConfigInterface::class)->reinit();

// Catalog, in the scope of all store views

$storeManager->setCurrentStore(0);

$category = $objectManager->get(CategoryFactory::class)->create()
    ->setName('Machines')
    ->setUrlKey('machines')
    ->setIsActive(true)
    ->setIncludeInMenu(true)
    ->setIsAnchor(1)
    ->setParentId(2);
$categoryId = (int) $objectManager->get(CategoryRepositoryInterface::class)->save($category)->getId();

$newProduct = static function (string $sku, string $type, ?float $price) use ($objectManager, $categoryId): Product {
    $product = $objectManager->get(ProductFactory::class)->create();

    return $product
        ->setTypeId($type)
        ->setSku($sku)
        ->setName('Machine ' . $sku)
        ->setUrlKey($sku)
        ->setAttributeSetId($product->getDefaultAttributeSetId())
        ->setWebsiteIds([1])
        ->setCategoryIds([$categoryId])
        ->setVisibility(Visibility::VISIBILITY_BOTH)
        ->setStatus(1)
        ->setTaxClassId(0)
        ->setPrice($price)
        ->setStockData(['qty' => 1000, 'is_in_stock' => 1, 'use_config_manage_stock' => 1]);
};

$simple = $newProduct('simple', 'simple', 4711.11)
    ->setSpecialPrice(4622.22)
    ->setSpecialToDate('2099-12-31')
    ->setDescription('Drills and saws')
    ->setShortDescription('Drills')
    ->setNewsFromDate('2020-01-01')
    ->setNewsToDate('2099-12-31')
    ->setTierPrice([
        ['website_id' => 0, 'cust_group' => 32000, 'price_qty' => 10, 'price' => 4533.33],
    ]);
$optionValue = $objectManager->get(ProductCustomOptionValuesInterfaceFactory::class)->create()
    ->setTitle('Engraving')->setPrice(455.55)->setPriceType('fixed')->setSortOrder(1);
$option = $objectManager->get(ProductCustomOptionInterfaceFactory::class)->create()
    ->setTitle('Extra')->setType('drop_down')->setIsRequire(false)->setSortOrder(1)
    ->setProductSku('simple')->setValues([$optionValue]);
$simple->setHasOptions(true)->setCanSaveCustomOptions(true)->setOptions([$option]);
$products->save($simple);

$products->save($newProduct('plain', 'simple', 4411.11));

$setup = $objectManager->get(CategorySetupFactory::class)->create();
$attribute = $objectManager->get(AttributeFactory::class)->create();
$attribute->setData([
    'attribute_code' => 'machine_size',
    'entity_type_id' => CategorySetup::CATALOG_PRODUCT_ENTITY_TYPE_ID,
    'is_global' => 1,
    'is_user_defined' => 1,
    'frontend_input' => 'select',
    'is_filterable' => 1,
    'is_visible_on_front' => 1,
    'used_in_product_listing' => 1,
    'backend_type' => 'int',
    'frontend_label' => ['Size'],
    'option' => ['value' => ['small' => ['Small'], 'large' => ['Large']], 'order' => ['small' => 1, 'large' => 2]],
]);
$attribute->save();
$setup->addAttributeToGroup('catalog_product', 'Default', 'General', $attribute->getId());
$objectManager->get(EavConfig::class)->clear();

$attribute = $objectManager->get(EavConfig::class)->getAttribute('catalog_product', 'machine_size');
$stockRegistry = $objectManager->get(StockRegistryInterface::class);

// The special price belongs to the more expensive variant in the first product and to the cheapest in the second
$configurables = [
    'configurable' => ['variant-small' => [5811.11, null], 'variant-large' => [5922.22, 5888.88]],
    'reduced' => ['reduced-small' => [5533.33, 5511.11], 'reduced-large' => [5544.44, null]],
    // the variant with the special price is sold out
    'leftover' => ['leftover-small' => [5633.33, null], 'leftover-large' => [5644.44, 5611.11]],
];

foreach ($configurables as $sku => $variants) {
    $variantIds = [];
    $optionValues = [];

    foreach ($variants as $variantSku => [$price, $specialPrice]) {
        $size = ucfirst(explode('-', $variantSku)[1]);
        $valueId = $attribute->getSource()->getOptionId($size);
        $variant = $newProduct($variantSku, 'simple', $price)
            ->setVisibility(Visibility::VISIBILITY_NOT_VISIBLE)
            ->setData('machine_size', $valueId)
            ->setSpecialPrice($specialPrice);

        if ('reduced-large' === $variantSku) {
            $variant->setTierPrice([['website_id' => 0, 'cust_group' => 32000, 'price_qty' => 10, 'price' => 5522.22]]);
        }

        if ('leftover-large' === $variantSku) {
            $variant->setStockData(['qty' => 0, 'is_in_stock' => 0, 'use_config_manage_stock' => 1]);
        }

        $variantIds[] = (int) $products->save($variant)->getId();
        $optionValues[] = ['label' => $size, 'attribute_id' => $attribute->getId(), 'value_index' => $valueId];
    }

    $configurable = $newProduct($sku, 'configurable', null);
    $configurable->getExtensionAttributes()
        ->setConfigurableProductOptions($objectManager->create(ConfigurableOptionsFactory::class)->create([[
            'attribute_id' => $attribute->getId(),
            'code' => 'machine_size',
            'label' => 'Size',
            'position' => 0,
            'values' => $optionValues,
        ]]))
        ->setConfigurableProductLinks($variantIds);
    $products->save($configurable);

    // Magento marks a configurable product without variants as sold out, and that is what it was a moment ago
    $stockRegistry->updateStockItemBySku(
        $sku,
        $stockRegistry->getStockItemBySku($sku)->setIsInStock(true),
    );
}

$bundle = $newProduct('bundle', 'bundle', 6711.11)
    ->setPriceType(1)->setPriceView(0)->setSkuType(1)->setWeightType(1)->setShipmentType(0);
$link = $objectManager->get(LinkInterfaceFactory::class)->create()
    ->setSku('plain')->setQty(1)->setPrice(677.77)->setPriceType(0)->setCanChangeQuantity(1);
$bundleOption = $objectManager->get(OptionInterfaceFactory::class)->create()
    ->setTitle('Motor')->setType('select')->setRequired(true)->setPosition(1)->setSku('bundle')
    ->setProductLinks([$link]);
$bundle->getExtensionAttributes()->setBundleProductOptions([$bundleOption]);
$products->save($bundle);

// Its price is the range of its parts, one of which has a special price
$set = $newProduct('set', 'bundle', null)
    ->setPriceType(0)->setPriceView(0)->setSkuType(1)->setWeightType(1)->setShipmentType(0);
$parts = [];

foreach (['plain', 'variant-large'] as $sku) {
    $parts[] = $objectManager->get(LinkInterfaceFactory::class)->create()
        ->setSku($sku)->setQty(1)->setPrice(0)->setPriceType(0)->setCanChangeQuantity(1);
}

$set->getExtensionAttributes()->setBundleProductOptions([
    $objectManager->get(OptionInterfaceFactory::class)->create()
        ->setTitle('Part')->setType('select')->setRequired(true)->setPosition(1)->setSku('set')
        ->setProductLinks($parts),
]);
$products->save($set);

$grouped = $newProduct('grouped', 'grouped', null);
$links = [];

foreach (['part-one' => 7811.11, 'part-two' => 7922.22] as $sku => $price) {
    $products->save($newProduct($sku, 'simple', $price));
    $productLink = $objectManager->get(ProductLinkInterfaceFactory::class)->create()
        ->setSku('grouped')->setLinkType('associated')->setLinkedProductSku($sku)
        ->setLinkedProductType('simple')->setPosition(count($links));
    $productLink->getExtensionAttributes()->setQty(1);
    $links[] = $productLink;
}

$products->save($grouped->setProductLinks($links));

$downloadable = $newProduct('downloadable', 'downloadable', 8711.11)->setLinksPurchasedSeparately(1);
$downloadableLink = $objectManager->get(DownloadableLinkFactory::class)->create()
    ->setTitle('Manual')->setPrice(877.77)->setNumberOfDownloads(0)->setIsShareable(2)->setSortOrder(0)
    ->setLinkType('url')->setLinkUrl('http://example.com/manual.pdf');
$downloadable->getExtensionAttributes()->setDownloadableProductLinks([$downloadableLink]);
$objectManager->get(DomainManagerInterface::class)->addDomains(['example.com']);
$products->save($downloadable);

// An integration, as an ERP would use it

$integration = $objectManager->get(IntegrationServiceInterface::class)->create([
    'name' => 'ERP',
    'status' => Integration::STATUS_ACTIVE,
    'setup_type' => 0,
    'all_resources' => 1,
]);
$oauth = $objectManager->get(OauthServiceInterface::class);
$oauth->createAccessToken($integration->getConsumerId(), true);

file_put_contents(BP . '/var/fixtures.json', json_encode([
    'integrationToken' => $oauth->getAccessToken($integration->getConsumerId())->getToken(),
    'groupIds' => $groupIds,
    'categoryId' => $categoryId,
], JSON_THROW_ON_ERROR));
