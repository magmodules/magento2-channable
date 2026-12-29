<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Test\Unit\Plugin\EncryptionKey;

use Magento\EncryptionKey\Model\ResourceModel\Key\Change;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magmodules\Channable\Plugin\EncryptionKey\ReEncryptToken;
use Magmodules\Channable\Service\Token\Cipher;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Magento only re-encrypts configuration that has an encrypted field in system.xml. The token has
 * none, so after a key change it would still be on the old key, and break once that key is removed.
 */
class ReEncryptTokenTest extends TestCase
{
    private AdapterInterface&MockObject $connection;
    private Cipher&MockObject $cipher;
    private ReEncryptToken $plugin;
    private array $log = [];

    protected function setUp(): void
    {
        if (!class_exists(Change::class)) {
            $this->markTestSkipped('Magento_EncryptionKey is not installed.');
        }

        $this->connection = $this->createMock(AdapterInterface::class);
        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();
        $this->connection->method('select')->willReturn($select);

        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($this->connection);
        $resource->method('getTableName')->willReturn('core_config_data');

        $this->cipher = $this->createMock(Cipher::class);
        $this->cipher->method('decrypt')->willReturnCallback(function (string $value): string {
            $this->log[] = 'decrypt';
            return $value === 'old:broken' ? '' : substr($value, 4);
        });
        $this->cipher->method('addKey')->willReturnCallback(function (string $key): void {
            $this->log[] = 'addKey:' . $key;
        });
        $this->cipher->method('encrypt')->willReturnCallback(function (string $value): string {
            $this->log[] = 'encrypt';
            return 'new:' . $value;
        });

        $this->plugin = new ReEncryptToken($resource, $this->cipher);
    }

    public function testTokenIsReadWithTheOldKeyAndWrittenWithTheNewOne(): void
    {
        $this->connection->method('fetchPairs')->willReturn([5 => 'old:thetoken']);
        $written = [];
        $this->connection->method('update')->willReturnCallback(
            function (string $table, array $data, array $where) use (&$written): int {
                $written[$where['config_id = ?']] = $data['value'];
                return 1;
            }
        );

        $result = $this->plugin->aroundChangeEncryptionKey(
            $this->createMock(Change::class),
            function ($key) {
                $this->log[] = 'change:' . $key;
                return 'new-key';
            },
            'abc'
        );

        $this->assertSame('new-key', $result);
        $this->assertSame(['decrypt', 'change:abc', 'addKey:new-key', 'encrypt'], $this->log);
        $this->assertSame([5 => 'new:thetoken'], $written);
    }

    public function testTokenThatCannotBeReadIsNotOverwritten(): void
    {
        $this->connection->method('fetchPairs')->willReturn([5 => 'old:broken']);
        $this->connection->expects($this->never())->method('update');

        $this->plugin->aroundChangeEncryptionKey($this->createMock(Change::class), static fn () => null);
    }

    public function testFailedKeyChangeLeavesTheTokenAlone(): void
    {
        $this->connection->method('fetchPairs')->willReturn([5 => 'old:thetoken']);
        $this->connection->expects($this->never())->method('update');

        $this->expectException(\RuntimeException::class);
        $this->plugin->aroundChangeEncryptionKey(
            $this->createMock(Change::class),
            static function () {
                throw new \RuntimeException('env.php not writable');
            }
        );
    }
}
