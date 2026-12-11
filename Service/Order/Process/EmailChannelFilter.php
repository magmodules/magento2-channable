<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Service\Order\Process;

use Magmodules\Channable\Api\Config\RepositoryInterface as ConfigProvider;

/**
 * Decides per channel whether the order and invoice e-mail go out on import.
 *
 * Some marketplaces receive their documents through another route (Peppol for example), so a
 * merchant can leave those channels out while the e-mails stay on for all the others.
 */
class EmailChannelFilter
{
    public function __construct(
        private readonly ConfigProvider $configProvider
    ) {
    }

    /**
     * Whether the order e-mail may go out for an order of this channel
     *
     * @param string $channelName channel name as sent by Channable, e.g. "bol" or "mirakl_conrad"
     * @param int $storeId
     * @return bool
     */
    public function isOrderEmailAllowed(string $channelName, int $storeId): bool
    {
        return !$this->isExcluded($channelName, $this->configProvider->getOrderEmailExcludedChannels($storeId));
    }

    /**
     * Whether the invoice e-mail may go out for an order of this channel
     *
     * @param string $channelName channel name as sent by Channable, e.g. "bol" or "mirakl_conrad"
     * @param int $storeId
     * @return bool
     */
    public function isInvoiceEmailAllowed(string $channelName, int $storeId): bool
    {
        return !$this->isExcluded($channelName, $this->configProvider->getInvoiceEmailExcludedChannels($storeId));
    }

    /**
     * Same comparison as the advanced shipping mapping: the channel name, case-insensitive.
     *
     * @param string $channelName
     * @param string[] $excludedChannels
     * @return bool
     */
    private function isExcluded(string $channelName, array $excludedChannels): bool
    {
        $channelName = trim($channelName);
        if ($channelName === '') {
            return false;
        }

        foreach ($excludedChannels as $excludedChannel) {
            if (strcasecmp(trim((string)$excludedChannel), $channelName) === 0) {
                return true;
            }
        }

        return false;
    }
}
