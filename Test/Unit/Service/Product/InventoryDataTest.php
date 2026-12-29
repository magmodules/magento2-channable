<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Test\Unit\Service\Product;

use Magento\Catalog\Model\Product;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magmodules\Channable\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Channable\Service\Product\BundleSourceQty;
use Magmodules\Channable\Service\Product\InventoryData;
use PHPUnit\Framework\TestCase;

/**
 * One instance exports store after store, each with its own stock. What a merchant reads per source
 * has to be the stock of that store only, and a bundle is only available when every child is sold.
 */
class InventoryDataTest extends TestCase
{
    private const BUNDLE_ID = 10;

    /** Rows per table; the stock tables and stock-bound tables are keyed by stock id */
    private array $tables = [];
    private array $bundleStores = [];
    private string $table = '';
    private int $stockId = 0;
    private InventoryData $inventoryData;

    protected function setUp(): void
    {
        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnCallback(function ($table) use ($select) {
            $this->table = is_array($table) ? (string)reset($table) : (string)$table;
            if (preg_match('/^inventory_stock_(\d+)$/', $this->table, $match)) {
                $this->stockId = (int)$match[1];
            }
            return $select;
        });
        $select->method('where')->willReturnCallback(function ($condition, $value = null) use ($select) {
            if (str_contains((string)$condition, 'stock_id')) {
                $this->stockId = (int)$value;
            }
            return $select;
        });
        foreach (['join', 'joinLeft', 'group', 'order'] as $method) {
            $select->method($method)->willReturnSelf();
        }

        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('isTableExists')->willReturn(true);
        $connection->method('fetchPairs')->willReturnCallback(fn () => $this->tables['bundles'] ?? []);
        $connection->method('fetchCol')->willReturnCallback(fn () => $this->tables['links'][$this->stockId] ?? []);
        $connection->method('fetchAll')->willReturnCallback(fn () => match (true) {
            $this->table === 'catalog_product_bundle_selection' => $this->tables['selections'] ?? [],
            $this->table === 'inventory_reservation' => $this->tables['reservations'][$this->stockId] ?? [],
            $this->table === 'inventory_source_item' => $this->tables['items'][$this->stockId] ?? [],
            default => $this->tables['index'][$this->stockId] ?? [],
        });

        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getTableName')->willReturnArgument(0);

        $config = $this->createMock(ConfigProvider::class);
        $config->method('isBundleStockCalculationEnabled')->willReturnCallback(
            fn ($storeId) => in_array($storeId, $this->bundleStores, true)
        );

        $this->inventoryData = new InventoryData($resource, $config, new BundleSourceQty());
    }

    public function testSimpleProductGetsTheSourcesOfItsOwnStockOnly(): void
    {
        $this->tables['index'] = [
            2 => [['sku' => 'A', 'quantity' => '3.0000', 'is_salable' => 1]],
            3 => [['sku' => 'A', 'quantity' => '3.0000', 'is_salable' => 1]],
        ];
        $this->tables['items'] = [
            2 => [['sku' => 'A', 'source_code' => 'nl', 'quantity' => '3.0000', 'status' => 1, 'enabled' => 1]],
            3 => [['sku' => 'A', 'source_code' => 'be', 'quantity' => '3.0000', 'status' => 1, 'enabled' => 1]],
        ];

        $this->assertSame(['nl' => '3.0000'], $this->export('A', 'simple', 1, 2)['inventory_source_items']);
        $this->assertSame(['be' => '3.0000'], $this->export('A', 'simple', 2, 3)['inventory_source_items']);
        $this->assertSame(['nl' => '3.0000'], $this->export('A', 'simple', 1, 2)['inventory_source_items']);
        $this->assertSame([], $this->export('A', 'simple', 3, 4)['inventory_source_items']);
    }

    public function testBundleCalculationOfOneStoreDoesNotReachTheNext(): void
    {
        $this->bundleStores = [1];
        $this->bundle([['A', '1.0000']]);
        $this->tables['index'] = [2 => [
            ['sku' => 'A', 'quantity' => '4.0000', 'is_salable' => 1],
            ['sku' => 'BUNDLE', 'quantity' => '0.0000', 'is_salable' => 1],
        ]];

        $this->assertSame(4.0, $this->export('BUNDLE', 'bundle', 1, 2)['qty']);
        $this->assertSame(0.0, (float)$this->export('BUNDLE', 'bundle', 2, 2)['qty']);
    }

