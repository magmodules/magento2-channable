<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Service\Product;

/**
 * Splits the number of bundles that can be assembled over the sources of a stock.
 *
 * Sources are walked in priority order. After each source, the stock of every child is summed over
 * that source and all sources before it, divided by its selection qty and rounded down; the lowest
 * result is the number of bundles those sources can complete together. A source gets the bundles
 * that only become possible once it is included, so a bundle that needs one unit from a slower
 * source counts under that source. For a single child with selection qty 1 and whole, non-negative
 * quantities this returns the raw quantity per source, which is what simple products export.
 *
 * Every child counts with the quantity it has on a source, also when its stock is not managed or
 * backorders are allowed: the same rule as the bundle's total qty. A negative quantity on one source
 * is settled against the other sources of the child, lowest priority first, as the stock index does
 * by adding them up.
 *
 * Quantities are counted in units of 0.0001, the precision Magento stores them in, so a sum of
 * decimal quantities does not lose a bundle to float rounding.
 */
class BundleSourceQty
{
    private const SCALE = 10000;

    /**
     * @param array $children Each child: ['sku' => string, 'quantity' => selection qty]
     * @param array $sourceItems Quantity per SKU and source code: [sku => [source_code => qty]]
     * @param string[] $sourceCodes Source codes of the stock, highest priority first
     * @return array<string, float> Bundles per source code, only for sources that hold one of the children
     */
    public function execute(array $children, array $sourceItems, array $sourceCodes): array
    {
        $children = array_values($children);
        if (!$children || !$sourceCodes) {
            return [];
        }

        $available = [];
        foreach ($children as $i => $child) {
            $available[$i] = $this->getAvailableUnits($sourceItems[$child['sku']] ?? [], $sourceCodes);
        }

        $result = [];
        $cumulative = [];
        $previous = 0;
        foreach ($sourceCodes as $sourceCode) {
            $bundleQty = null;
            $held = false;
            foreach ($children as $i => $child) {
                $held = $held || isset($available[$i][$sourceCode]);
                $cumulative[$i] = ($cumulative[$i] ?? 0) + ($available[$i][$sourceCode] ?? 0);
                $childQty = intdiv($cumulative[$i], $this->getSelectionUnits($child['quantity'] ?? 0));
                $bundleQty = $bundleQty === null ? $childQty : min($bundleQty, $childQty);
            }
            if ($held) {
                $result[(string)$sourceCode] = (float)($bundleQty - $previous);
            }
            $previous = $bundleQty;
        }

        return $result;
    }

    /**
     * Number of bundles a quantity of one child completes; the rule the total qty of a bundle uses.
     *
     * @param float|int|string|null $qty Quantity of the child
     * @param float|int|string|null $selectionQty Quantity of the child in one bundle; 1 when not set
     * @return float Whole number, never below zero
     */
    public function getCompleteBundles($qty, $selectionQty): float
    {
        return (float)intdiv(max(0, $this->toUnits($qty)), $this->getSelectionUnits($selectionQty));
    }

    /**
     * Units a child can deliver per source of the stock, after settling negative quantities.
     *
     * @param array $items Quantity of the child per source code
     * @param string[] $sourceCodes Source codes of the stock, highest priority first
     * @return array<string, int> Only the sources that hold the child
     */
    private function getAvailableUnits(array $items, array $sourceCodes): array
    {
        $units = [];
        foreach ($sourceCodes as $sourceCode) {
            if (isset($items[$sourceCode])) {
                $units[$sourceCode] = $this->toUnits($items[$sourceCode]);
            }
        }

        $shortage = -array_sum(array_filter($units, static fn (int $qty): bool => $qty < 0));
        foreach (array_reverse(array_keys($units)) as $sourceCode) {
            $taken = min($shortage, max(0, $units[$sourceCode]));
            $units[$sourceCode] = max(0, $units[$sourceCode]) - $taken;
            $shortage -= $taken;
        }

        return $units;
    }

    /**
     * @param float|int|string|null $selectionQty
     * @return int
     */
    private function getSelectionUnits($selectionQty): int
    {
        $units = $this->toUnits($selectionQty);

        return $units > 0 ? $units : self::SCALE;
    }

    /**
     * @param float|int|string|null $qty
     * @return int
     */
    private function toUnits($qty): int
    {
        return (int)round((float)$qty * self::SCALE);
    }
}
