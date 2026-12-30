<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Service\Token;

use Magento\Framework\App\Cache\TypeListInterface;
use Magmodules\Channable\Api\Config\RepositoryInterface as ConfigProvider;

class Generate
{
    public function __construct(
        private readonly ConfigProvider $configProvider,
        private readonly TypeListInterface $cacheTypeList
    ) {
    }

    /**
     * The config cache is cleaned with the new token, so a replaced token stops working at once
     * instead of at the next cache flush: replacing it is what a merchant does after it leaked.
     *
     * @param bool $force
     * @return void
     */
    public function execute(bool $force = false): void
    {
        if ($force || !$this->configProvider->getToken()) {
            $this->configProvider->setToken(
                $this->getRandomString()
            );
            $this->cacheTypeList->cleanType('config');
        }
    }

    /**
     * @return string
     */
    private function getRandomString(): string
    {
        $token = '';
        $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $max = strlen($chars) - 1;
        for ($i = 0; $i < 64; $i++) {
            $token .= $chars[random_int(0, $max)];
        }

        return $token;
    }
}