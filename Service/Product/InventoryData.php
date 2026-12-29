<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Service\Product;

use Magento\Catalog\Model\Product;
use Magento\Framework\App\ResourceConnection;
use Magmodules\Channable\Api\Config\RepositoryInterface as ConfigProvider;

class InventoryData
{
    private array $inventory = [];
    private array $inventorySourceItems = [];
    private array $reservation = [];
    private array $bundleParentSimpleRelation = [];
    private array $legacyInventory = [];
    private array $sourceCodes = [];

    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly ConfigProvider $configProvider,
        private readonly BundleSourceQty $bundleSourceQty
    ) {
    }

    /**
     * Get Inventory Data by SKU and StockID
     *
     * @param array $skus
     * @param int $stockId
     * @return void
     */
    private function getInventoryData(array $skus, int $stockId): void
    {
        $connection = $this->resourceConnection->getConnection();
        $tableName = $this->resourceConnection->getTableName('inventory_stock_' . $stockId);

        if (!$connection->isTableExists($tableName)) {
            return;
        }

        $select = $connection->select()
            ->from($tableName)
            ->where('sku IN (?)', $skus);

        $inventoryData = $connection->fetchAll($select);
        foreach ($inventoryData as $data) {
            $this->inventory[$stockId][$data['sku']] = $data;
        }
    }

    /**
     * Get Legacy Inventory Data by SKU
     *
     * @param array $skus
     * @return void
     */
    private function getLegacyInventoryData(array $skus): void
    {
        $connection = $this->resourceConnection->getConnection();
        $tableName = $this->resourceConnection->getTableName('cataloginventory_stock_item');

        if (!$connection->isTableExists($tableName)) {
            return;
        }

        $productTable = $this->resourceConnection->getTableName('catalog_product_entity');
        $select = $connection->select()
            ->from(['stock' => $tableName])
            ->join(['cpe' => $productTable], 'stock.product_id = cpe.entity_id', ['sku'])
            ->where('cpe.sku IN (?)', $skus);

        $inventoryData = $connection->fetchAll($select);
        foreach ($inventoryData as $data) {
            $this->legacyInventory[$data['sku']] = $data;
        }
    }

    /**
     * Quantity per source for the given SKUs, limited to the sources linked to the stock.
     *
     * A source item that is set to out of stock, or that sits on a disabled source, is exported
     * with quantity 0: Magento does not sell from it either. The source codes of the stock are kept
     * in priority order for the bundle calculation.
     *
     * @param array $skus
     * @param int $stockId
     * @return void
     */
    private function getInventorySourceItems(array $skus, int $stockId): void
    {
        $connection = $this->resourceConnection->getConnection();
        $itemTable = $this->resourceConnection->getTableName('inventory_source_item');
        $linkTable = $this->resourceConnection->getTableName('inventory_source_stock_link');
        $sourceTable = $this->resourceConnection->getTableName('inventory_source');

        if (!$connection->isTableExists($itemTable)
            || !$connection->isTableExists($linkTable)
            || !$connection->isTableExists($sourceTable)
        ) {
            return;
        }

        $this->sourceCodes[$stockId] = $connection->fetchCol(
            $connection->select()
                ->from($linkTable, ['source_code'])
                ->where('stock_id = ?', $stockId)
                ->order(['priority ASC', 'link_id ASC'])
        );

        $select = $connection->select()
            ->from(['item' => $itemTable], ['sku', 'source_code', 'quantity', 'status'])
            ->join(['link' => $linkTable], 'link.source_code = item.source_code', [])
            ->join(['source' => $sourceTable], 'source.source_code = item.source_code', ['enabled'])
            ->where('link.stock_id = ?', $stockId)
            ->where('item.sku IN (?)', $skus);

        foreach ($connection->fetchAll($select) as $data) {
            $available = (int)$data['status'] === 1 && (int)$data['enabled'] === 1;
            $this->inventorySourceItems[$stockId][$data['sku']][$data['source_code']] = $available
                ? $data['quantity']
                : $this->formatQty(0.0);
        }
    }

    /**
     * Returns number of reservations by SKU & StockId
     *
     * @param array $skus
     * @param int $stockId
     *
     * @return void
     */
    private function getReservations(array $skus, int $stockId): void
    {
        $connection = $this->resourceConnection->getConnection();
        $tableName = $this->resourceConnection->getTableName('inventory_reservation');

        if (!$connection->isTableExists($tableName)) {
            return;
        }

        $select = $connection->select()
            ->from($tableName, ['sku', 'quantity' => 'SUM(quantity)'])
            ->where('sku IN (?)', $skus)
            ->where('stock_id' . ' = ?', $stockId)
            ->group('sku');

        $reservations = $connection->fetchAll($select);
        foreach ($reservations as $reservation) {
            $this->reservation[$stockId][$reservation['sku']] = max(0, $reservation['quantity'] * -1);
        }
    }

    /**
     * Get all linked simple products from a list of bundle product SKUs.
     *
     * @param array $skus Array of product SKUs
     */
    public function getLinkedSimpleProductsFromBundle(array $skus): void
    {
        $connection = $this->resourceConnection->getConnection();

        // Retrieve product IDs for the given SKUs
        $productTable = $this->resourceConnection->getTableName('catalog_product_entity');
        $bundleProductIds = $connection->fetchPairs(
            $connection->select()
                ->from($productTable, ['sku', 'entity_id'])
                ->where('sku IN (?)', $skus)
                ->where('type_id = ?', 'bundle')
        );

        if (empty($bundleProductIds)) {
            return;
        }

        // Retrieve linked simple products for the bundle products
        $selectionTable = $this->resourceConnection->getTableName('catalog_product_bundle_selection');
        $linkedProducts = $connection->fetchAll(
            $connection->select()
                ->from(['s' => $selectionTable], ['parent_product_id', 'product_id', 'selection_qty'])
                ->join(
                    ['p' => $productTable],
                    's.product_id = p.entity_id',
                    ['sku', 'type_id']
                )
                ->where('s.parent_product_id IN (?)', $bundleProductIds)
        );

        foreach ($linkedProducts as $linkedProduct) {
            $bundleSku = array_search($linkedProduct['parent_product_id'], $bundleProductIds, true);
            $this->bundleParentSimpleRelation[$bundleSku][] = [
                'sku' => $linkedProduct['sku'],
                'product_id' => $linkedProduct['product_id'],
                'quantity' => $linkedProduct['selection_qty'],
            ];
        }
    }

    /**
     * Loads all stock information into memory.
     *
     * Every load starts empty: the same instance serves one store after the other, and data kept from
     * a store on another stock, or with the bundle calculation on, would end up in the next one.
     *
     * @param array $skus
     * @param array $config
     * @return void
     */
    public function load(array $skus, array $config): void
    {
        $this->inventory = $this->inventorySourceItems = $this->reservation = [];
        $this->bundleParentSimpleRelation = $this->legacyInventory = $this->sourceCodes = [];

        if ($this->configProvider->isBundleStockCalculationEnabled((int)$config['store_id'])) {
            $this->getLinkedSimpleProductsFromBundle($skus);
            $linkedSimples = [];
            foreach ($this->bundleParentSimpleRelation as $items) {
                foreach ($items as $item) {
                    $linkedSimples[] = $item['sku'];
                }
            }
            $skus = array_unique(array_merge($skus, $linkedSimples));
        }

        if (isset($config['inventory']['stock_id'])) {
            $this->getInventoryData($skus, (int)$config['inventory']['stock_id']);
            $this->getReservations($skus, (int)$config['inventory']['stock_id']);
            if (!empty($config['inventory']['inventory_source_items'])) {
                $this->getInventorySourceItems($skus, (int)$config['inventory']['stock_id']);
            }
        } else {
            $this->getLegacyInventoryData($skus);
        }
    }

    /**
     * Add stock data to a product object.
     *
     * @param Product $product The product object to which stock data will be added.
     * @param array $config Configuration data, including inventory information.
     * @return Product The product object with added stock data.
     */
    public function addDataToProduct(Product $product, array $config): Product
    {
        if (!$this->isSupportedProductType($product)) {
            return $product;
        }

        $stockData = $this->getStockData($product, $config);

        return $product
            ->setQty($stockData['qty'] ?? 0)
            ->setIsSalable($stockData['is_salable'] ?? 0)
            ->setIsInStock($stockData['is_salable'] ?? 0)
            ->setInventorySourceItems($stockData['source_item'] ?? null);
    }

    /**
     * Determine if the product type is supported for stock data processing.
     *
     * @param Product $product The product object.
     * @return bool True if the product type is supported, false otherwise.
     */
    private function isSupportedProductType(Product $product): bool
    {
        return in_array($product->getTypeId(), ['simple', 'bundle'], true);
    }

    /**
     * Retrieve stock data for a product, including bundle-specific logic.
     *
     * @param Product $product The product object.
     * @param array $config Configuration data, including inventory information.
     * @return array Stock data for the product.
     */
    private function getStockData(Product $product, array $config): array
    {
        if ($product->getTypeId() == 'bundle' && isset($this->bundleParentSimpleRelation[$product->getSku()])) {
            return $this->getBundleStockData($product, $config);
        }

        return $this->getStockDataBySku($product->getSku(), $config);
    }

    /**
     * Retrieve stock data for a bundle product based on its associated simple products.
     *
     * A child that Magento does not sell completes no bundle, whatever quantity it still has. Why it
     * is not sold cannot be told from the index (set to out of stock, reserved, below its minimum
     * quantity), so the quantities per source are left as they are: physical stock, as for a simple.
     * A child set to out of stock is zero there already, through the status of its source items.
     *
     * @param Product $product The bundle product object.
     * @param array $config Configuration data, including inventory information.
     * @return array Stock data for the bundle product.
     */
    private function getBundleStockData(Product $product, array $config): array
    {
        $simples = $this->bundleParentSimpleRelation[$product->getSku()] ?? [];
        $minStockData = ['qty' => null, 'is_salable' => 0, 'source_item' => null];

        foreach ($simples as $simple) {
            $simpleStockData = $this->getStockDataBySku($simple['sku'], $config);
            $salable = !empty($simpleStockData['is_salable']);
            $realStock = $salable
                ? $this->bundleSourceQty->getCompleteBundles($simpleStockData['qty'], $simple['quantity'])
                : 0.0;

            if ($minStockData['qty'] === null || $realStock < $minStockData['qty']) {
                $minStockData['qty'] = $realStock;
            }
        }

        $minStockData['qty'] = (float)($minStockData['qty'] ?? 0);
        $minStockData['is_salable'] = $minStockData['qty'] > 0 ? 1 : 0;
        $minStockData['source_item'] = $this->getBundleSourceItems($simples, $config);

        return $minStockData;
    }

    /**
     * Bundles per source, in the same form as the source items of a simple product.
     *
     * @param array $simples
     * @param array $config
     * @return array|null Null when source items are not exported or none of the children has one
     */
    private function getBundleSourceItems(array $simples, array $config): ?array
    {
        $stockId = (int)($config['inventory']['stock_id'] ?? 0);
        if (empty($config['inventory']['inventory_source_items']) || empty($this->sourceCodes[$stockId])) {
            return null;
        }

        $perSource = $this->bundleSourceQty->execute(
            $simples,
            $this->inventorySourceItems[$stockId] ?? [],
            $this->sourceCodes[$stockId]
        );

        return $perSource ? array_map([$this, 'formatQty'], $perSource) : null;
    }

    /**
     * Same notation as inventory_source_item.quantity, so simples and bundles read alike in the feed.
     *
     * @param float $qty
     * @return string
     */
    private function formatQty(float $qty): string
    {
        return number_format($qty, 4, '.', '');
    }

    /**
     * Retrieve stock data for a product SKU.
     *
     * @param string $sku The SKU of the product.
     * @param array $config Configuration data, including inventory information.
     * @return array Stock data for the product.
     */
    private function getStockDataBySku(string $sku, array $config): array
    {
        $stockId = $config['inventory']['stock_id'] ?? null;

        // Legacy Inventory
        if (!$stockId) {
            $inventoryData = $this->legacyInventory[$sku] ?? [];
            return [
                'qty' => $inventoryData['qty'] ?? 0,
                'is_salable' => $inventoryData['is_in_stock'] ?? 0
            ];
        }

        $inventoryData = $this->inventory[$stockId][$sku] ?? [];
        $reservations = $this->reservation[$stockId][$sku] ?? 0;
        $sourceItems = $this->inventorySourceItems[$stockId][$sku] ?? [];

        return [
            'qty' => isset($inventoryData['quantity']) ? $inventoryData['quantity'] - $reservations : 0,
            'is_salable' => $inventoryData['is_salable'] ?? 0,
            'source_item' => $sourceItems,
        ];
    }
}
