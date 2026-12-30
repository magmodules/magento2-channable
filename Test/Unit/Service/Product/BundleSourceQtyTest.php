<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Test\Unit\Service\Product;

use Magmodules\Channable\Service\Product\BundleSourceQty;
use PHPUnit\Framework\TestCase;

/**
 * Merchants drive the delivery time in Channable from the quantity per source. A bundle counted under
 * a faster source than the slowest part it needs is promised too early; one counted twice is oversold.
 */
class BundleSourceQtyTest extends TestCase
{
    private const SOURCES = ['local', 'fallback'];

    private BundleSourceQty $bundleSourceQty;

    protected function setUp(): void
    {
        $this->bundleSourceQty = new BundleSourceQty();
    }

    public function testBundlesThatNeedTheFallbackSourceCountUnderIt(): void
    {
        $children = [
            ['sku' => 'A', 'quantity' => 1],
            ['sku' => 'B', 'quantity' => 2],
        ];
        $sourceItems = [
            'A' => ['local' => '10.0000', 'fallback' => '5.0000'],
            'B' => ['local' => '5.0000', 'fallback' => '30.0000'],
        ];

        // local alone: min(10, floor(5 / 2)) = 2; local + fallback: min(15, floor(35 / 2)) = 15
        $this->assertSame(
            ['local' => 2.0, 'fallback' => 13.0],
            $this->bundleSourceQty->execute($children, $sourceItems, self::SOURCES)
        );
    }

    public function testSingleChildWithSelectionQtyOneGivesTheRawQuantities(): void
    {
        $children = [['sku' => 'A', 'quantity' => 1]];
        $sourceItems = ['A' => ['local' => '7.0000', 'fallback' => '4.0000']];

        $this->assertSame(
            ['local' => 7.0, 'fallback' => 4.0],
            $this->bundleSourceQty->execute($children, $sourceItems, self::SOURCES)
        );
    }

    public function testPriorityOrderDecidesWhereABundleCounts(): void
    {
        $children = [
            ['sku' => 'A', 'quantity' => 1],
            ['sku' => 'B', 'quantity' => 2],
        ];
        $sourceItems = [
            'A' => ['local' => '10.0000', 'fallback' => '5.0000'],
            'B' => ['local' => '5.0000', 'fallback' => '30.0000'],
        ];

        // fallback first: min(5, floor(30 / 2)) = 5; both: 15
        $this->assertSame(
            ['fallback' => 5.0, 'local' => 10.0],
            $this->bundleSourceQty->execute($children, $sourceItems, ['fallback', 'local'])
        );
    }

    public function testSourceWithoutAnyChildIsLeftOut(): void
    {
        $children = [['sku' => 'A', 'quantity' => 1]];
        $sourceItems = ['A' => ['fallback' => '3.0000']];

        $this->assertSame(
            ['fallback' => 3.0],
            $this->bundleSourceQty->execute($children, $sourceItems, ['local', 'fallback', 'other'])
        );
    }

    public function testChildMissingFromTheFirstSourceHoldsTheBundleBack(): void
    {
        $children = [
            ['sku' => 'A', 'quantity' => 1],
            ['sku' => 'B', 'quantity' => 1],
        ];
        $sourceItems = [
            'A' => ['local' => '8.0000'],
            'B' => ['fallback' => '6.0000'],
        ];

        $this->assertSame(
            ['local' => 0.0, 'fallback' => 6.0],
            $this->bundleSourceQty->execute($children, $sourceItems, self::SOURCES)
        );
    }

    public function testChildWithBackordersOrUnmanagedStockCountsWithItsRealQuantity(): void
    {
        $children = [
            ['sku' => 'A', 'quantity' => 1],
            ['sku' => 'BACKORDER', 'quantity' => 1],
        ];
        $sourceItems = [
            'A' => ['local' => '4.0000', 'fallback' => '2.0000'],
            'BACKORDER' => ['local' => '0.0000'],
        ];

        $this->assertSame(
            ['local' => 0.0, 'fallback' => 0.0],
            $this->bundleSourceQty->execute($children, $sourceItems, self::SOURCES)
        );
    }