    /**
     * @dataProvider bundleProvider
     */
    public function testBundleQtyAndSourcesAddUp(array $a, array $b, float $qty, ?array $sources): void
    {
        $this->bundleStores = [1];
        $this->bundle([['A', '1.0000'], ['B', '2.0000']]);
        $this->tables['links'] = [2 => ['nl', 'be']];
        $this->tables['index'] = [2 => [
            ['sku' => 'A', 'quantity' => (string)array_sum($a), 'is_salable' => 1],
            ['sku' => 'B', 'quantity' => (string)array_sum($b), 'is_salable' => 1],
        ]];
        foreach (['A' => $a, 'B' => $b] as $sku => $perSource) {
            foreach ($perSource as $code => $quantity) {
                $this->tables['items'][2][] =
                    ['sku' => $sku, 'source_code' => $code, 'quantity' => $quantity, 'status' => 1, 'enabled' => 1];
            }
        }

        $result = $this->export('BUNDLE', 'bundle', 1, 2);

        $this->assertSame($qty, $result['qty']);
        $this->assertSame($qty > 0 ? 1 : 0, $result['is_salable']);
        $this->assertSame($sources, $result['inventory_source_items']);
        $this->assertSame($qty, (float)array_sum($result['inventory_source_items']));
    }

    public static function bundleProvider(): array
    {
        return [
            'plain' => [
                ['nl' => '10.0000', 'be' => '5.0000'], ['nl' => '5.0000', 'be' => '30.0000'],
                15.0, ['nl' => '2.0000', 'be' => '13.0000'],
            ],
            'child with backorders at zero' => [
                ['nl' => '4.0000', 'be' => '0.0000'], ['nl' => '0.0000', 'be' => '0.0000'],
                0.0, ['nl' => '0.0000', 'be' => '0.0000'],
            ],
            'negative on the first source' => [
                ['nl' => '-5.0000', 'be' => '5.0000'], ['nl' => '20.0000', 'be' => '20.0000'],
                0.0, ['nl' => '0.0000', 'be' => '0.0000'],
            ],
            'negative on the last source' => [
                ['nl' => '5.0000', 'be' => '-3.0000'], ['nl' => '20.0000', 'be' => '20.0000'],
                2.0, ['nl' => '2.0000', 'be' => '0.0000'],
            ],
            'child below zero in total' => [
                ['nl' => '4.0000', 'be' => '2.0000'], ['nl' => '-3.0000', 'be' => '0.0000'],
                0.0, ['nl' => '0.0000', 'be' => '0.0000'],
            ],
        ];
    }

    public function testReservedBundleKeepsItsPhysicalStockPerSource(): void
    {
        $this->bundleStores = [1];
        $this->bundle([['A', '1.0000']]);
        $this->tables['links'] = [2 => ['nl']];
        $this->tables['index'] = [2 => [['sku' => 'A', 'quantity' => '4.0000', 'is_salable' => 1]]];
        $this->tables['items'] = [
            2 => [['sku' => 'A', 'source_code' => 'nl', 'quantity' => '4.0000', 'status' => 1, 'enabled' => 1]],
        ];
        $this->tables['reservations'] = [2 => [['sku' => 'A', 'quantity' => '-4.0000']]];

        $result = $this->export('BUNDLE', 'bundle', 1, 2);

        $this->assertSame(0.0, $result['qty']);
        $this->assertSame(['nl' => '4.0000'], $result['inventory_source_items']);
    }

    public function testChildSetToOutOfStockMakesTheBundleUnavailable(): void
    {
        $this->bundleStores = [1];
        $this->bundle([['A', '1.0000']]);
        $this->tables['links'] = [2 => ['nl']];
        $this->tables['index'] = [2 => [['sku' => 'A', 'quantity' => '5.0000', 'is_salable' => 0]]];
        $this->tables['items'] = [
            2 => [['sku' => 'A', 'source_code' => 'nl', 'quantity' => '5.0000', 'status' => 0, 'enabled' => 1]],
        ];

        $result = $this->export('BUNDLE', 'bundle', 1, 2);
        $this->assertSame(0.0, $result['qty']);
        $this->assertSame(0, $result['is_salable']);
        $this->assertSame(['nl' => '0.0000'], $result['inventory_source_items']);

        $withoutSources = $this->export('BUNDLE', 'bundle', 1, 2, false);
        $this->assertSame(0.0, $withoutSources['qty']);
        $this->assertSame(0, $withoutSources['is_salable']);
        $this->assertNull($withoutSources['inventory_source_items']);

        $this->tables['index'][2][0]['is_salable'] = 1;
        $this->tables['items'][2][0]['status'] = 1;
        $result = $this->export('BUNDLE', 'bundle', 1, 2);
        $this->assertSame(5.0, $result['qty']);
        $this->assertSame(1, $result['is_salable']);
        $this->assertSame(['nl' => '5.0000'], $result['inventory_source_items']);
    }

