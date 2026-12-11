<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Test\Unit\Service\Order\Process;

use Magento\Sales\Model\ResourceModel\Order\Collection as OrderCollection;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory as OrderCollectionFactory;
use Magento\Store\Api\Data\StoreInterface;
use Magmodules\Channable\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Channable\Service\Order\Process\GetCustomIncrementId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The increment ID is what a merchant reads, searches and reports on, so the prefix has to follow
 * the channel when one is configured and stay exactly as it was when none is.
 */
class GetCustomIncrementIdTest extends TestCase
{
    private const STORE_ID = 1;
    private const GENERIC_PREFIX = 'CH-';

    /**
     * @param array<string, string> $perChannel
     */
    #[DataProvider('prefixProvider')]
    public function testPrefixFollowsTheChannelAndFallsBackToTheGenericPrefix(
        array $perChannel,
        array $orderData,
        string $expected
    ): void {
        $service = $this->createService(perChannel: $perChannel);

        self::assertSame($expected, $service->execute($orderData, $this->store()));
    }

    public static function prefixProvider(): array
    {
        $map = ['spartoo' => 'SPT-', 'mirakl_decathlon' => 'DEC-'];

        return [
            'no table keeps the generic prefix' => [
                [],
                ['channel_id' => '1001', 'channel_name' => 'spartoo'],
                'CH-1001',
            ],
            'channel with a row gets its own prefix' => [
                $map,
                ['channel_id' => '1001', 'channel_name' => 'spartoo'],
                'SPT-1001',
            ],
            'second channel in the same store view' => [
                $map,
                ['channel_id' => '1002', 'channel_name' => 'mirakl_decathlon'],
                'DEC-1002',
            ],
            'channel name is matched case-insensitively' => [
                $map,
                ['channel_id' => '1003', 'channel_name' => 'Spartoo'],
                'SPT-1003',
            ],
            'channel without a row falls back' => [
                $map,
                ['channel_id' => '1004', 'channel_name' => 'bol'],
                'CH-1004',
            ],
            'payload without a channel name falls back' => [
                $map,
                ['channel_id' => '1005'],
                'CH-1005',
            ],
        ];
    }

    public function testReturnsNullWhenTheChannelOrderIdIsNotUsed(): void
    {
        $service = $this->createService(perChannel: ['spartoo' => 'SPT-'], useChannelOrderId: false);

        self::assertNull(
            $service->execute(['channel_id' => '1001', 'channel_name' => 'spartoo'], $this->store())
        );
    }

    /**
     * @param array<string, string> $perChannel
     */
    private function createService(array $perChannel, bool $useChannelOrderId = true): GetCustomIncrementId
    {
        $config = $this->createMock(ConfigProvider::class);
        $config->method('useChannelOrderAsOrderIncrementId')->willReturn($useChannelOrderId);
        $config->method('getOrderIdPrefix')->willReturn(self::GENERIC_PREFIX);
        $config->method('getOrderIdPrefixPerChannel')->willReturn($perChannel);
        $config->method('stripChannelId')->willReturn(true);

        $collection = $this->createMock(OrderCollection::class);
        $collection->method('addFieldToFilter')->willReturnSelf();
        $collection->method('getSize')->willReturn(0);

        $collectionFactory = $this->createMock(OrderCollectionFactory::class);
        $collectionFactory->method('create')->willReturn($collection);

        return new GetCustomIncrementId($collectionFactory, $config);
    }

    private function store(): StoreInterface
    {
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(self::STORE_ID);

        return $store;
    }
}
