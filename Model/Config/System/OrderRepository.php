<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Model\Config\System;

use Magento\CatalogInventory\Model\Configuration as CatalogInventoryConfiguration;
use Magento\Shipping\Model\Config as ShippingConfig;
use Magmodules\Channable\Api\Config\System\OrderInterface;
use Magento\Tax\Model\Config as TaxConfig;

/**
 * Order provider class
 */
class OrderRepository extends ReturnsRepository implements OrderInterface
{

    /**
     * @inheritDoc
     */
    public function isOrderEnabled(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_ORDER_ENABLE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getDefaultShippingMethod(?int $storeId = null): ?string
    {
        return $this->getStoreValue(self::XML_PATH_SHIPPING_METHOD, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getCustomShippingMethodLogic(?int $storeId = null): array
    {
        $shippingMethodCustom = (string)$this->getStoreValue(self::XML_PATH_SHIPPING_CUSTOM, $storeId);
        $shippingMethodCustom = preg_replace('/\s+/', '', $shippingMethodCustom);
        $prioritizedMethods = array_flip(array_reverse(explode(';', $shippingMethodCustom)));
        return $prioritizedMethods;
    }

    /**
     * @inheritDoc
     */
    public function getFallbackShippingMethod(?int $storeId = null): ?string
    {
        return $this->getStoreValue(self::XML_PATH_SHIPPING_METHOD_FALLBACK, $storeId) ?? 'flatrate_flatrate';
    }

    /**
     * @inheritDoc
     */
    public function getAdvancedShippingMapping(?int $storeId = null): ?array
    {
        $mapping = $this->getStoreValueArray(self::XML_PATH_ADVANCED_SHIPPING_MAP, $storeId);
        return $mapping ?: null;
    }

    /**
     * @inheritDoc
     */
    public function createCustomerOnImport(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_IMPORT_CUSTOMER, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function customerGroupForOrderImport(?int $storeId = null): ?string
    {
        return $this->getStoreValue(self::XML_PATH_CUSTOMER_GROUP_ID, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function seperateHousenumber(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_SEPERATE_HOUSENUMBER, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getCustomerStreetLines(int $storeId): int
    {
        return (int)$this->getStoreValue('customer/address/street_lines', (int)$storeId);
    }

    /**
     * @inheritDoc
     */
    public function getNeedsTaxCalculation(string $type, ?int $storeId = null): bool
    {
        if ($type == 'shipping') {
            return $this->isSetFlag(TaxConfig::CONFIG_XML_PATH_SHIPPING_INCLUDES_TAX, (int)$storeId);
        } else {
            return $this->isSetFlag(TaxConfig::CONFIG_XML_PATH_PRICE_INCLUDES_TAX, (int)$storeId);
        }
    }

    /**
     * @inheritDoc
     */
    public function priceIncludesTax(?int $storeId = null): bool
    {
        return $this->isSetFlag(TaxConfig::CONFIG_XML_PATH_PRICE_INCLUDES_TAX, (int)$storeId);
    }

    /**
     * @inheritDoc
     */
    public function shippingIncludesTax(?int $storeId = null): bool
    {
        return $this->isSetFlag(TaxConfig::CONFIG_XML_PATH_SHIPPING_INCLUDES_TAX, (int)$storeId);
    }

    /**
     * @inheritDoc
     */
    public function getShippingOriginCountry(?int $storeId = null): ?string
    {
        return $this->getStoreValue(ShippingConfig::XML_PATH_ORIGIN_COUNTRY_ID, (int)$storeId) ?: null;
    }

    /**
     * @inheritDoc
     */
    public function getTaxClassShipping(?int $storeId = null): string
    {
        return (string)$this->getStoreValue(TaxConfig::CONFIG_XML_PATH_SHIPPING_TAX_CLASS, (int)$storeId);
    }

    /**
     * @inheritDoc
     */
    public function isCrossBorderTradeEnabled(?int $storeId = null): bool
    {
        return $this->isSetFlag(TaxConfig::CONFIG_XML_PATH_CROSS_BORDER_TRADE_ENABLED, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function sendOrderEmailOnImport(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_SEND_ORDER_EMAIL, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function autoInvoiceOrderOnImport(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_INVOICE_ORDER, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function deductFptTax(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_DEDUCT_FPT, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function isBusinessOrderEnabled(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_BUSINESS_ORDER, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function isTransactionFeeEnabled(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_TRANSACTION_FEE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function sendInvoiceEmailOnImport(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_SEND_INVOICE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getOrderEmailExcludedChannels(?int $storeId = null): array
    {
        return $this->getMultiselectValue(self::XML_PATH_SEND_ORDER_EMAIL_EXCLUDE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getInvoiceEmailExcludedChannels(?int $storeId = null): array
    {
        return $this->getMultiselectValue(self::XML_PATH_SEND_INVOICE_EXCLUDE, $storeId);
    }

    /**
     * Multiselect fields are stored as a comma separated string
     *
     * @param string $path
     * @param int|null $storeId
     * @return string[]
     */
    private function getMultiselectValue(string $path, ?int $storeId = null): array
    {
        $values = array_map('trim', explode(',', (string)$this->getStoreValue($path, $storeId)));

        return array_values(array_filter($values, 'strlen'));
    }

    /**
     * @inheritDoc
     */
    public function updateOrderStatusAfterImport(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_USE_CUSTOM_STATUS, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getOrderProcessingStatus(?int $storeId = null): ?string
    {
        return $this->getStoreValue(self::XML_PATH_CUSTOM_STATUS, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function useChannelOrderAsOrderIncrementId(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_USE_CHANNEL_ORDERID, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getOrderIdPrefix(?int $storeId = null): ?string
    {
        return $this->getStoreValue(self::XML_PATH_ORDERID_PREFIX, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getOrderIdPrefixPerChannel(?int $storeId = null): array
    {
        $prefixes = [];
        foreach ($this->getStoreValueArray(self::XML_PATH_ORDERID_PREFIX_CHANNEL, $storeId) as $row) {
            $channel = strtolower(trim((string)($row['channel'] ?? '')));
            $prefix = trim((string)($row['prefix'] ?? ''));
            if ($channel !== '' && $prefix !== '') {
                $prefixes[$channel] = $prefix;
            }
        }

        return $prefixes;
    }

    /**
     * @inheritDoc
     */
    public function stripChannelId(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_ORDERID_ALPHANUMERIC, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function importCompanyName(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_IMPORT_COMPANY_NAME, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function isCompanyRequired(?int $storeId = null): bool
    {
        return $this->getStoreValue(self::XML_PATH_IS_COMPANY_REQUIRED, $storeId) == 'req';
    }

    /**
     * @inheritDoc
     */
    public function disableStockCheckOnImport(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_ENABLE_BACKORDERS, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function acceptLvbOrder(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_LVB_ENABLED, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function disableStockMovementForLvbOrders(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_LVB_SKIP_STOCK, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function autoShipLvbOrders(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_LVB_AUTO_SHIP, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function logOrderImport(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_LOG, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getWebhookUrl(int $storeId): string
    {
        return sprintf(
            '%schannable/order/hook/store/%s/code/%s',
            $this->storeManager->getStore((int)$storeId)->getBaseUrl(),
            $storeId,
            $this->getToken()
        );
    }

    /**
     * @inheritDoc
     */
    public function getStatusUrl(int $storeId): string
    {
        return sprintf(
            '%schannable/order/status/code/%s',
            $this->storeManager->getStore((int)$storeId)->getBaseUrl(),
            $this->getToken()
        );
    }

    /**
     * @inheritDoc
     */
    public function getCarrierTitle(?int $storeId = null): string
    {
        if ($this->isSetFlag(self::XML_PATH_CARRIER_OVERWRITE_TITLE, $storeId)) {
            return '{{channable_channel_label}}';
        }

        return (string)$this->getStoreValue(self::XML_PATH_CARRIER_TITLE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getCarrierName(?int $storeId = null): string
    {
        if ($this->isSetFlag(self::XML_PATH_CARRIER_OVERWRITE_NAME, $storeId)) {
            return '{{shipment_method}}';
        }

        return (string)$this->getStoreValue(self::XML_PATH_CARRIER_NAME, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getEnableBackorders(?int $storeId = null): int
    {
        return (int)$this->getStoreValue(self::XML_PATH_ENABLE_BACKORDERS, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getDefaultManageStock(?int $storeId = null): bool
    {
        return $this->isSetFlag(CatalogInventoryConfiguration::XML_PATH_MANAGE_STOCK, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function useReturnLabel(?int $storeId = null): ?string
    {
        return $this->getStoreValue(self::XML_PATH_RETURN_LABEL, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getReturnLabelRegexp(?int $storeId = null): array
    {
        return $this->getStoreValueArray(self::XML_PATH_RETURN_LABEL_REGEXP, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function importGroupedProducts(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_ENABLE_GROUPED_PRODUCTS, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function importBundleProducts(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_ENABLE_BUNDLE_PRODUCTS, $storeId);
    }
}
