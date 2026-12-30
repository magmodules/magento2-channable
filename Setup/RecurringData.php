<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Setup;

use Magento\Framework\Setup\InstallDataInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magmodules\Channable\Service\Token\EncryptStored as EncryptStoredToken;

/**
 * Runs after the data patches on every setup:upgrade, so the token created on install is covered too.
 */
class RecurringData implements InstallDataInterface
{
    public function __construct(
        private readonly EncryptStoredToken $encryptStoredToken
    ) {
    }

    /**
     * @inheritDoc
     */
    public function install(ModuleDataSetupInterface $setup, ModuleContextInterface $context): void
    {
        $this->encryptStoredToken->execute();
    }
}
