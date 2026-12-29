<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Test\Unit\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The token is stored encrypted, so a class that reads the config path itself gets the ciphertext,
 * and an endpoint that compares with == accepts what PHP's loose comparison accepts. Both rules hold
 * for every place that checks or reads the token, including ones added later.
 */
class TokenHandlingContractTest extends TestCase
{
    public static function endpointProvider(): array
    {
        return [
            ['Controller/Feed/Json.php'],
            ['Controller/Feed/Preview.php'],
            ['Controller/Order/Memo.php'],
            ['Controller/Order/Shipments.php'],
            ['Controller/Order/Status.php'],
            ['Controller/Returns/Status.php'],
            ['Service/Order/Validator/Data.php'],
            ['Service/Returns/ValidateRequestData.php'],
            ['Helper/Item.php'],
        ];
    }

    #[DataProvider('endpointProvider')]
    public function testTokenIsComparedInConstantTime(string $file): void
    {
        $source = (string)file_get_contents($this->root() . '/' . $file);

        $this->assertStringContainsString('hash_equals(', $source, $file . ' has to compare the token with hash_equals()');
        $this->assertDoesNotMatchRegularExpression(
            '/\$(code|token)\s*(!=|==)[^=]|[^=!](!=|==)\s*\$(code|token)\b/',
            $source,
            $file . ' compares the token with == or !='
        );
    }

    public function testOnlyTheConfigRepositoryReadsTheStoredToken(): void
    {
        $readers = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->root()));
        foreach ($iterator as $file) {
            $path = $file->getPathname();
            if ($file->getExtension() !== 'php' || preg_match('#/(Test|vendor|\.github)/#', $path)) {
                continue;
            }
            $source = (string)file_get_contents($path);
            if (preg_match('/getStoreValue\(\s*self::(XML_PATH_TOKEN|XPATH_TOKEN)/', $source)) {
                $readers[] = substr($path, strlen($this->root()) + 1);
            }
        }

        $this->assertSame(['Model/Config/System/BaseRepository.php'], $readers);
    }

    private function root(): string
    {
        return dirname(__DIR__, 3);
    }
}
