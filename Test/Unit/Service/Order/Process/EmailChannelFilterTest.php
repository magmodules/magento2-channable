<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Test\Unit\Service\Order\Process;

use Magmodules\Channable\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Channable\Service\Order\Process\EmailChannelFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A wrong answer here either mails a document to a marketplace that asked not to get it, or
 * silently drops the e-mail for a channel the merchant never selected.
 */
class EmailChannelFilterTest extends TestCase
{
    private const STORE_ID = 1;

    #[DataProvider('channelProvider')]
    public function testOrderEmailFollowsTheOrderEmailList(string $channel, array $excluded, bool $allowed): void
    {
        $filter = $this->createFilter(orderExcluded: $excluded, invoiceExcluded: []);

        self::assertSame($allowed, $filter->isOrderEmailAllowed($channel, self::STORE_ID));
        self::assertTrue($filter->isInvoiceEmailAllowed($channel, self::STORE_ID));
    }

    #[DataProvider('channelProvider')]
    public function testInvoiceEmailFollowsTheInvoiceEmailList(string $channel, array $excluded, bool $allowed): void
    {
        $filter = $this->createFilter(orderExcluded: [], invoiceExcluded: $excluded);

        self::assertSame($allowed, $filter->isInvoiceEmailAllowed($channel, self::STORE_ID));
        self::assertTrue($filter->isOrderEmailAllowed($channel, self::STORE_ID));
    }

    public static function channelProvider(): array
    {
        return [
            'nothing selected'                => ['bol', [], true],
            'selected channel'                => ['mirakl_conrad', ['mirakl_conrad'], false],
            'other channel selected'          => ['bol', ['mirakl_conrad'], true],
            'one of several selected'         => ['bol', ['amazon', 'bol', 'mirakl_conrad'], false],
            'case differs'                    => ['Mirakl_Conrad', ['mirakl_conrad'], false],
            'surrounding whitespace'          => [' bol ', ['bol'], false],
            'name only starts with selection' => ['bol_be', ['bol'], true],
            'selection only starts with name' => ['bol', ['bol_be'], true],
            'order without a channel name'    => ['', ['bol'], true],
        ];
    }

    private function createFilter(array $orderExcluded, array $invoiceExcluded): EmailChannelFilter
    {
        $config = $this->createMock(ConfigProvider::class);
        $config->method('getOrderEmailExcludedChannels')->with(self::STORE_ID)->willReturn($orderExcluded);
        $config->method('getInvoiceEmailExcludedChannels')->with(self::STORE_ID)->willReturn($invoiceExcluded);

        return new EmailChannelFilter($config);
    }
}