    public function testNothingToSplitWithoutSources(): void
    {
        $children = [['sku' => 'A', 'quantity' => 1]];

        $this->assertSame([], $this->bundleSourceQty->execute($children, ['A' => ['local' => '4.0000']], []));
    }

    /**
     * The stock index adds the sources of a child up, so a negative source eats into the others.
     * The slowest source gives way first, the fastest stock is kept.
     *
     * @dataProvider negativeQuantityProvider
     */
    public function testNegativeQuantityIsSettledAgainstTheOtherSources(array $item, array $expected): void
    {
        $children = [['sku' => 'A', 'quantity' => 1]];

        $this->assertSame($expected, $this->bundleSourceQty->execute($children, ['A' => $item], self::SOURCES));
    }

    public static function negativeQuantityProvider(): array
    {
        return [
            'negative first' => [['local' => '-3.0000', 'fallback' => '5.0000'], ['local' => 0.0, 'fallback' => 2.0]],
            'negative last' => [['local' => '5.0000', 'fallback' => '-3.0000'], ['local' => 2.0, 'fallback' => 0.0]],
            'nothing left' => [['local' => '-5.0000', 'fallback' => '5.0000'], ['local' => 0.0, 'fallback' => 0.0]],
            'more short than there is' => [['local' => '2.0000', 'fallback' => '-9.0000'], ['local' => 0.0, 'fallback' => 0.0]],
        ];
    }

    public function testNegativeQuantityWithAnotherChildThatLimitsFirst(): void
    {
        $children = [
            ['sku' => 'A', 'quantity' => 1],
            ['sku' => 'B', 'quantity' => 1],
        ];
        $sourceItems = [
            'A' => ['local' => '5.0000', 'fallback' => '-3.0000'],
            'B' => ['local' => '1.0000', 'fallback' => '10.0000'],
        ];

        // A has 2 left, all local. local: min(2, 1) = 1; both: min(2, 11) = 2
        $this->assertSame(
            ['local' => 1.0, 'fallback' => 1.0],
            $this->bundleSourceQty->execute($children, $sourceItems, self::SOURCES)
        );
    }

    public function testDecimalQuantitiesDoNotLoseABundleToRounding(): void
    {
        $this->assertSame(
            ['local' => 0.0, 'fallback' => 1.0],
            $this->bundleSourceQty->execute(
                [['sku' => 'A', 'quantity' => '0.8000']],
                ['A' => ['local' => '0.1000', 'fallback' => '0.7000']],
                self::SOURCES
            )
        );
        $this->assertSame(
            ['local' => 1.0, 'fallback' => 2.0],
            $this->bundleSourceQty->execute(
                [['sku' => 'A', 'quantity' => '0.1000']],
                ['A' => ['local' => '0.1000', 'fallback' => '0.2000']],
                self::SOURCES
            )
        );
    }

    public function testCompleteBundlesOfOneChild(): void
    {
        $this->assertSame(3.0, $this->bundleSourceQty->getCompleteBundles(7, '2.0000'));
        $this->assertSame(3.0, $this->bundleSourceQty->getCompleteBundles(0.3, '0.1000'));
        $this->assertSame(0.0, $this->bundleSourceQty->getCompleteBundles(-3, 1));
        $this->assertSame(4.0, $this->bundleSourceQty->getCompleteBundles('4.0000', null));
        $this->assertSame(0.0, $this->bundleSourceQty->getCompleteBundles(0.5, '0.0000'));
    }

    public function testMissingSelectionQtyCountsAsOne(): void
    {
        $children = [['sku' => 'A', 'quantity' => '0.0000']];
        $sourceItems = ['A' => ['local' => '3.0000']];

        $this->assertSame(['local' => 3.0], $this->bundleSourceQty->execute($children, $sourceItems, self::SOURCES));
    }

    public function testDecimalSelectionQtyRoundsDown(): void
    {
        $children = [['sku' => 'A', 'quantity' => '1.5000']];
        $sourceItems = ['A' => ['local' => '4.0000', 'fallback' => '0.5000']];

        // local: floor(4 / 1.5) = 2; both: floor(4.5 / 1.5) = 3
        $this->assertSame(
            ['local' => 2.0, 'fallback' => 1.0],
            $this->bundleSourceQty->execute($children, $sourceItems, self::SOURCES)
        );
    }
}
