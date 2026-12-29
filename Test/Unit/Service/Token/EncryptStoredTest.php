<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Test\Unit\Service\Token;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magmodules\Channable\Service\Token\Cipher;
use Magmodules\Channable\Service\Token\EncryptStored;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Runs on every setup:upgrade of every shop. Changing the value of the token would disconnect the
 * shop from Channable, encrypting it twice would make it unreadable.
 */
class EncryptStoredTest extends TestCase
{
    private AdapterInterface&MockObject $connection;
    private Cipher&MockObject $cipher;
    private EncryptStored $service;

    protected function setUp(): void
    {
        $this->connection = $this->createMock(AdapterInterface::class);
        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();
        $this->connection->method('select')->willReturn($select);

        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($this->connection);
        $resource->method('getTableName')->willReturn('core_config_data');

        $this->cipher = $this->createMock(Cipher::class);
        $this->cipher->method('isEncrypted')->willReturnCallback(
            static fn (?string $value): bool => str_starts_with((string)$value, '0:3:')
        );
        $this->cipher->method('encrypt')->willReturnCallback(static fn (string $value): string => '0:3:' . $value);

        $this->service = new EncryptStored($resource, $this->cipher);
    }

    public function testPlainTokensAreEncryptedInEveryScope(): void
    {
        $this->connection->method('fetchPairs')->willReturn([11 => 'plaintoken', 12 => 'storetoken']);
        $this->cipher->method('decrypt')->willReturnCallback(static fn (string $value): string => substr($value, 4));

        $updates = [];
        $this->connection->method('update')->willReturnCallback(
            function (string $table, array $data, array $where) use (&$updates): int {
                $updates[] = [$data['value'], $where['config_id = ?']];
                return 1;
            }
        );

        $this->assertSame(2, $this->service->execute());
        $this->assertSame([['0:3:plaintoken', 11], ['0:3:storetoken', 12]], $updates);
    }

    public function testEncryptedAndEmptyValuesAreLeftAlone(): void
    {
        $this->connection->method('fetchPairs')->willReturn([11 => '0:3:plaintoken', 12 => '', 13 => null]);
        $this->connection->expects($this->never())->method('update');

        $this->assertSame(0, $this->service->execute());
    }

    public function testValueIsKeptWhenItDoesNotDecryptBackToTheSameToken(): void
    {
        $this->connection->method('fetchPairs')->willReturn([11 => 'plaintoken']);
        $this->cipher->method('decrypt')->willReturn('');
        $this->connection->expects($this->never())->method('update');

        $this->assertSame(0, $this->service->execute());
    }
}
