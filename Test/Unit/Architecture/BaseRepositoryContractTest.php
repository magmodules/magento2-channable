<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Test\Unit\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * BaseRepository::getStore() answers null when no store can be resolved, and never reaches for
 * another store instead.
 *
 * A shop without stores is a real state: `setup:install` with the module enabled runs before the
 * default store view exists. Falling back to getDefaultStoreView() or reset(getStores()) asks the
 * store manager a question it cannot answer there, and the failed lookup caches an empty website
 * set for the rest of the request - after which Magento_InventorySales fails its own data patch
 * and the install stops. Adobe rejected sitemap 1.5.0 on exactly that.
 *
 * The rule is written down in MAGMODULES_MODULE.md, and until this test it was only written down:
 * omnibus-directive still carried the fallback months later because nothing read that line.
 */
class BaseRepositoryContractTest extends TestCase
{
    private const FILE = 'Model/Config/System/BaseRepository.php';

    public function testGetStoreIsNullableAndDoesNotFallBackToAnotherStore(): void
    {
        $source = $this->source();

        self::assertMatchesRegularExpression(
            '/public function getStore\(\s*\??int \$storeId = null\s*\): \?StoreInterface/',
            $source,
            self::FILE . ': getStore() has to return ?StoreInterface, so a caller is forced to handle "no store"'
        );

        // The method itself, not the whole file: a reader that walks every store on purpose, such
        // as a flag that is checked for any store, has every right to call getStores().
        preg_match('/function getStore\(.*?\n    \}/s', $source, $method);
        self::assertNotEmpty($method, self::FILE . ': getStore() not found');

        foreach (['getDefaultStoreView', 'getStores'] as $fallback) {
            self::assertStringNotContainsString(
                $fallback,
                $method[0],
                self::FILE . ': getStore() must not fall back to ' . $fallback . '(); a shop without '
                . 'stores poisons the website cache for the rest of the request'
            );
        }
    }

    public function testTheInterfaceDeclaresGetStoreNullableToo(): void
    {
        $file = dirname(__DIR__, 3) . '/Api/Config/RepositoryInterface.php';

        if (!is_file($file)) {
            self::markTestSkipped('The module ships no Api/Config/RepositoryInterface.php.');
        }

        // The implementation can be as careful as it likes; a caller reads the interface, and a
        // non-nullable return there is a promise the implementation no longer keeps.
        self::assertMatchesRegularExpression(
            '/public function getStore\(\s*\??int \$storeId = null\s*\): \?StoreInterface;/',
            (string)file_get_contents($file),
            'Api/Config/RepositoryInterface: getStore() has to be declared ?StoreInterface'
        );
    }

    public function testConfigIsReadFromTheDefaultScopeWhenThereIsNoStore(): void
    {
        self::assertStringContainsString(
            'SCOPE_TYPE_DEFAULT',
            $this->source(),
            self::FILE . ': with no store to scope to, the value comes from the default scope '
            . 'instead of from a store that had to be invented'
        );
    }

    private function source(): string
    {
        $file = dirname(__DIR__, 3) . '/' . self::FILE;

        if (!is_file($file)) {
            self::markTestSkipped('The module ships no ' . self::FILE . '.');
        }

        return (string)file_get_contents($file);
    }
}
