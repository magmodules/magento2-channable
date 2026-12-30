<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Plugin\EncryptionKey;

use Magento\EncryptionKey\Model\ResourceModel\Key\Change;
use Magento\Framework\App\ResourceConnection;
use Magmodules\Channable\Model\Config\System\BaseRepository;
use Magmodules\Channable\Service\Token\Cipher as TokenCipher;

/**
 * Moves the token to the new encryption key when the key is changed.
 *
 * Magento re-encrypts only configuration fields with an encrypted backend model in system.xml; the
 * token has no field there. Without this the token stays on the old key and stops working as soon as
 * that key is removed from env.php.
 */
class ReEncryptToken
{
    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly TokenCipher $tokenCipher
    ) {
    }

    /**
     * @param Change $subject
     * @param callable $proceed
     * @param string|null $key
     * @return mixed
     */
    public function aroundChangeEncryptionKey(Change $subject, callable $proceed, $key = null)
    {
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName('core_config_data');

        $tokens = [];
        $values = $connection->fetchPairs(
            $connection->select()
                ->from($table, ['config_id', 'value'])
                ->where('path = ?', BaseRepository::XML_PATH_TOKEN)
        );
        foreach ($values as $configId => $value) {
            $token = $this->tokenCipher->decrypt((string)$value);
            if ($token !== '') {
                $tokens[(int)$configId] = $token;
            }
        }

        $result = $proceed($key);

        $newKey = is_string($result) && $result !== '' ? $result : (string)$key;
        $this->tokenCipher->addKey($newKey);

        foreach ($tokens as $configId => $token) {
            $connection->update(
                $table,
                ['value' => $this->tokenCipher->encrypt($token)],
                ['config_id = ?' => $configId]
            );
        }

        return $result;
    }
}