    /**
     * Below its minimum quantity, say: not sold, but the stock is physically there.
     */
    public function testUnsalableChildWithStockLeftKeepsItsPhysicalStockPerSource(): void
    {
        $this->bundleStores = [1];
        $this->bundle([['A', '1.0000'], ['B', '1.0000']]);
        $this->tables['links'] = [2 => ['nl', 'be']];
        $this->tables['index'] = [2 => [
            ['sku' => 'A', 'quantity' => '5.0000', 'is_salable' => 0],
            ['sku' => 'B', 'quantity' => '9.0000', 'is_salable' => 1],
        ]];
        $this->tables['items'] = [2 => [
            ['sku' => 'A', 'source_code' => 'nl', 'quantity' => '3.0000', 'status' => 1, 'enabled' => 1],
            ['sku' => 'A', 'source_code' => 'be', 'quantity' => '2.0000', 'status' => 1, 'enabled' => 1],
            ['sku' => 'B', 'source_code' => 'nl', 'quantity' => '9.0000', 'status' => 1, 'enabled' => 1],
        ]];

        $result = $this->export('BUNDLE', 'bundle', 1, 2);

        $this->assertSame(0.0, $result['qty']);
        $this->assertSame(0, $result['is_salable']);
        $this->assertSame(['nl' => '3.0000', 'be' => '2.0000'], $result['inventory_source_items']);
    }

    public function testFullyReservedUnsalableChildKeepsItsPhysicalStockPerSource(): void
    {
        $this->bundleStores = [1];
        $this->bundle([['A', '1.0000']]);
        $this->tables['links'] = [2 => ['nl']];
        $this->tables['index'] = [2 => [['sku' => 'A', 'quantity' => '4.0000', 'is_salable' => 0]]];
        $this->tables['items'] = [
            2 => [['sku' => 'A', 'source_code' => 'nl', 'quantity' => '4.0000', 'status' => 1, 'enabled' => 1]],
        ];
        $this->tables['reservations'] = [2 => [['sku' => 'A', 'quantity' => '-4.0000']]];

        $result = $this->export('BUNDLE', 'bundle', 1, 2);

        $this->assertSame(0.0, $result['qty']);
        $this->assertSame(0, $result['is_salable']);
        $this->assertSame(['nl' => '4.0000'], $result['inventory_source_items']);
    }

    public function testPartlyReservedChildBelowItsMinimumKeepsItsPhysicalStockPerSource(): void
    {
        $this->bundleStores = [1];
        $this->bundle([['A', '1.0000']]);
        $this->tables['links'] = [2 => ['nl']];
        $this->tables['index'] = [2 => [['sku' => 'A', 'quantity' => '5.0000', 'is_salable' => 0]]];
        $this->tables['items'] = [
            2 => [['sku' => 'A', 'source_code' => 'nl', 'quantity' => '5.0000', 'status' => 1, 'enabled' => 1]],
        ];
        $this->tables['reservations'] = [2 => [['sku' => 'A', 'quantity' => '-3.0000']]];

        $result = $this->export('BUNDLE', 'bundle', 1, 2);

        $this->assertSame(0.0, $result['qty']);
        $this->assertSame(0, $result['is_salable']);
        $this->assertSame(['nl' => '5.0000'], $result['inventory_source_items']);
    }

    /**
     * @param array $children Each child: [sku, selection qty]
     */
    private function bundle(array $children): void
    {
        $this->tables['bundles'] = ['BUNDLE' => self::BUNDLE_ID];
        foreach ($children as $i => [$sku, $selectionQty]) {
            $this->tables['selections'][] = [
                'parent_product_id' => self::BUNDLE_ID,
                'product_id' => 20 + $i,
                'selection_qty' => $selectionQty,
                'sku' => $sku,
                'type_id' => 'simple',
            ];
        }
    }

    private function export(string $sku, string $typeId, int $storeId, int $stockId, bool $sources = true): array
    {
        $config = [
            'store_id' => $storeId,
            'inventory' => ['stock_id' => $stockId, 'inventory_source_items' => (int)$sources],
        ];
        $product = $this->getMockBuilder(Product::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getTypeId', 'getSku'])
            ->getMock();
        $product->method('getTypeId')->willReturn($typeId);
        $product->method('getSku')->willReturn($sku);

        $this->inventoryData->load([$sku], $config);
        $this->inventoryData->addDataToProduct($product, $config);

        // Product::setQty() leaves a quantity of zero unset.
        return $product->getData() + ['qty' => 0.0, 'inventory_source_items' => null];
    }
}
