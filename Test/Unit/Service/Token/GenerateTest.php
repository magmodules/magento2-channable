<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Test\Unit\Service\Token;

use Magento\Framework\App\Cache\TypeListInterface;
use Magmodules\Channable\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Channable\Service\Token\Generate;
use PHPUnit\Framework\TestCase;

/**
 * A new token keeps the format merchants already have in Channable (64 lowercase letters and digits),
 * and an existing token is only replaced on request: replacing it disconnects the shop. A replaced
 * token has to stop working at once, not at the next cache flush.
 */
class GenerateTest extends TestCase
{
    public function testNewTokenHasTheKnownFormatAndDiffersEachTime(): void
    {
        $tokens = [];
        $config = $this->createMock(ConfigProvider::class);
        $config->method('setToken')->willReturnCallback(function (?string $token) use (&$tokens) {
            $tokens[] = $token;
            return [];
        });

        $cache = $this->createMock(TypeListInterface::class);
        $cache->expects($this->exactly(2))->method('cleanType')->with('config');

        $generate = new Generate($config, $cache);
        $generate->execute(true);
        $generate->execute(true);

        $this->assertCount(2, $tokens);
        $this->assertMatchesRegularExpression('/^[a-z0-9]{64}$/', $tokens[0]);
        $this->assertNotSame($tokens[0], $tokens[1]);
    }

    public function testExistingTokenIsKeptWithoutForce(): void
    {
        $config = $this->createMock(ConfigProvider::class);
        $config->method('getToken')->willReturn('existing');
        $config->expects($this->never())->method('setToken');

        $cache = $this->createMock(TypeListInterface::class);
        $cache->expects($this->never())->method('cleanType');

        (new Generate($config, $cache))->execute();
    }
}
